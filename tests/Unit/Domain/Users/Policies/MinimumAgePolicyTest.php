<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Users\Policies;

use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\Policies\MinimumAgePolicy;
use App\Domain\Users\ValueObjects\User\Birthday;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\FrozenClock;

final class MinimumAgePolicyTest extends TestCase
{
    #[Test]
    public function it_counts_full_years(): void
    {
        $policy = new MinimumAgePolicy(FrozenClock::at('2026-03-12T00:30:00+03:00'), 0);

        self::assertSame(31, $policy->ageOn($this->birthday('1994-03-12')));
        self::assertSame(32, $policy->ageOn($this->birthday('1994-03-11')));
    }

    #[Test]
    public function it_allows_any_age_when_the_limit_is_off(): void
    {
        new MinimumAgePolicy(FrozenClock::at('2026-12-15T12:00:00Z'), 0)->assertAllowed($this->birthday('2026-12-01'));

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_rejects_a_user_younger_than_the_limit(): void
    {
        $policy = new MinimumAgePolicy(FrozenClock::at('2026-12-15T12:00:00Z'), 14);
        $policy->assertAllowed($this->birthday('2012-12-15'));

        try {
            $policy->assertAllowed($this->birthday('2012-12-16'));
            self::fail('A younger user must be rejected.');
        } catch (InvalidUserValueException $exception) {
            self::assertSame(InvalidUserValueException::FIELD_BIRTHDAY, $exception->field);
        }
    }


    private function birthday(string $date): Birthday
    {
        return Birthday::createFromDateTime(new DateTimeImmutable($date));
    }
}
