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

    public function registerFailure(ThrottleScope $scope, string $login): ThrottleState
    {
        $failuresKey = $this->failuresKey($scope, $login);
        $this->cache->add($failuresKey, 0, $this->lockSeconds);
        $failures = (int) $this->cache->increment($failuresKey);

        if ($failures < $this->maxAttempts) {
            return new ThrottleState($failures);
        }

        $lockedUntil = $this->clock->now()->modify(sprintf('+%d seconds', $this->lockSeconds));
        $this->cache->put($this->lockKey($scope, $login), $lockedUntil->getTimestamp(), $this->lockSeconds);
        $this->cache->forget($failuresKey);

        return new ThrottleState($failures, $lockedUntil);
    }

    public function clear(ThrottleScope $scope, string $login): void
    {
        $this->cache->forget($this->failuresKey($scope, $login));
    }


    private function failuresKey(ThrottleScope $scope, string $login): string
    {
        return sprintf('auth:%s_failures:%s', $scope->value, self::subject($login));
    }

    private function lockKey(ThrottleScope $scope, string $login): string
    {
        return sprintf('auth:%s_lock:%s', $scope->value, self::subject($login));
    }

    private static function subject(string $login): string
    {
        return hash('sha256', mb_strtolower(trim($login)));
    }
}
