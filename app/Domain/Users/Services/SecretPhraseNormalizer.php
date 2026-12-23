<?php

declare(strict_types=1);

namespace App\Domain\Users\Services;

use SensitiveParameter;

final readonly class SecretPhraseNormalizer
{
    public const int WORD_COUNT = 12;


    public function normalize(
        #[SensitiveParameter]
        string $phrase,
    ): ?string {
        if (preg_match('//u', $phrase) !== 1) {
            return null;
        }

        $normalized = str_replace('ё', 'е', mb_strtolower($phrase));
        $normalized = trim((string) preg_replace('/[\s,]+/u', ' ', $normalized));

        if ($normalized === '' || count(explode(' ', $normalized)) !== self::WORD_COUNT) {
            return null;
        }

        return $normalized;
    }

    public function digest(
        #[SensitiveParameter]
        string $normalizedPhrase,
    ): string {
        return hash('sha256', $normalizedPhrase);
    }
}
