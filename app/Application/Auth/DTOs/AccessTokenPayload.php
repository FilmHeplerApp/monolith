<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

use DateTimeImmutable;

final readonly class AccessTokenPayload
{
    public function __construct(
        public int               $userId,
        public string            $sessionId,
        public DateTimeImmutable $expiresAt,
    ) {}
}
