<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\DTOs\SessionView;

final readonly class ListSessionsHandler
{
    public function __construct(private TokenIssuerContract $tokens) {}


    public function handle(AuthenticatedUser $user): array
    {
        return array_map(
            static fn (SessionView $session): SessionView => $session->markCurrent($user->sessionId),
            $this->tokens->listActiveSessions($user->userId),
        );
    }
}
