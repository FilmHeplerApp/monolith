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
    public array $failures = [];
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

    public function registerFailure(ThrottleScope $scope, string $login): ThrottleState
    {
        $key = self::key($scope, $login);
        $failures = ($this->failures[$key] ?? 0) + 1;
        $this->failures[$key] = $failures;

        if ($failures < $this->maxAttempts) {
            return new ThrottleState($failures);
        }

        unset($this->failures[$key]);
        $this->locks[$key] = $this->clock->now()->modify(sprintf('+%d seconds', $this->lockSeconds));

        return new ThrottleState($failures, $this->locks[$key]);
    }

    public function clear(ThrottleScope $scope, string $login): void
    {
        unset($this->failures[self::key($scope, $login)]);
    }

    public function failuresOf(ThrottleScope $scope, string $login): int
    {
        return $this->failures[self::key($scope, $login)] ?? 0;
    }


    private static function key(ThrottleScope $scope, string $login): string
    {
        return $scope->value.':'.mb_strtolower($login);
    }
}
