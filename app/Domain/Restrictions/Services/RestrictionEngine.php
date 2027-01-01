<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Services;

use App\Domain\Restrictions\Contracts\RestrictionRuleContract;
use App\Domain\Restrictions\Contracts\RestrictionSubjectContract;
use App\Domain\Restrictions\DTOs\RestrictionDecision;
use App\Domain\Restrictions\DTOs\Viewer;

final readonly class RestrictionEngine
{
    /**
     * @param  list<RestrictionRuleContract>  $rules
     */
    public function __construct(private array $rules) {}

    public function evaluate(Viewer $viewer, RestrictionSubjectContract $subject): RestrictionDecision
    {
        foreach ($this->rules as $rule) {
            if (!$rule->supports($subject)) {
                continue;
            }

            $decision = $rule->evaluate($viewer, $subject);

            if (!$decision->isAllowed()) {
                return $decision;
            }
        }

        return RestrictionDecision::allow();
    }
}
