<?php

declare(strict_types=1);

namespace App\Domain\Users\ValueObjects\User;

use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\ValueObjects\UserPreference\Timezone;
use DateTimeImmutable;
use DateTimeZone;

final readonly class Birthday
{
    public static function createFromDateTime(DateTimeImmutable $birthday): self
    {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $birthday->format('Y-m-d'));

        if (!$day instanceof DateTimeImmutable) {
            throw InvalidUserValueException::invalidBirthday();
        }

        return new self($day);
    }

    public function getValue(): DateTimeImmutable
    {
        return $this->value;
    }

    public function ageAt(DateTimeImmutable $moment, Timezone $timezone): int
    {
        $localDay = $moment->setTimezone(new DateTimeZone($timezone->getValue()))->format('Y-m-d');

        return $this->value->diff(new DateTimeImmutable($localDay))->y;
    }


    private function __construct(
        private DateTimeImmutable $value,
    ) {}
}
