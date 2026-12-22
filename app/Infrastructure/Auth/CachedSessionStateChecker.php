<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Domain\Shared\Contracts\ClockContract;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use FilmHelper\JwtAuth\Session\SessionStateCheckerInterface;

final readonly class CachedSessionStateChecker implements SessionStateCheckerInterface
{
    public function __construct(
        private SessionStateCache $cache,
        private ClockContract     $clock,
    ) {}


    public function isSessionActive(string $sessionId): bool
    {
        $cached = $this->cache->get($sessionId);

        if ($cached !== null) {
            return $cached;
        }

        $active = AuthSession::query()
            ->toBase()
            ->where(AuthSession::FIELD_ID, $sessionId)
            ->whereNull(AuthSession::FIELD_REVOKED_AT)
            ->where(AuthSession::FIELD_EXPIRES_AT, '>', DateColumns::toDatabase($this->clock->now()))
            ->exists();

        $this->cache->fill($sessionId, $active);

        return $active;
    }
}
