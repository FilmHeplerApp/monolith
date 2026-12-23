<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Domain\Shared\Contracts\ClockContract;
use DateTimeImmutable;
use FilmHelper\JwtAuth\Clock\ClockInterface;

final readonly class PackageClockAdapter implements ClockInterface
{
    public function __construct(private ClockContract $clock) {}


    public function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }
}
