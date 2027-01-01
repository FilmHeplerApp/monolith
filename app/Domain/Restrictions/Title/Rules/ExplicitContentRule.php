<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Title\Rules;

use App\Domain\Restrictions\DTOs\RestrictionDecision;
use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Restrictions\Enums\DenialReason;
use App\Domain\Restrictions\Title\DTOs\TitleSubject;
use App\Domain\Restrictions\Title\DTOs\TitleVisibilityCriteria;

final readonly class ExplicitContentRule extends TitleRule
{
    public const string CODE = 'explicit_content';


    private const int ADULT_AGE = 18;


    public function code(): string
    {
        return self::CODE;
    }

    public function contributeCriteria(Viewer $viewer, TitleVisibilityCriteria $criteria): TitleVisibilityCriteria
    {
        return $viewer->explicitContentAllowed ? $criteria : $criteria->withExcludeSexuallyExplicitContent();
    }


    protected function evaluateTitle(Viewer $viewer, TitleSubject $title): RestrictionDecision
    {
        return !$title->isSexuallyExplicit || $viewer->explicitContentAllowed
            ? RestrictionDecision::allow()
            : RestrictionDecision::deny(DenialReason::EXPLICIT_CONTENT_HIDDEN, ['min_age' => self::ADULT_AGE]);
    }
}
