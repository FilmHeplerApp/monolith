<?php

declare(strict_types=1);

namespace App\Domain\Users\Policies;

use App\Domain\Shared\Contracts\ClockContract;
use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\ValueObjects\User\Birthday;
use App\Domain\Users\ValueObjects\UserPreference\Timezone;

final readonly class MinimumAgePolicy
{
    public function __construct(
        private ClockContract $clock,
        private int           $minimumAge,
    ) {}


    public function ageOn(Birthday $birthday): int
    {
        return $birthday->ageAt($this->clock->now(), Timezone::createFromString('UTC'));
    }

    public function assertAllowed(Birthday $birthday): void
    {
        if ($this->minimumAge > 0 && $this->ageOn($birthday) < $this->minimumAge) {
            throw InvalidUserValueException::userTooYoung($this->minimumAge);
        }
    }
}
