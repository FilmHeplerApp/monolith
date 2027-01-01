<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Title\DTOs;

use App\Domain\Restrictions\Contracts\RestrictionSubjectContract;

final readonly class TitleSubject implements RestrictionSubjectContract
{
    public function __construct(
        public bool $isBlocked,
        public ?int $ageRating,
        public bool $isSexuallyExplicit,
    ) {}
}
