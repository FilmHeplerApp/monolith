<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\Enums\RevokeReason;
use App\Application\Auth\Events\UserLoggedOut;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use SensitiveParameter;

final readonly class RevokeRefreshTokenHandler
{
    public function __construct(
        private TokenIssuerContract       $tokens,
        private TransactionRunnerContract $transactions,
    ) {}


    public function handle(
        #[SensitiveParameter]
        string $refreshToken,
    ): void {
        $owner = $this->tokens->revokeSessionByRefreshToken($refreshToken, RevokeReason::LOGOUT);
        $this->transactions->afterCommit(static fn () => UserLoggedOut::dispatch($owner->userId, $owner->sessionId));
    }
}
