<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

use DateTimeImmutable;

final readonly class ThrottleState
{
    public function __construct(
        public int                $attempts,
        public ?DateTimeImmutable $lockedUntil = null,
        public bool               $rejected = false,
    ) {}
}
