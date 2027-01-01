<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Restrictions;

use App\Domain\Restrictions\Title\DTOs\TitleVisibilityCriteria;
use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use Illuminate\Contracts\Database\Query\Builder;

final readonly class TitleVisibilityQueryApplier
{
    public function apply(
        Builder                 $query,
        TitleVisibilityCriteria $criteria,
        string                  $alias = Title::TABLE_NAME,
    ): void {
        $ageRating = $this->ageRatingExpression($query, $alias);

        if ($criteria->excludeBlocked) {
            $query->where($alias.'.'.Title::FIELD_IS_BLOCKED, false);
        }

        if ($criteria->maxAgeRating !== null) {
            $query->whereRaw("($ageRating is null or $ageRating <= ?)", [$criteria->maxAgeRating]);
        }

        if ($criteria->excludeUnknownAgeRating) {
            $query->whereRaw("$ageRating is not null");
        }

        if ($criteria->excludeSexuallyExplicitContent) {
            $query->where($alias.'.'.Title::FIELD_IS_SEXUALLY_EXPLICIT, false);
        }
    }

    public function ageRatingExpression(Builder $query, string $alias = Title::TABLE_NAME): string
    {
        $grammar = $query->getGrammar();

        return sprintf(
            'coalesce(%s, %s)',
            $grammar->wrap($alias.'.'.Title::FIELD_ADMIN_AGE_RATING),
            $grammar->wrap($alias.'.'.Title::FIELD_AGE_RATING),
        );
    }
}
