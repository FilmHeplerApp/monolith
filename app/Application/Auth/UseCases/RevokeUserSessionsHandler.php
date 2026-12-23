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
        $attempted = $exceptSessionId === null ? [] : [$exceptSessionId => true];
        $revoked = 0;

        do {
            $sessionIds = $this->notAttemptedSessionIds($userId, $attempted);

            foreach ($sessionIds as $sessionId) {
                $attempted[$sessionId] = true;

                if ($this->tokens->revokeUserSession($userId, $sessionId, $reason)) {
                    $this->transactions->afterCommit(static fn () => UserLoggedOut::dispatch($userId, $sessionId));
                    $revoked++;
                }
            }
        } while ($sessionIds !== []);

        return $revoked;
    }


    private function notAttemptedSessionIds(int $userId, array $attempted): array
    {
        $sessionIds = [];

        foreach ($this->tokens->listActiveSessions($userId) as $session) {
            if (!isset($attempted[$session->id])) {
                $sessionIds[] = $session->id;
            }
        }

        return $sessionIds;
    }
}
