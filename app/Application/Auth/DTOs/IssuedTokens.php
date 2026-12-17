<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

use DateTimeImmutable;
use SensitiveParameter;

final readonly class IssuedTokens
{
    public function __construct(
        #[SensitiveParameter]
        public string            $accessToken,
        public DateTimeImmutable $accessTokenExpiresAt,
        #[SensitiveParameter]
        public string            $refreshToken,
        public DateTimeImmutable $refreshTokenExpiresAt,
        public string            $sessionId,
        public string            $tokenType,
    ) {}


    public function __debugInfo(): array
    {
        return [
            'accessTokenExpiresAt' => $this->accessTokenExpiresAt,
            'refreshTokenExpiresAt' => $this->refreshTokenExpiresAt,
            'sessionId' => $this->sessionId,
            'tokenType' => $this->tokenType,
        ];
    }
}
