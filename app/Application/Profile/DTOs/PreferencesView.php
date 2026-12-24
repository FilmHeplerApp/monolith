<?php

declare(strict_types=1);

namespace App\Application\Profile\DTOs;

use App\Domain\Users\Entities\UserPreference;
use App\Domain\Users\Enums\UserPreference\InterfaceType;
use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Enums\UserPreference\Theme;
use App\Domain\Users\ValueObjects\UserPreference\Timezone;

final readonly class PreferencesView
{
    public static function fromPreference(UserPreference $preference): self
    {
        return new self(
            timezone: $preference->timezone,
            theme: $preference->theme,
            language: $preference->language,
            interfaceType: $preference->interfaceType,
        );
    }

    public function __construct(
        public Timezone      $timezone,
        public Theme         $theme,
        public Language      $language,
        public InterfaceType $interfaceType,
    ) {}
}
