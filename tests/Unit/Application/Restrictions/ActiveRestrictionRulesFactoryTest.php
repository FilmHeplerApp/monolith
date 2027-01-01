<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Restrictions;

use App\Application\Restrictions\Contracts\RestrictionRuleStateRepositoryContract;
use App\Application\Restrictions\DTOs\RestrictionRuleState;
use App\Application\Restrictions\Services\ActiveRestrictionRulesFactory;
use App\Application\Restrictions\Services\RestrictionRuleRegistry;
use App\Domain\Restrictions\Contracts\RestrictionRuleContract;
use App\Domain\Restrictions\DTOs\RestrictionDecision;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Tests\Support\Restrictions\StubRule;

final class ActiveRestrictionRulesFactoryTest extends TestCase
{
    #[Test]
    public function rules_are_ordered_by_priority_and_disabled_rules_are_left_out(): void
    {
        self::assertSame(['c', 'a'], $this->activeCodes([
            new RestrictionRuleState('a', true, 30),
            new RestrictionRuleState('b', false, 10),
            new RestrictionRuleState('c', true, 20),
        ]));
    }

    #[Test]
    public function a_rule_without_a_row_is_active_with_the_default_priority(): void
    {
        self::assertSame(['a', 'b', 'c'], $this->activeCodes([
            new RestrictionRuleState('a', true, 99),
            new RestrictionRuleState('c', true, 101),
        ]));
        self::assertSame(['a', 'b', 'c'], $this->activeCodes([]));
    }

    #[Test]
    public function the_block_rule_without_a_row_comes_first(): void
    {
        $codes = ['age_rating', 'blocked_title', 'explicit_content'];

        self::assertSame(['blocked_title', 'age_rating', 'explicit_content'], $this->activeCodes(
            [new RestrictionRuleState('age_rating', true, 0)],
            codes: $codes,
        ));
        self::assertSame(['blocked_title', 'explicit_content', 'age_rating'], $this->activeCodes(
            [new RestrictionRuleState('age_rating', true, 101)],
            codes: $codes,
        ));
    }

    #[Test]
    public function the_block_rule_comes_first_whatever_priority_its_row_has(): void
    {
        self::assertSame(['blocked_title', 'explicit_content', 'age_rating'], $this->activeCodes(
            [
                new RestrictionRuleState('blocked_title', true, 200),
                new RestrictionRuleState('explicit_content', true, 0),
                new RestrictionRuleState('age_rating', true, 30),
            ],
            codes: ['age_rating', 'blocked_title', 'explicit_content'],
        ));
    }

    #[Test]
    public function the_disabled_block_rule_is_left_out(): void
    {
        self::assertSame(['age_rating', 'explicit_content'], $this->activeCodes(
            [new RestrictionRuleState('blocked_title', false, 10)],
            codes: ['age_rating', 'blocked_title', 'explicit_content'],
        ));
    }

    #[Test]
    public function a_row_without_a_handler_is_ignored_with_a_warning(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')->with('Restriction rule has no handler.', ['code' => 'unknown']);

        self::assertSame(['a', 'b', 'c'], $this->activeCodes([new RestrictionRuleState('unknown', true, 1)], $logger));
    }

    #[Test]
    public function a_rule_registered_under_another_code_is_rejected(): void
    {
        $this->expectException(LogicException::class);

        new RestrictionRuleRegistry(['b' => new StubRule('a', RestrictionDecision::allow())]);
    }


    /**
     * @param  list<RestrictionRuleState>  $states
     * @return list<string>
     */
    private function activeCodes(
        array           $states,
        LoggerInterface $logger = new NullLogger,
        array           $codes = ['a', 'b', 'c'],
    ): array {
        $repository = $this->createStub(RestrictionRuleStateRepositoryContract::class);
        $repository->method('all')->willReturn($states);
        $rules = [];

        foreach ($codes as $code) {
            $rules[$code] = new StubRule($code, RestrictionDecision::allow());
        }

        return array_map(
            static fn (RestrictionRuleContract $rule): string => $rule->code(),
            (new ActiveRestrictionRulesFactory(new RestrictionRuleRegistry($rules), $repository, $logger))->create()->rules,
        );
    }
}
