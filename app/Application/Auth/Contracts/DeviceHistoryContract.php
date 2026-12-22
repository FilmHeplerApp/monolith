<?php

declare(strict_types=1);

namespace App\Application\Auth\Contracts;

use DateTimeImmutable;

interface DeviceHistoryContract
{
    public function hasSessionSince(
        int               $userId,
        string            $deviceId,
        DateTimeImmutable $since,
    ): bool;
}
