<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\IssuedTokens;
use App\Application\Auth\Enums\RevokeReason;
use App\Application\Auth\Exceptions\AuthTokenException;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Enums\User\UserStatus;
use App\Domain\Users\Repositories\UserRepository;
use SensitiveParameter;

final readonly class RefreshTokensHandler
{
    public function __construct(
        private TokenIssuerContract $tokens,
        private UserRepository      $users,
    ) {}


    public function handle(#[SensitiveParameter] string $refreshToken): IssuedTokens
    {
        return $this->tokens->refresh($refreshToken, function (int $userId, string $sessionId): User {
            $user = $this->users->findById($userId);

            if ($user === null || $user->status === UserStatus::BLOCKED) {
                $this->tokens->revokeSession($sessionId, RevokeReason::ACCOUNT_UNAVAILABLE);

                throw AuthTokenException::sessionRevoked();
            }

            return $user;
        });
    }
}
