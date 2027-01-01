<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Title\Rules;

use App\Domain\Restrictions\DTOs\RestrictionDecision;
use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Restrictions\Enums\DenialReason;
use App\Domain\Restrictions\Title\DTOs\TitleSubject;
use App\Domain\Restrictions\Title\DTOs\TitleVisibilityCriteria;

final readonly class AgeRatingRule extends TitleRule
{
    public const string CODE = 'age_rating';


    private const int MAX_RATING_FOR_UNKNOWN_AGE = 17;


    public function code(): string
    {
        return self::CODE;
    }

    public function contributeCriteria(Viewer $viewer, TitleVisibilityCriteria $criteria): TitleVisibilityCriteria
    {
        return $viewer->ageRatingBypassed ? $criteria : $criteria->withMaxAgeRating(self::maxRatingFor($viewer));
    }


    protected function evaluateTitle(Viewer $viewer, TitleSubject $title): RestrictionDecision
    {
        if ($viewer->ageRatingBypassed || $title->ageRating === null || $title->ageRating <= self::maxRatingFor($viewer)) {
            return RestrictionDecision::allow();
        }

        return RestrictionDecision::deny(DenialReason::AGE_RESTRICTED, ['min_age' => $title->ageRating]);
    }


    private static function maxRatingFor(Viewer $viewer): int
    {
        return $viewer->age ?? self::MAX_RATING_FOR_UNKNOWN_AGE;
    }
}
