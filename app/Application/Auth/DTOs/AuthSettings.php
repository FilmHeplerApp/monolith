<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

final readonly class AuthSettings
{
    public function __construct(
        public int $suggestResetAfterAttempts = 3,
        public int $newDeviceWindowDays = 180,
    ) {}
}
