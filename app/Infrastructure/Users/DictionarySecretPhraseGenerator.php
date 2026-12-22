<?php

declare(strict_types=1);

namespace App\Infrastructure\Users;

use App\Application\Auth\Contracts\SecretPhraseGeneratorContract;
use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Services\SecretPhraseNormalizer;
use RuntimeException;

final class DictionarySecretPhraseGenerator implements SecretPhraseGeneratorContract
{
    public const int DICTIONARY_SIZE = 2048;


    private array $words = [];


    public function __construct(private readonly array $dictionaryPaths) {}


    public function generate(Language $language): string
    {
        $words = $this->words($language);
        $phrase = [];

        for ($i = 0; $i < SecretPhraseNormalizer::WORD_COUNT; $i++) {
            $phrase[] = $words[random_int(0, self::DICTIONARY_SIZE - 1)];
        }

        return implode(' ', $phrase);
    }


    private function words(Language $language): array
    {
        if (isset($this->words[$language->value])) {
            return $this->words[$language->value];
        }

        $path = $this->dictionaryPaths[$language->value]
            ?? throw new RuntimeException(sprintf('No secret phrase dictionary is configured for language "%s".', $language->value));
        $lines = is_readable($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;

        if ($lines === false || count($lines) !== self::DICTIONARY_SIZE) {
            throw new RuntimeException(sprintf('Secret phrase dictionary must contain exactly %d words.', self::DICTIONARY_SIZE));
        }

        return $this->words[$language->value] = array_values($lines);
    }
}
