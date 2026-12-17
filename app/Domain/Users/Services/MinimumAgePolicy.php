<?php

declare(strict_types=1);

namespace App\Domain\Users\Services;

use App\Domain\Shared\Contracts\ClockContract;
use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\ValueObjects\User\Birthday;
use DateTimeZone;

final readonly class MinimumAgePolicy
{
    public function __construct(
        private ClockContract $clock,
        private int           $minimumAge,
    ) {}


    public function ageOn(Birthday $birthday): int
    {
        $today = $this->clock->now()->setTimezone(new DateTimeZone('UTC'));

        return $birthday->getValue()->diff($today->setTime(0, 0))->y;
    }

    public function assertAllowed(Birthday $birthday): void
    {
        if ($this->minimumAge > 0 && $this->ageOn($birthday) < $this->minimumAge) {
            throw InvalidUserValueException::userTooYoung($this->minimumAge);
        }
    }
}
