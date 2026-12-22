<?php

declare(strict_types=1);

namespace App\Application\Auth\Services;

use App\Application\Auth\Contracts\LoginThrottleContract;
use App\Application\Auth\DTOs\ThrottleState;
use App\Application\Auth\Enums\ThrottleScope;
use App\Application\Auth\Exceptions\AttemptsLockedException;
use App\Domain\Shared\Contracts\ClockContract;
use Illuminate\Support\Facades\Log;

final readonly class ThrottleGuard
{
    private const string EMAIL_MARKER = '@';


    public function __construct(
        private LoginThrottleContract $throttle,
        private ClockContract         $clock,
    ) {}


    public static function loginHash(string $login): string
    {
        return substr(hash('sha256', self::subject($login)), 0, 12);
    }

    public function assertNotLocked(ThrottleScope $scope, string $login): void
    {
        $lockedUntil = $this->throttle->lockedUntil($scope, self::subject($login));

        if ($lockedUntil === null) {
            return;
        }

        throw new AttemptsLockedException(
            scope: $scope,
            lockedUntil: $lockedUntil,
            retryAfterSeconds: max(1, $lockedUntil->getTimestamp() - $this->clock->now()->getTimestamp()),
        );
    }

    public function registerFailure(
        ThrottleScope $scope,
        string        $login,
        ?string       $ip,
    ): ThrottleState {
        $state = $this->throttle->registerFailure($scope, self::subject($login));
        $context = ['scope' => $scope->value, 'login_hash' => self::loginHash($login), 'ip' => $ip];

        Log::notice('Authentication attempt failed.', [...$context, 'failed_attempts' => $state->failedAttempts]);

        if ($state->lockedUntil !== null) {
            Log::warning('Authentication attempts locked.', $context);
        }

        return $state;
    }

    public function clear(ThrottleScope $scope, string ...$logins): void
    {
        foreach ($logins as $login) {
            $this->throttle->clear($scope, self::subject($login));
        }
    }


    private static function subject(string $login): string
    {
        $login = trim($login);

        return str_contains($login, self::EMAIL_MARKER) ? mb_strtolower($login) : $login;
    }
}
