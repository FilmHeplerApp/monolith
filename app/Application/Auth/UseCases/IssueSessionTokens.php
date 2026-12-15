<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\DeviceHistoryContract;
use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\AuthSettings;
use App\Application\Auth\DTOs\DeviceInfo;
use App\Application\Auth\DTOs\IssuedSession;
use App\Application\Auth\Events\UserLoggedInFromNewDevice;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Domain\Shared\Contracts\ClockContract;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Exceptions\InvalidUserValueException;

final readonly class IssueSessionTokens
{
    public function __construct(
        private TokenIssuerContract       $tokens,
        private DeviceHistoryContract     $devices,
        private TransactionRunnerContract $transactions,
        private ClockContract             $clock,
        private AuthSettings              $settings,
    ) {}


    public function issue(
        User       $user,
        DeviceInfo $device,
        bool       $detectNewDevice,
    ): IssuedSession {
        $userId = $user->id ?? throw InvalidUserValueException::nonExistentUser();
        $now = $this->clock->now();
        $since = $now->modify(sprintf('-%d days', $this->settings->newDeviceWindowDays));
        $isNewDevice = $detectNewDevice && !$this->devices->hasSessionSince($userId, $device->deviceId, $since);
        $tokens = $this->tokens->issue($user, $device);

        if ($isNewDevice) {
            $this->transactions->afterCommit(static fn () => UserLoggedInFromNewDevice::dispatch(
                $userId,
                $tokens->sessionId,
                $device->deviceName,
                $device->platform,
                $now,
            ));
        }

        return new IssuedSession($tokens, $isNewDevice);
    }
}
