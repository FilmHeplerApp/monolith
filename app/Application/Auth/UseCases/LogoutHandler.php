<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\Enums\RevokeReason;
use App\Application\Auth\Events\UserLoggedOut;
use App\Application\Shared\Contracts\TransactionRunnerContract;

final readonly class LogoutHandler
{
    public function __construct(
        private TokenIssuerContract       $tokens,
        private TransactionRunnerContract $transactions,
    ) {}


    public function handle(AuthenticatedUser $user): void
    {
        $this->tokens->revokeSession($user->sessionId, RevokeReason::LOGOUT);
        $this->transactions->afterCommit(static fn () => UserLoggedOut::dispatch($user->userId, $user->sessionId));
    }
}
