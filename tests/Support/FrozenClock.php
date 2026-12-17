<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Shared\Contracts\ClockContract;
use DateTimeImmutable;
use DateTimeZone;

final class FrozenClock implements ClockContract
{
    public function __construct(private DateTimeImmutable $now) {}

    public static function at(string $time): self
    {
        return new self(new DateTimeImmutable($time, new DateTimeZone('UTC')));
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    public function advance(string $modifier): void
    {
        $this->now = $this->now->modify($modifier);
    }
}
