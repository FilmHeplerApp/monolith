<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

use App\Domain\Users\Enums\User\UserRole;
use App\Domain\Users\ValueObjects\User\Birthday;

final readonly class AuthenticatedUser
{
    public function __construct(
        public int       $userId,
        public UserRole  $role,
        public string    $sessionId,
        public ?Birthday $birthday,
    ) {}
}
