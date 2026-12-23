<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\Enums\RevokeReason;

final readonly class LogoutAllHandler
{
    public function __construct(private RevokeUserSessionsHandler $revokeSessions) {}


    public function handle(AuthenticatedUser $user, bool $includeCurrent): int
    {
        return $this->revokeSessions->handle(
            $user->userId,
            RevokeReason::LOGOUT_ALL,
            $includeCurrent ? null : $user->sessionId,
        );
    }
}
