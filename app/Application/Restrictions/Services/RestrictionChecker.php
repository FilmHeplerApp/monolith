<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Services;

use App\Application\Restrictions\Contracts\RestrictionCheckerContract;
use App\Domain\Restrictions\Contracts\RestrictionSubjectContract;
use App\Domain\Restrictions\DTOs\RestrictionDecision;
use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Restrictions\Services\RestrictionEngine;

final readonly class RestrictionChecker implements RestrictionCheckerContract
{
    public function __construct(private RestrictionEngine $engine) {}

    public function check(Viewer $viewer, RestrictionSubjectContract $subject): RestrictionDecision
    {
        return $this->engine->evaluate($viewer, $subject);
    }
}
