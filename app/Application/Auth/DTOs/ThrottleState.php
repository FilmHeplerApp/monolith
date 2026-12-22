<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

use DateTimeImmutable;

final readonly class ThrottleState
{
    public function __construct(
        public int                $failedAttempts,
        public ?DateTimeImmutable $lockedUntil = null,
    ) {}
}
