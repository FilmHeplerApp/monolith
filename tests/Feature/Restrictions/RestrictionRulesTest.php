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
use App\Domain\Restrictions\Contracts\RestrictionRuleContract;
use App\Infrastructure\Persistence\Eloquent\Models\Restrictions\RestrictionRule;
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
    public function a_changed_priority_reorders_the_rules(): void
    {
        self::assertSame(['blocked_title', 'explicit_content', 'age_rating'], $this->activeCodes());

        self::assertSame(11, $this->update('age_rating', $this->createActor(), priority: 11)->priority);

        self::assertSame(['blocked_title', 'age_rating', 'explicit_content'], $this->activeCodes());
        self::assertCount(1, $this->auditEntries());
    }

    #[Test]
    #[TestWith(['blocked_title', 9])]
    #[TestWith(['blocked_title', 11])]
    #[TestWith(['age_rating', 9])]
    #[TestWith(['age_rating', 10])]
    #[TestWith(['explicit_content', 10])]
    public function no_rule_can_be_checked_before_the_block_rule(string $code, int $priority): void
    {
        $actor = $this->createActor();
        $this->activeCodes();
        $before = $this->app->make(ListRestrictionRulesHandler::class)->handle();

        try {
            $this->update($code, $actor, isActive: true, priority: $priority);
            self::fail('The priority must be rejected.');
        } catch (RestrictionRulePriorityNotAllowedException) {
            self::assertEquals($before, $this->app->make(ListRestrictionRulesHandler::class)->handle());
        }

        self::assertSame([], $this->auditEntries());
        self::assertTrue(Cache::has(CachedRestrictionRuleStateRepository::CACHE_KEY));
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
