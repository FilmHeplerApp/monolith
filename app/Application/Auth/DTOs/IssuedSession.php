<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

final readonly class IssuedSession
{
    public function __construct(
        public IssuedTokens $tokens,
        public bool         $isNewDevice,
    ) {}
}
