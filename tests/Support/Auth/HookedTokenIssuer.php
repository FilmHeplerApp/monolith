<?php

declare(strict_types=1);

namespace Tests\Support\Auth;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\AccessTokenPayload;
use App\Application\Auth\DTOs\DeviceInfo;
use App\Application\Auth\DTOs\IssuedTokens;
use App\Application\Auth\DTOs\SessionOwner;
use App\Application\Auth\Enums\RevokeReason;
use App\Domain\Users\Entities\User;
use Closure;

final class HookedTokenIssuer implements TokenIssuerContract
{
    public function __construct(
        private readonly TokenIssuerContract $tokens,
        private ?Closure                     $beforeFirstUserSessionRevoke = null,
    ) {}


    public function issue(User $user, DeviceInfo $device): IssuedTokens
    {
        return $this->tokens->issue($user, $device);
    }

    public function refresh(string $refreshToken, Closure $resolveUser): IssuedTokens
    {
        return $this->tokens->refresh($refreshToken, $resolveUser);
    }

    public function validateAccess(string $accessToken): AccessTokenPayload
    {
        return $this->tokens->validateAccess($accessToken);
    }

    public function revokeSession(string $sessionId, RevokeReason $reason): void
    {
        $this->tokens->revokeSession($sessionId, $reason);
    }

    public function revokeSessionByRefreshToken(string $refreshToken, RevokeReason $reason): SessionOwner
    {
        return $this->tokens->revokeSessionByRefreshToken($refreshToken, $reason);
    }

    public function revokeUserSession(
        int          $userId,
        string       $sessionId,
        RevokeReason $reason,
    ): bool {
        $hook = $this->beforeFirstUserSessionRevoke;
        $this->beforeFirstUserSessionRevoke = null;

        if ($hook !== null) {
            $hook();
        }

        return $this->tokens->revokeUserSession($userId, $sessionId, $reason);
    }

    public function listActiveSessions(int $userId): array
    {
        return $this->tokens->listActiveSessions($userId);
    }
}
