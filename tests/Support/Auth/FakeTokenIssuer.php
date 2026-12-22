<?php

declare(strict_types=1);

namespace Tests\Support\Auth;

use App\Application\Auth\Contracts\DeviceHistoryContract;
use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\AccessTokenPayload;
use App\Application\Auth\DTOs\DeviceInfo;
use App\Application\Auth\DTOs\IssuedTokens;
use App\Application\Auth\DTOs\SessionOwner;
use App\Application\Auth\Enums\RevokeReason;
use App\Domain\Users\Entities\User;
use Closure;
use DateTimeImmutable;
use LogicException;
use Tests\Support\FrozenClock;

final class FakeTokenIssuer implements DeviceHistoryContract, TokenIssuerContract
{
    public array $sessions = [];


    public function __construct(private readonly FrozenClock $clock) {}


    public function issue(User $user, DeviceInfo $device): IssuedTokens
    {
        $sessionId = sprintf('%026d', count($this->sessions) + 1);
        $this->sessions[$sessionId] = ['userId' => (int) $user->id, 'deviceId' => $device->deviceId, 'createdAt' => $this->clock->now()];

        return new IssuedTokens(
            accessToken: 'access-'.$sessionId,
            accessTokenExpiresAt: $this->clock->now()->modify('+15 minutes'),
            refreshToken: 'refresh-'.$sessionId,
            refreshTokenExpiresAt: $this->clock->now()->modify('+30 days'),
            sessionId: $sessionId,
            tokenType: 'Bearer',
        );
    }

    public function hasSessionSince(
        int               $userId,
        string            $deviceId,
        DateTimeImmutable $since,
    ): bool {
        foreach ($this->sessions as $session) {
            if ($session['userId'] === $userId && $session['deviceId'] === $deviceId && $session['createdAt'] >= $since) {
                return true;
            }
        }

        return false;
    }

    public function refresh(string $refreshToken, Closure $resolveUser): IssuedTokens
    {
        throw new LogicException('Not used by these tests.');
    }

    public function validateAccess(string $accessToken): AccessTokenPayload
    {
        throw new LogicException('Not used by these tests.');
    }

    public function revokeSession(string $sessionId, RevokeReason $reason): void
    {
        throw new LogicException('Not used by these tests.');
    }

    public function revokeSessionByRefreshToken(string $refreshToken, RevokeReason $reason): SessionOwner
    {
        throw new LogicException('Not used by these tests.');
    }

    public function revokeUserSession(
        int          $userId,
        string       $sessionId,
        RevokeReason $reason,
    ): bool {
        throw new LogicException('Not used by these tests.');
    }

    public function revokeAllSessions(
        int          $userId,
        RevokeReason $reason,
        ?string      $exceptSessionId = null,
    ): int {
        throw new LogicException('Not used by these tests.');
    }

    public function listActiveSessions(int $userId): array
    {
        throw new LogicException('Not used by these tests.');
    }
}
