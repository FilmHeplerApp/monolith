<?php

declare(strict_types=1);

namespace Tests\Feature\Restrictions;

use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Restrictions\Contracts\TitleAccessCheckerContract;
use App\Application\Restrictions\DTOs\TitleRestrictionHistoryEntry;
use App\Application\Restrictions\Enums\TitleRestrictionAction;
use App\Application\Restrictions\Exceptions\RestrictionNotActiveException;
use App\Application\Restrictions\Exceptions\TitleAccessDeniedException;
use App\Application\Restrictions\UseCases\ListTitleRestrictionsHandler;
use App\Application\Restrictions\UseCases\RemoveTitleAgeRestrictionHandler;
use App\Application\Restrictions\UseCases\SetTitleAgeRestrictionHandler;
use App\Application\Shared\DTOs\AdminActor;
use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\Enums\Title\TitleUpdatedBy;
use App\Domain\Users\Enums\User\UserRole;
use App\Domain\Users\ValueObjects\User\Birthday;
use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[Group('pgsql')]
final class TitleAgeRestrictionTest extends RestrictionsTestCase
{
    #[Test]
    public function an_admin_age_does_not_touch_the_provider_age(): void
    {
        $title = $this->createTitle([Title::FIELD_UPDATED_BY => TitleUpdatedBy::PROCESS]);

        $this->setAge($title, AgeRating::EIGHTEEN, $this->createActor());

        $title->refresh();
        self::assertSame(AgeRating::EIGHTEEN, $title->admin_age_rating);
        self::assertSame(AgeRating::TWELVE, $title->age_rating);
        self::assertSame(TitleUpdatedBy::PROCESS, $title->updated_by);
        self::assertEquals([['title.age_restricted', $title->uuid, [
            'before' => ['admin_age_rating' => null],
            'after' => ['admin_age_rating' => 18],
            'reason' => 'age',
        ]]], $this->auditEntries());
    }

    #[Test]
    public function an_import_updates_the_provider_age_but_keeps_the_admin_age(): void
    {
        $title = $this->createTitle([Title::FIELD_AGE_RATING => 6, Title::FIELD_UPDATED_BY => TitleUpdatedBy::PROCESS]);
        $this->setAge($title, AgeRating::EIGHTEEN, $this->createActor());

        $this->import($title, AgeRating::TWELVE);

        self::assertSame(AgeRating::TWELVE, $title->refresh()->age_rating);
        self::assertSame(AgeRating::EIGHTEEN, $title->admin_age_rating);
        $this->assertHiddenFromTeenager($title);
    }

    #[Test]
    public function removing_the_admin_age_returns_the_provider_age_and_imports_go_on(): void
    {
        $title = $this->createTitle([Title::FIELD_UPDATED_BY => TitleUpdatedBy::PROCESS]);
        $actor = $this->createActor();
        $this->setAge($title, AgeRating::EIGHTEEN, $actor);

        $this->app->make(RemoveTitleAgeRestrictionHandler::class)->handle($this->uuidOf($title), 'fixed', $actor);

        self::assertNull($title->refresh()->admin_age_rating);
        self::assertEquals(['title.age_restriction_removed', $title->uuid, [
            'before' => ['admin_age_rating' => 18],
            'after' => ['admin_age_rating' => null],
            'reason' => 'fixed',
        ]], $this->auditEntries()[1]);
        $this->app->make(TitleAccessCheckerContract::class)->assertCanView($this->teenager(), $title->id);

        $this->import($title, AgeRating::SIXTEEN);

        self::assertSame(AgeRating::SIXTEEN, $title->refresh()->age_rating);
    }

    #[Test]
    public function a_missing_admin_age_cannot_be_removed(): void
    {
        $title = $this->createTitle();
        $actor = $this->createActor();

        $this->expectException(RestrictionNotActiveException::class);

        $this->app->make(RemoveTitleAgeRestrictionHandler::class)->handle($this->uuidOf($title), 'fixed', $actor);
    }

    #[Test]
    public function the_history_shows_every_age_change(): void
    {
        $title = $this->createTitle();
        $actor = $this->createActor();
        $this->setAge($title, AgeRating::EIGHTEEN, $actor);

        $this->setAge($title, AgeRating::ZERO, $actor);
        self::assertSame(AgeRating::ZERO, $title->refresh()->admin_age_rating);

        $this->app->make(RemoveTitleAgeRestrictionHandler::class)->handle($this->uuidOf($title), 'fixed', $actor);

        self::assertSame([
            [TitleRestrictionAction::AGE_RESTRICTION_REMOVED, null, 'fixed'],
            [TitleRestrictionAction::AGE_RESTRICTED, AgeRating::ZERO, 'age'],
            [TitleRestrictionAction::AGE_RESTRICTED, AgeRating::EIGHTEEN, 'age'],
        ], array_map(
            static fn (TitleRestrictionHistoryEntry $entry): array => [$entry->action, $entry->minAge, $entry->reason],
            $this->app->make(ListTitleRestrictionsHandler::class)->handle($this->uuidOf($title)),
        ));
    }


    private function setAge(Title $title, AgeRating $minAge, AdminActor $actor): void
    {
        $this->app->make(SetTitleAgeRestrictionHandler::class)->handle($this->uuidOf($title), $minAge, 'age', $actor);
    }

    private function teenager(): AuthenticatedUser
    {
        return new AuthenticatedUser(1, UserRole::USER, 'session', Birthday::createFromDateTime(new DateTimeImmutable('2010-01-01')));
    }

    private function assertHiddenFromTeenager(Title $title): void
    {
        try {
            $this->app->make(TitleAccessCheckerContract::class)->assertCanView($this->teenager(), $title->id);
            self::fail('The title must be hidden.');
        } catch (TitleAccessDeniedException $exception) {
            self::assertSame(['min_age' => 18], $exception->details);
        }
    }
}
