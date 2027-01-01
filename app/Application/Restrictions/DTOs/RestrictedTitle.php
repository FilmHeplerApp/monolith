<?php

declare(strict_types=1);

namespace App\Application\Restrictions\DTOs;

use App\Domain\Catalog\Enums\Title\AgeRating;

final readonly class RestrictedTitle
{
    public function __construct(
        public int        $id,
        public string     $uuid,
        public bool       $isBlocked,
        public ?AgeRating $adminAgeRating,
    ) {}
}
