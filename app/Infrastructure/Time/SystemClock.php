<?php

declare(strict_types=1);

namespace App\Infrastructure\Time;

use App\Domain\Shared\Contracts\ClockContract;
use DateTimeImmutable;
use DateTimeZone;

final readonly class SystemClock implements ClockContract
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
