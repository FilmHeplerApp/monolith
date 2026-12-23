<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class DateColumns
{
    private const string FORMAT = 'Y-m-d H:i:s';


    public static function toDatabase(DateTimeInterface $value): string
    {
        return DateTimeImmutable::createFromInterface($value)
            ->setTimezone(new DateTimeZone('UTC'))
            ->format(self::FORMAT);
    }

    public static function fromDatabase(?string $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }

        return new DateTimeImmutable($value, new DateTimeZone('UTC'));
    }
}
