<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\Enums\RevokeReason;
use App\Application\Auth\Events\UserLoggedOut;
use App\Application\Auth\Exceptions\SessionNotFoundException;
use App\Application\Shared\Contracts\TransactionRunnerContract;

final readonly class RevokeSessionHandler
{
    public function __construct(
        private TokenIssuerContract       $tokens,
        private TransactionRunnerContract $transactions,
    ) {}


    public function handle(AuthenticatedUser $user, string $sessionId): void
    {
        if (!$this->tokens->revokeUserSession($user->userId, $sessionId, RevokeReason::LOGOUT)) {
            throw new SessionNotFoundException;
        }

        $this->transactions->afterCommit(static fn () => UserLoggedOut::dispatch($user->userId, $sessionId));
    }
}
