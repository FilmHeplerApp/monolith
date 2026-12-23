<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

use DateTimeImmutable;
use SensitiveParameter;

final readonly class PasswordResetToken
{
    public function __construct(
        #[SensitiveParameter]
        public string            $token,
        public DateTimeImmutable $expiresAt,
    ) {}


    public function __debugInfo(): array
    {
        return ['expiresAt' => $this->expiresAt];
    }
}
