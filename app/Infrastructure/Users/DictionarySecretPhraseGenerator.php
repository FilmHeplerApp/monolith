<?php

declare(strict_types=1);

namespace App\Infrastructure\Users;

use App\Application\Auth\Contracts\SecretPhraseGeneratorContract;
use App\Domain\Users\Services\SecretPhraseNormalizer;
use RuntimeException;

final class DictionarySecretPhraseGenerator implements SecretPhraseGeneratorContract
{
    public const int DICTIONARY_SIZE = 2048;


    private ?array $words = null;


    public function __construct(private readonly string $dictionaryPath) {}


    public function generate(): string
    {
        $words = $this->words();
        $phrase = [];

        for ($i = 0; $i < SecretPhraseNormalizer::WORD_COUNT; $i++) {
            $phrase[] = $words[random_int(0, self::DICTIONARY_SIZE - 1)];
        }

        return implode(' ', $phrase);
    }


    private function words(): array
    {
        if ($this->words !== null) {
            return $this->words;
        }

        $lines = is_readable($this->dictionaryPath) ? file($this->dictionaryPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;

        if ($lines === false || count($lines) !== self::DICTIONARY_SIZE) {
            throw new RuntimeException(sprintf('Secret phrase dictionary must contain exactly %d words.', self::DICTIONARY_SIZE));
        }

        return $this->words = array_values($lines);
    }
}
