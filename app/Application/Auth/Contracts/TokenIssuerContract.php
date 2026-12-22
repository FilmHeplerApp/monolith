<?php

declare(strict_types=1);

namespace App\Application\Auth\Contracts;

use App\Application\Auth\DTOs\AccessTokenPayload;
use App\Application\Auth\DTOs\DeviceInfo;
use App\Application\Auth\DTOs\IssuedTokens;
use App\Application\Auth\DTOs\SessionOwner;
use App\Application\Auth\Enums\RevokeReason;
use App\Domain\Users\Entities\User;
use Closure;

interface TokenIssuerContract
{
    public function issue(User $user, DeviceInfo $device): IssuedTokens;

    public function refresh(string $refreshToken, Closure $resolveUser): IssuedTokens;

    public function validateAccess(string $accessToken): AccessTokenPayload;

    public function revokeSession(string $sessionId, RevokeReason $reason): void;

    public function revokeSessionByRefreshToken(string $refreshToken, RevokeReason $reason): SessionOwner;

    public function revokeUserSession(
        int          $userId,
        string       $sessionId,
        RevokeReason $reason,
    ): bool;

    public function revokeAllSessions(
        int          $userId,
        RevokeReason $reason,
        ?string      $exceptSessionId = null,
    ): int;

    public function listActiveSessions(int $userId): array;
}
