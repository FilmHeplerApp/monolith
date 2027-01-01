<?php

declare(strict_types=1);

namespace Tests\Feature\Restrictions;

use App\Application\Catalog\Exceptions\TitleNotFoundException;
use App\Application\Restrictions\DTOs\TitleRestrictionHistoryEntry;
use App\Application\Restrictions\Enums\TitleRestrictionAction;
use App\Application\Restrictions\Events\TitleBlocked;
use App\Application\Restrictions\Exceptions\RestrictionNotActiveException;
use App\Application\Restrictions\UseCases\BlockTitleHandler;
use App\Application\Restrictions\UseCases\ListTitleRestrictionsHandler;
use App\Application\Restrictions\UseCases\RemoveTitleAgeRestrictionHandler;
use App\Application\Restrictions\UseCases\SetTitleAgeRestrictionHandler;
use App\Application\Restrictions\UseCases\UnblockTitleHandler;
use App\Application\Shared\Contracts\AdminAuditLogContract;
use App\Application\Shared\DTOs\AdminActor;
use App\Application\Shared\Enums\AdminAuditTargetType;
use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\Enums\Title\TitleUpdatedBy;
use App\Domain\Catalog\ValueObjects\Title\TitleUuid;
use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use App\Infrastructure\Persistence\Eloquent\Models\Shared\AdminAuditLog;
use Closure;
use DateTimeImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

#[Group('pgsql')]
final class TitleBlockTest extends RestrictionsTestCase
{
    public static function useCases(): iterable
    {
        yield 'block' => [static fn (TitleUuid $uuid, AdminActor $actor) => app(BlockTitleHandler::class)->handle($uuid, 'spam', $actor)];
        yield 'unblock' => [static fn (TitleUuid $uuid, AdminActor $actor) => app(UnblockTitleHandler::class)->handle($uuid, 'spam', $actor)];
        yield 'set age' => [static fn (TitleUuid $uuid, AdminActor $actor) => app(SetTitleAgeRestrictionHandler::class)->handle($uuid, AgeRating::EIGHTEEN, 'spam', $actor)];
        yield 'remove age' => [static fn (TitleUuid $uuid, AdminActor $actor) => app(RemoveTitleAgeRestrictionHandler::class)->handle($uuid, 'spam', $actor)];
        yield 'history' => [static fn (TitleUuid $uuid) => app(ListTitleRestrictionsHandler::class)->handle($uuid)];
    }

    #[Test]
    #[DataProvider('useCases')]
    public function an_unknown_title_is_not_found(Closure $useCase): void
    {
        $actor = $this->createActor();

        $this->expectException(TitleNotFoundException::class);

        $useCase(TitleUuid::createFromString(self::UNKNOWN_UUID), $actor);
    }

    #[Test]
    public function a_block_is_audited_and_announced(): void
    {
        Event::fake([TitleBlocked::class]);
        $title = $this->createTitle();
        $actor = $this->createActor();

        $this->app->make(BlockTitleHandler::class)->handle($this->uuidOf($title), 'Rights holder request', $actor);

        self::assertTrue($title->refresh()->is_blocked);
        self::assertEquals([['title.blocked', $title->uuid, [
            'before' => ['is_blocked' => false],
            'after' => ['is_blocked' => true],
            'reason' => 'Rights holder request',
        ]]], $this->auditEntries());
        $entry = AdminAuditLog::query()->sole();
        self::assertSame([$actor->userId, self::IP_ADDRESS, self::REQUEST_ID], [$entry->actor_user_id, $entry->ip_address, $entry->request_id]);
        Event::assertDispatched(TitleBlocked::class, static fn (TitleBlocked $event): bool => $event->titleId === $title->id);
    }

    #[Test]
    public function unblocking_makes_the_title_visible_and_is_audited(): void
    {
        $title = $this->createTitle();
        $actor = $this->createActor();
        $this->app->make(BlockTitleHandler::class)->handle($this->uuidOf($title), 'mistake', $actor);

        $this->app->make(UnblockTitleHandler::class)->handle($this->uuidOf($title), 'fixed', $actor);

        self::assertFalse($title->refresh()->is_blocked);
        self::assertEquals(['title.unblocked', $title->uuid, [
            'before' => ['is_blocked' => true],
            'after' => ['is_blocked' => false],
            'reason' => 'fixed',
        ]], $this->auditEntries()[1]);
    }

    #[Test]
    public function the_history_lists_every_action_from_the_latest(): void
    {
        $title = $this->createTitle();
        $actor = $this->createActor();
        $this->app->make(BlockTitleHandler::class)->handle($this->uuidOf($title), 'first', $actor);
        $this->app->make(BlockTitleHandler::class)->handle($this->uuidOf($title), 'second', $actor);
        $this->advanceTime('+1 minute');
        $this->app->make(UnblockTitleHandler::class)->handle($this->uuidOf($title), 'fixed', $actor);

        $history = $this->app->make(ListTitleRestrictionsHandler::class)->handle($this->uuidOf($title));

        self::assertSame(
            [
                [TitleRestrictionAction::UNBLOCKED, 'fixed'],
                [TitleRestrictionAction::BLOCKED, 'second'],
                [TitleRestrictionAction::BLOCKED, 'first'],
            ],
            array_map(static fn (TitleRestrictionHistoryEntry $entry): array => [$entry->action, $entry->reason], $history),
        );
        self::assertSame([$actor->userId, null], [$history[0]->actorUserId, $history[0]->minAge]);
        self::assertEquals(new DateTimeImmutable('2026-11-19T12:01:00Z'), $history[0]->createdAt);
        self::assertEquals(new DateTimeImmutable(self::NOW), $history[2]->createdAt);
    }

    #[Test]
    public function actions_of_the_same_second_are_ordered_by_id_whatever_index_is_used(): void
    {
        Schema::table(AdminAuditLog::TABLE_NAME, static function (Blueprint $table): void {
            $table->dropIndex('admin_audit_logs_target_index');
        });
        $title = $this->createTitle();
        $actor = $this->createActor();

        foreach (['first', 'second', 'third'] as $reason) {
            $this->app->make(BlockTitleHandler::class)->handle($this->uuidOf($title), $reason, $actor);
        }

        $history = $this->app->make(ListTitleRestrictionsHandler::class)->handle($this->uuidOf($title));

        self::assertCount(1, array_unique(array_column($history, 'createdAt'), SORT_REGULAR));
        self::assertSame(['third', 'second', 'first'], array_column($history, 'reason'));
    }

    #[Test]
    public function the_history_has_only_the_restrictions_of_the_title(): void
    {
        $title = $this->createTitle();
        $actor = $this->createActor();
        $this->app->make(BlockTitleHandler::class)->handle($this->uuidOf($title), 'own', $actor);
        $this->app->make(BlockTitleHandler::class)->handle($this->uuidOf($this->createTitle()), 'other title', $actor);
        $audit = $this->app->make(AdminAuditLogContract::class);
        $audit->record($actor->auditEntry('title.updated', AdminAuditTargetType::Title, $title->uuid, []));
        $audit->record($actor->auditEntry('title.blocked', AdminAuditTargetType::User, $title->uuid, ['reason' => 'other target']));

        $history = $this->app->make(ListTitleRestrictionsHandler::class)->handle($this->uuidOf($title));

        self::assertSame(['own'], array_column($history, 'reason'));
    }

    #[Test]
    public function a_title_that_is_not_blocked_cannot_be_unblocked(): void
    {
        $title = $this->createTitle();
        $actor = $this->createActor();
        $this->app->make(SetTitleAgeRestrictionHandler::class)->handle($this->uuidOf($title), AgeRating::EIGHTEEN, 'age', $actor);

        $this->expectException(RestrictionNotActiveException::class);

        $this->app->make(UnblockTitleHandler::class)->handle($this->uuidOf($title), 'fixed', $actor);
    }

    #[Test]
    public function a_failed_audit_rolls_the_block_back(): void
    {
        Event::fake([TitleBlocked::class]);
        $audit = Mockery::mock(AdminAuditLogContract::class);
        $audit->shouldReceive('record')->once()->andThrow(new RuntimeException('Audit is unavailable.'));
        $this->app->instance(AdminAuditLogContract::class, $audit);
        $title = $this->createTitle();
        $actor = $this->createActor();

        try {
            $this->app->make(BlockTitleHandler::class)->handle($this->uuidOf($title), 'spam', $actor);
            self::fail('The block must fail.');
        } catch (RuntimeException $exception) {
            self::assertSame('Audit is unavailable.', $exception->getMessage());
        }

        self::assertFalse($title->refresh()->is_blocked);
        Event::assertNotDispatched(TitleBlocked::class);
    }

    #[Test]
    public function a_block_rolled_back_by_an_outer_transaction_is_not_announced(): void
    {
        Event::fake([TitleBlocked::class]);
        $title = $this->createTitle();
        $actor = $this->createActor();

        $this->runInRolledBackTransaction(function () use ($title, $actor): void {
            $this->app->make(BlockTitleHandler::class)->handle($this->uuidOf($title), 'spam', $actor);

            self::assertTrue($title->refresh()->is_blocked);
        });

        self::assertFalse($title->refresh()->is_blocked);
        Event::assertNotDispatched(TitleBlocked::class);
    }

    #[Test]
    public function an_import_does_not_lift_the_block(): void
    {
        $title = $this->createTitle([Title::FIELD_UPDATED_BY => TitleUpdatedBy::PROCESS]);
        $this->app->make(BlockTitleHandler::class)->handle($this->uuidOf($title), 'spam', $this->createActor());

        $this->import($title, AgeRating::SIXTEEN);

        self::assertSame(AgeRating::SIXTEEN, $title->refresh()->age_rating);
        self::assertTrue($title->is_blocked);
        $history = $this->app->make(ListTitleRestrictionsHandler::class)->handle($this->uuidOf($title));
        self::assertSame([TitleRestrictionAction::BLOCKED], array_column($history, 'action'));
    }
}
