<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class ApiDate
{
    public static function format(DateTimeInterface $value): string
    {
        return DateTimeImmutable::createFromInterface($value)
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s\Z');
    }
}
