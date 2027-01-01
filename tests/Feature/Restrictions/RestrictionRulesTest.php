<?php

declare(strict_types=1);

namespace Tests\Feature\Restrictions;

use App\Application\Restrictions\DTOs\ActiveRestrictionRules;
use App\Application\Restrictions\DTOs\RestrictionRuleView;
use App\Application\Restrictions\Exceptions\RestrictionConfirmationRequiredException;
use App\Application\Restrictions\Exceptions\RestrictionRuleNotFoundException;
use App\Application\Restrictions\Exceptions\RestrictionRulePriorityNotAllowedException;
use App\Application\Restrictions\UseCases\ListRestrictionRulesHandler;
use App\Application\Restrictions\UseCases\UpdateRestrictionRuleHandler;
use App\Application\Shared\DTOs\AdminActor;
use App\Application\Shared\Enums\AdminAuditTargetType;
use App\Domain\Restrictions\Contracts\RestrictionRuleContract;
use App\Domain\Restrictions\Services\RestrictionEngine;
use App\Domain\Restrictions\Title\Services\TitleVisibilityCriteriaBuilder;
use App\Infrastructure\Persistence\Eloquent\Models\Restrictions\RestrictionRule;
use App\Infrastructure\Persistence\Eloquent\Models\Shared\AdminAuditLog;
use App\Infrastructure\Restrictions\CachedRestrictionRuleStateRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

#[Group('pgsql')]
final class RestrictionRulesTest extends RestrictionsTestCase
{
    #[Test]
    public function the_rules_are_listed_in_the_order_of_priority(): void
    {
        DB::table(RestrictionRule::TABLE_NAME)->insert([
            'code' => 'region_block', 'name' => 'Region', 'priority' => 5, 'updated_at' => '2026-11-19 12:00:00',
        ]);

        $rules = $this->app->make(ListRestrictionRulesHandler::class)->handle();

        self::assertSame(['region_block', 'blocked_title', 'explicit_content', 'age_rating'], array_column($rules, 'code'));
        self::assertSame([false, true, true, true], array_column($rules, 'hasHandler'));
        self::assertSame([true, 10], [$rules[1]->isActive, $rules[1]->priority]);
    }

    #[Test]
    public function a_change_is_audited_and_applies_at_once(): void
    {
        $actor = $this->createActor();
        self::assertSame(['blocked_title', 'explicit_content', 'age_rating'], $this->activeCodes());

        $rule = $this->update('explicit_content', $actor, isActive: false);
        $this->update('age_rating', $actor, priority: 15);

        self::assertSame([false, 20], [$rule->isActive, $rule->priority]);
        self::assertSame(['blocked_title', 'age_rating'], $this->activeCodes());
        self::assertSame($actor->userId, RestrictionRule::query()->find('age_rating')->updated_by_user_id);
        self::assertSame(['restriction_rules.explicit_content', 'restriction_rules.age_rating'], array_column($this->auditEntries(), 1));
        self::assertEquals(
            ['before' => ['is_active' => true, 'priority' => 20], 'after' => ['is_active' => false, 'priority' => 20]],
            $this->auditEntries()[0][2],
        );
    }

    #[Test]
    public function the_audit_entry_tells_who_changed_which_rule(): void
    {
        $actor = $this->createActor();

        $this->update('age_rating', $actor, isActive: false);

        $entry = AdminAuditLog::query()->sole();
        self::assertSame('restriction_rule.updated', $entry->action);
        self::assertSame(AdminAuditTargetType::SystemSetting, $entry->target_type);
        self::assertSame('restriction_rules.age_rating', $entry->target_id);
        self::assertSame([$actor->userId, self::IP_ADDRESS, self::REQUEST_ID], [$entry->actor_user_id, $entry->ip_address, $entry->request_id]);
    }

    #[Test]
    #[TestWith([RestrictionEngine::class])]
    #[TestWith([TitleVisibilityCriteriaBuilder::class])]
    public function the_service_is_shared_within_a_request_only(string $service): void
    {
        $instance = $this->app->make($service);

        self::assertSame($instance, $this->app->make($service));

        $this->app->forgetScopedInstances();

        self::assertNotSame($instance, $this->app->make($service));
    }

    #[Test]
    public function a_changed_priority_reorders_the_rules(): void
    {
        self::assertSame(['blocked_title', 'explicit_content', 'age_rating'], $this->activeCodes());

        self::assertSame(11, $this->update('age_rating', $this->createActor(), priority: 11)->priority);

        self::assertSame(['blocked_title', 'age_rating', 'explicit_content'], $this->activeCodes());
        self::assertCount(1, $this->auditEntries());
    }

    #[Test]
    #[TestWith([9])]
    #[TestWith([11])]
    public function the_priority_of_the_block_rule_cannot_be_changed(int $priority): void
    {
        $actor = $this->createActor();
        $this->activeCodes();
        $before = $this->app->make(ListRestrictionRulesHandler::class)->handle();

        try {
            $this->update('blocked_title', $actor, isActive: true, priority: $priority);
            self::fail('The priority must be rejected.');
        } catch (RestrictionRulePriorityNotAllowedException) {
            self::assertEquals($before, $this->app->make(ListRestrictionRulesHandler::class)->handle());
        }

        self::assertSame([], $this->auditEntries());
        self::assertTrue(Cache::has(CachedRestrictionRuleStateRepository::CACHE_KEY));
    }

    #[Test]
    #[TestWith(['age_rating', 30, 0, ['blocked_title', 'age_rating', 'explicit_content']])]
    #[TestWith(['age_rating', 30, 10, ['blocked_title', 'age_rating', 'explicit_content']])]
    #[TestWith(['explicit_content', 20, 0, ['blocked_title', 'explicit_content', 'age_rating']])]
    #[TestWith(['explicit_content', 20, 10, ['blocked_title', 'explicit_content', 'age_rating']])]
    public function another_rule_can_have_any_priority_and_the_block_rule_stays_first(
        string $code,
        int    $oldPriority,
        int    $priority,
        array  $activeCodes,
    ): void {
        $actor = $this->createActor();
        $this->activeCodes();

        self::assertSame($priority, $this->update($code, $actor, priority: $priority)->priority);

        self::assertSame($activeCodes, $this->activeCodes());
        self::assertEquals([['restriction_rule.updated', 'restriction_rules.'.$code, [
            'before' => ['is_active' => true, 'priority' => $oldPriority],
            'after' => ['is_active' => true, 'priority' => $priority],
        ]]], $this->auditEntries());
    }

    #[Test]
    public function a_priority_can_be_changed_without_the_row_of_the_block_rule(): void
    {
        RestrictionRule::query()->whereKey('blocked_title')->delete();

        self::assertSame(5, $this->update('age_rating', $this->createActor(), priority: 5)->priority);

        self::assertSame(['blocked_title', 'age_rating', 'explicit_content'], $this->activeCodes());
    }

    #[Test]
    public function an_unchanged_priority_does_not_prevent_switching_the_block_rule(): void
    {
        $actor = $this->createActor();

        self::assertFalse($this->update('blocked_title', $actor, isActive: false, priority: 10, isConfirmed: true)->isActive);
        self::assertTrue($this->update('blocked_title', $actor, isActive: true, priority: 10)->isActive);
    }

    #[Test]
    public function a_change_rolled_back_by_an_outer_transaction_keeps_the_cache(): void
    {
        $actor = $this->createActor();
        $this->activeCodes();

        $this->runInRolledBackTransaction(function () use ($actor): void {
            self::assertFalse($this->update('explicit_content', $actor, isActive: false)->isActive);
        });

        self::assertTrue(Cache::has(CachedRestrictionRuleStateRepository::CACHE_KEY));
        self::assertSame(['blocked_title', 'explicit_content', 'age_rating'], $this->activeCodes());
    }

    #[Test]
    public function the_same_values_are_not_audited(): void
    {
        $this->update('age_rating', $this->createActor(), isActive: true, priority: 30);

        self::assertSame([], $this->auditEntries());
    }

    #[Test]
    public function disabling_the_block_rule_must_be_confirmed(): void
    {
        $actor = $this->createActor();

        try {
            $this->update('blocked_title', $actor, isActive: false);
            self::fail('The change must be confirmed.');
        } catch (RestrictionConfirmationRequiredException) {
            self::assertContains('blocked_title', $this->activeCodes());
        }

        self::assertFalse($this->update('blocked_title', $actor, isActive: false, isConfirmed: true)->isActive);
        self::assertNotContains('blocked_title', $this->activeCodes());
    }

    #[Test]
    public function an_unknown_rule_is_not_found(): void
    {
        $actor = $this->createActor();

        $this->expectException(RestrictionRuleNotFoundException::class);

        $this->update('unknown', $actor, priority: 1);
    }


    private function update(
        string     $code,
        AdminActor $actor,
        ?bool      $isActive = null,
        ?int       $priority = null,
        bool       $isConfirmed = false,
    ): RestrictionRuleView {
        return $this->app->make(UpdateRestrictionRuleHandler::class)->handle($code, $isActive, $priority, $isConfirmed, $actor);
    }

    /**
     * @return list<string>
     */
    private function activeCodes(): array
    {
        $this->app->forgetScopedInstances();

        return array_map(
            static fn (RestrictionRuleContract $rule): string => $rule->code(),
            $this->app->make(ActiveRestrictionRules::class)->rules,
        );
    }
}
