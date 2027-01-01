<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Contracts;

use App\Domain\Restrictions\Contracts\RestrictionSubjectContract;
use App\Domain\Restrictions\DTOs\RestrictionDecision;
use App\Domain\Restrictions\DTOs\Viewer;

interface RestrictionCheckerContract
{
    public function check(Viewer $viewer, RestrictionSubjectContract $subject): RestrictionDecision;
}
