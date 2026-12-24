<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Users\ValueObjects\User;

use App\Domain\Users\ValueObjects\User\Birthday;
use App\Domain\Users\ValueObjects\UserPreference\Timezone;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class BirthdayAgeTest extends TestCase
{
    public static function ages(): iterable
    {
        yield 'birthday has started for the user but not in UTC' => ['1995-11-20', '2026-11-19T22:00:00Z', 'Europe/Moscow', 31];
        yield 'the same moment for a user in UTC' => ['1995-11-20', '2026-11-19T22:00:00Z', 'UTC', 30];
        yield 'birthday has started in UTC but not for the user' => ['1995-11-20', '2026-11-20T03:00:00Z', 'America/New_York', 30];
        yield 'leap day before the first of March' => ['2000-02-29', '2026-02-28T12:00:00Z', 'UTC', 25];
        yield 'leap day on the first of March' => ['2000-02-29', '2026-03-01T12:00:00Z', 'UTC', 26];
        yield 'leap day in a leap year' => ['2000-02-29', '2028-02-29T12:00:00Z', 'UTC', 28];
        yield 'born tomorrow for the user' => ['2026-11-20', '2026-11-20T03:00:00Z', 'America/New_York', 0];
    }

    #[Test]
    #[DataProvider('ages')]
    public function it_counts_full_years_in_the_timezone_of_the_user(
        string $birthday,
        string $moment,
        string $timezone,
        int    $age,
    ): void {
        self::assertSame($age, Birthday::createFromDateTime(new DateTimeImmutable($birthday))->ageAt(
            new DateTimeImmutable($moment),
            Timezone::createFromString($timezone),
        ));
    }
}
