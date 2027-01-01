<?php

declare(strict_types=1);

namespace Tests\Support\Restrictions;

use App\Domain\Restrictions\Contracts\RestrictionRuleContract;
use App\Domain\Restrictions\Contracts\RestrictionSubjectContract;
use App\Domain\Restrictions\DTOs\RestrictionDecision;
use App\Domain\Restrictions\DTOs\Viewer;

final class StubRule implements RestrictionRuleContract
{
    public int $evaluations = 0;


    public function __construct(
        private readonly string              $code,
        private readonly RestrictionDecision $decision,
    ) {}

    public function code(): string
    {
        return $this->code;
    }

    public function supports(RestrictionSubjectContract $subject): bool
    {
        return $subject instanceof StubSubject;
    }

    public function evaluate(Viewer $viewer, RestrictionSubjectContract $subject): RestrictionDecision
    {
        $this->evaluations++;

        return $this->decision;
    }
}
