<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

final readonly class SessionOwner
{
    public function __construct(
        public int    $userId,
        public string $sessionId,
    ) {}
}
