<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

use App\Domain\Users\Entities\User;
use SensitiveParameter;

final readonly class AuthResult
{
    public function __construct(
        public User         $user,
        public IssuedTokens $tokens,
        #[SensitiveParameter]
        public ?string      $secretPhrase = null,
    ) {}


    public function __debugInfo(): array
    {
        return ['userId' => $this->user->id, 'sessionId' => $this->tokens->sessionId];
    }
}
