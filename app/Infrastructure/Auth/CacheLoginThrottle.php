<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Auth\Contracts\LoginThrottleContract;
use App\Application\Auth\DTOs\ThrottleState;
use App\Application\Auth\Enums\ThrottleScope;
use App\Domain\Shared\Contracts\ClockContract;
use DateTimeImmutable;
use Illuminate\Contracts\Cache\Repository;

final readonly class CacheLoginThrottle implements LoginThrottleContract
{
    public function __construct(
        private Repository    $cache,
        private ClockContract $clock,
        private int           $maxAttempts,
        private int           $lockSeconds,
    ) {}


    public function lockedUntil(ThrottleScope $scope, string $login): ?DateTimeImmutable
    {
        $until = $this->cache->get($this->lockKey($scope, $login));

        if ($until === null || (int) $until <= $this->clock->now()->getTimestamp()) {
            return null;
        }

        return new DateTimeImmutable()->setTimestamp((int) $until);
    }

    public function registerAttempt(ThrottleScope $scope, string $login): ThrottleState
    {
        $attempts = $this->incrementAttempts($scope, $login);

        if ($attempts > $this->maxAttempts) {
            return new ThrottleState(
                $attempts,
                $this->lockedUntil($scope, $login) ?? $this->lock($scope, $login),
                rejected: true,
            );
        }

        if ($attempts < $this->maxAttempts) {
            return new ThrottleState($attempts);
        }

        return new ThrottleState($attempts, $this->lock($scope, $login));
    }

    public function clear(ThrottleScope $scope, string $login): void
    {
        $this->cache->forget($this->attemptsKey($scope, $login));
        $this->cache->forget($this->lockKey($scope, $login));
    }


    private function incrementAttempts(ThrottleScope $scope, string $login): int
    {
        $attemptsKey = $this->attemptsKey($scope, $login);
        $this->cache->add($attemptsKey, 0, $this->lockSeconds);
        $attempts = (int) $this->cache->increment($attemptsKey);

        if ($attempts === 1) {
            $this->cache->touch($attemptsKey, $this->lockSeconds);
        }

        return $attempts;
    }

    private function lock(ThrottleScope $scope, string $login): DateTimeImmutable
    {
        $lockedUntil = $this->clock->now()->modify(sprintf('+%d seconds', $this->lockSeconds));
        $this->cache->add($this->lockKey($scope, $login), $lockedUntil->getTimestamp(), $this->lockSeconds);

        return $this->lockedUntil($scope, $login) ?? $lockedUntil;
    }

    private function attemptsKey(ThrottleScope $scope, string $login): string
    {
        return sprintf('auth:%s_failures:%s', $scope->value, self::subject($login));
    }

    private function lockKey(ThrottleScope $scope, string $login): string
    {
        return sprintf('auth:%s_lock:%s', $scope->value, self::subject($login));
    }

    private static function subject(string $login): string
    {
        return hash('sha256', $login);
    }
}
