<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Title\Rules;

use App\Domain\Restrictions\Contracts\RestrictionSubjectContract;
use App\Domain\Restrictions\DTOs\RestrictionDecision;
use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Restrictions\Title\Contracts\TitleRestrictionRuleContract;
use App\Domain\Restrictions\Title\DTOs\TitleSubject;
use LogicException;

abstract readonly class TitleRule implements TitleRestrictionRuleContract
{
    final public function supports(RestrictionSubjectContract $subject): bool
    {
        return $subject instanceof TitleSubject;
    }

    final public function evaluate(Viewer $viewer, RestrictionSubjectContract $subject): RestrictionDecision
    {
        if (!$subject instanceof TitleSubject) {
            throw new LogicException(sprintf('Rule "%s" does not support %s.', $this->code(), $subject::class));
        }

        return $this->evaluateTitle($viewer, $subject);
    }


    abstract protected function evaluateTitle(Viewer $viewer, TitleSubject $title): RestrictionDecision;
}
