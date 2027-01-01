<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Contracts;

use App\Domain\Restrictions\DTOs\RestrictionDecision;
use App\Domain\Restrictions\DTOs\Viewer;

interface RestrictionRuleContract
{
    public function code(): string;

    public function supports(RestrictionSubjectContract $subject): bool;

    public function evaluate(Viewer $viewer, RestrictionSubjectContract $subject): RestrictionDecision;
}
