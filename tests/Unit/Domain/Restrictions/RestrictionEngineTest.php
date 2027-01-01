<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Restrictions;

use App\Domain\Restrictions\DTOs\RestrictionDecision;
use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Restrictions\Enums\DenialReason;
use App\Domain\Restrictions\Services\RestrictionEngine;
use App\Domain\Restrictions\Title\DTOs\TitleSubject;
use App\Domain\Restrictions\Title\Rules\BlockedTitleRule;
use App\Domain\Users\Enums\User\UserRole;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\Restrictions\StubRule;
use Tests\Support\Restrictions\StubSubject;

final class RestrictionEngineTest extends TestCase
{
    #[Test]
    public function the_first_denial_stops_the_evaluation(): void
    {
        $allowing = new StubRule('first', RestrictionDecision::allow());
        $denying = new StubRule('second', RestrictionDecision::deny(DenialReason::AGE_RESTRICTED, ['min_age' => 16]));
        $skipped = new StubRule('third', RestrictionDecision::deny(DenialReason::TITLE_BLOCKED));

        $decision = (new RestrictionEngine([$allowing, $denying, $skipped]))->evaluate($this->viewer(), new StubSubject);

        self::assertSame(DenialReason::AGE_RESTRICTED, $decision->reason);
        self::assertSame(['min_age' => 16], $decision->details);
        self::assertSame([1, 1, 0], [$allowing->evaluations, $denying->evaluations, $skipped->evaluations]);
    }

    #[Test]
    public function a_subject_allowed_by_every_rule_is_allowed(): void
    {
        $first = new StubRule('first', RestrictionDecision::allow());
        $second = new StubRule('second', RestrictionDecision::allow());

        $decision = (new RestrictionEngine([$first, $second]))->evaluate($this->viewer(), new StubSubject);

        self::assertTrue($decision->isAllowed());
        self::assertSame([1, 1], [$first->evaluations, $second->evaluations]);
    }

    #[Test]
    public function a_rule_applies_only_to_the_subjects_it_supports(): void
    {
        $stubRule = new StubRule('stub', RestrictionDecision::deny(DenialReason::AGE_RESTRICTED));
        $engine = new RestrictionEngine([$stubRule, new BlockedTitleRule]);

        self::assertSame(DenialReason::TITLE_BLOCKED, $engine->evaluate($this->viewer(), new TitleSubject(true, null, false))->reason);
        self::assertSame(0, $stubRule->evaluations);
        self::assertSame(DenialReason::AGE_RESTRICTED, $engine->evaluate($this->viewer(), new StubSubject)->reason);
    }

    #[Test]
    public function a_subject_without_rules_is_allowed(): void
    {
        self::assertTrue(new RestrictionEngine([new BlockedTitleRule])->evaluate($this->viewer(), new StubSubject)->isAllowed());
    }

    #[Test]
    public function a_title_rule_called_with_another_subject_is_a_programming_error(): void
    {
        $this->expectException(LogicException::class);

        (new BlockedTitleRule)->evaluate($this->viewer(), new StubSubject);
    }


    private function viewer(): Viewer
    {
        return new Viewer(1, 30, UserRole::USER, false);
    }
}
