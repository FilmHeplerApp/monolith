<?php

declare(strict_types=1);

namespace App\Application\Profile\DTOs;

use App\Domain\Users\Enums\UserPreference\InterfaceType;
use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Enums\UserPreference\Theme;

final readonly class UpdatePreferencesCommand
{
    public function __construct(
        public int            $userId,
        public ?string        $timezone = null,
        public ?Theme         $theme = null,
        public ?Language      $language = null,
        public ?InterfaceType $interfaceType = null,
    ) {}
}
