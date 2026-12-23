<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class SessionStateCache
{
    private const string KEY_PREFIX = 'auth:session_state:';
    private const string ACTIVE = '1';
    private const string REVOKED = '0';


    public function __construct(
        private Repository $cache,
        private int        $ttlSeconds,
    ) {}


    public function get(string $sessionId): ?bool
    {
        try {
            $value = $this->cache->get(self::KEY_PREFIX.$sessionId);
        } catch (Throwable $exception) {
            $this->warn('read', $exception);

            return null;
        }

        return $value === null ? null : (string) $value === self::ACTIVE;
    }

    public function fill(string $sessionId, bool $active): void
    {
        try {
            $this->cache->add(self::KEY_PREFIX.$sessionId, $active ? self::ACTIVE : self::REVOKED, $this->ttlSeconds);
        } catch (Throwable $exception) {
            $this->warn('write', $exception);
        }
    }

    public function markRevoked(string ...$sessionIds): void
    {
        foreach ($sessionIds as $sessionId) {
            try {
                $this->cache->put(self::KEY_PREFIX.$sessionId, self::REVOKED, $this->ttlSeconds);
            } catch (Throwable $exception) {
                $this->warn('write', $exception);
            }
        }
    }


    private function warn(string $operation, Throwable $exception): void
    {
        Log::warning('Session state cache is unavailable, the database is used.', [
            'operation' => $operation,
            'exception' => $exception::class,
        ]);
    }
}
