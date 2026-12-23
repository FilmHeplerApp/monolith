<?php

declare(strict_types=1);

namespace Tests\Support\Auth;

use App\Application\Auth\Contracts\LoginThrottleContract;
use App\Application\Auth\DTOs\ThrottleState;
use App\Application\Auth\Enums\ThrottleScope;
use DateTimeImmutable;
use Tests\Support\FrozenClock;

final class InMemoryLoginThrottle implements LoginThrottleContract
{
    public array $attempts = [];
    public array $attemptsExpireAt = [];
    public array $locks = [];


    public function __construct(
        private readonly FrozenClock $clock,
        private readonly int         $maxAttempts = 5,
        private readonly int         $lockSeconds = 3600,
    ) {}


    public function lockedUntil(ThrottleScope $scope, string $login): ?DateTimeImmutable
    {
        $until = $this->locks[self::key($scope, $login)] ?? null;

        return $until !== null && $until > $this->clock->now() ? $until : null;
    }

    public function registerAttempt(ThrottleScope $scope, string $login): ThrottleState
    {
        $key = self::key($scope, $login);
        $attempts = $this->attemptsOf($scope, $login) + 1;
        $this->attempts[$key] = $attempts;

        if ($attempts === 1) {
            $this->attemptsExpireAt[$key] = $this->expiresAt();
        }

        if ($attempts > $this->maxAttempts) {
            return new ThrottleState($attempts, $this->lockedUntil($scope, $login) ?? $this->lock($key), rejected: true);
        }

        if ($attempts < $this->maxAttempts) {
            return new ThrottleState($attempts);
        }

        return new ThrottleState($attempts, $this->lock($key));
    }

    public function clear(ThrottleScope $scope, string $login): void
    {
        $key = self::key($scope, $login);
        unset($this->attempts[$key], $this->attemptsExpireAt[$key], $this->locks[$key]);
    }

    public function attemptsOf(ThrottleScope $scope, string $login): int
    {
        $key = self::key($scope, $login);
        $expiresAt = $this->attemptsExpireAt[$key] ?? null;

        if ($expiresAt !== null && $expiresAt <= $this->clock->now()) {
            unset($this->attempts[$key], $this->attemptsExpireAt[$key]);
        }

        return $this->attempts[$key] ?? 0;
    }


    private function lock(string $key): DateTimeImmutable
    {
        $lockedUntil = $this->locks[$key] ?? null;

        if ($lockedUntil === null || $lockedUntil <= $this->clock->now()) {
            $this->locks[$key] = $this->expiresAt();
        }

        return $this->locks[$key];
    }

    private function expiresAt(): DateTimeImmutable
    {
        return $this->clock->now()->modify(sprintf('+%d seconds', $this->lockSeconds));
    }

    private static function key(ThrottleScope $scope, string $login): string
    {
        return $scope->value.':'.$login;
    }
}
