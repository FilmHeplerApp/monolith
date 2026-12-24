<?php

declare(strict_types=1);

namespace App\Application\Profile\UseCases;

use App\Application\Profile\DTOs\PreferencesView;
use App\Domain\Users\Entities\UserPreference;
use App\Domain\Users\Policies\TimezonePolicy;
use App\Domain\Users\Repositories\UserPreferenceRepository;

final readonly class GetMyPreferencesHandler
{
    public function __construct(
        private UserPreferenceRepository $preferences,
        private TimezonePolicy           $timezonePolicy,
    ) {}

    public function handle(int $userId): PreferencesView
    {
        return PreferencesView::fromPreference(
            $this->preferences->findByUserId($userId) ?? UserPreference::createDefault($userId, $this->timezonePolicy),
        );
    }
}
