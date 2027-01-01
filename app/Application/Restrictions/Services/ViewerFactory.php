<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Services;

use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Shared\Contracts\ClockContract;
use App\Domain\Users\Repositories\UserPreferenceRepository;
use App\Domain\Users\ValueObjects\UserPreference\Timezone;

final readonly class ViewerFactory
{
    public function __construct(
        private UserPreferenceRepository $preferences,
        private ClockContract            $clock,
    ) {}

    public function forUser(AuthenticatedUser $user): Viewer
    {
        return new Viewer(
            userId: $user->userId,
            age: $user->birthday?->ageAt($this->clock->now(), $this->timezoneOf($user->userId)),
            role: $user->role,
            explicitContentAllowed: false,
        );
    }


    private function timezoneOf(int $userId): Timezone
    {
        return $this->preferences->findByUserId($userId)?->timezone ?? Timezone::createFromString(Timezone::DEFAULT);
    }
}
