<?php

declare(strict_types=1);

namespace App\Application\Auth\Contracts;

use App\Application\Auth\DTOs\ThrottleState;
use App\Application\Auth\Enums\ThrottleScope;
use DateTimeImmutable;

interface LoginThrottleContract
{
    public function lockedUntil(ThrottleScope $scope, string $login): ?DateTimeImmutable;

    public function registerFailure(ThrottleScope $scope, string $login): ThrottleState;

    public function clear(ThrottleScope $scope, string $login): void;
}
