<?php

declare(strict_types=1);

namespace App\Application\Auth\Exceptions;

use App\Application\Auth\Enums\ThrottleScope;
use DateTimeImmutable;
use RuntimeException;

final class AttemptsLockedException extends RuntimeException
{
    public function __construct(
        public readonly ThrottleScope     $scope,
        public readonly DateTimeImmutable $lockedUntil,
        public readonly int               $retryAfterSeconds,
    ) {
        parent::__construct('Too many failed attempts.');
    }
}
