<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\Enums\RevokeReason;
use App\Application\Auth\Events\UserLoggedOut;
use App\Application\Shared\Contracts\TransactionRunnerContract;

final readonly class RevokeUserSessionsHandler
{
    public function __construct(
        private TokenIssuerContract       $tokens,
        private TransactionRunnerContract $transactions,
    ) {}


    public function handle(
        int          $userId,
        RevokeReason $reason,
        ?string      $exceptSessionId = null,
    ): int {
        $revoked = 0;

        foreach ($this->tokens->listActiveSessions($userId) as $session) {
            if ($session->id === $exceptSessionId || !$this->tokens->revokeUserSession($userId, $session->id, $reason)) {
                continue;
            }

            $sessionId = $session->id;
            $this->transactions->afterCommit(static fn () => UserLoggedOut::dispatch($userId, $sessionId));
            $revoked++;
        }

        return $revoked + $this->tokens->revokeAllSessions($userId, $reason, $exceptSessionId);
    }
}
