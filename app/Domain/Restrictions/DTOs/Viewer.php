<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\DTOs;

use App\Domain\Users\Enums\User\UserRole;

final readonly class Viewer
{
    public static function administrator(): self
    {
        return new self(
            userId: null,
            age: null,
            role: UserRole::ADMIN,
            explicitContentAllowed: true,
            ageRatingBypassed: true,
        );
    }

    public function __construct(
        public ?int     $userId,
        public ?int     $age,
        public UserRole $role,
        public bool     $explicitContentAllowed,
        public bool     $ageRatingBypassed = false,
    ) {}
}
