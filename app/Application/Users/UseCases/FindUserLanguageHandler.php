<?php

declare(strict_types=1);

namespace App\Application\Users\UseCases;

use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Repositories\UserPreferenceRepository;

final readonly class FindUserLanguageHandler
{
    public function __construct(private UserPreferenceRepository $preferences) {}

    public function handle(int $userId): ?Language
    {
        return $this->preferences->findByUserId($userId)?->language;
    }
}
