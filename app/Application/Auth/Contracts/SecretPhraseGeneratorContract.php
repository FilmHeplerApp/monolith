<?php

declare(strict_types=1);

namespace App\Application\Auth\Contracts;

use App\Domain\Users\Enums\UserPreference\Language;

interface SecretPhraseGeneratorContract
{
    public function generate(Language $language): string;
}
