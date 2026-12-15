<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Users;

use App\Domain\Users\Services\SecretPhraseNormalizer;
use App\Infrastructure\Users\DictionarySecretPhraseGenerator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DictionarySecretPhraseGeneratorTest extends TestCase
{
    #[Test]
    public function the_dictionary_has_2048_unique_sorted_lowercase_words(): void
    {
        $words = file(self::dictionaryPath(), FILE_IGNORE_NEW_LINES);
        $sorted = $words;
        sort($sorted, SORT_STRING);

        self::assertCount(DictionarySecretPhraseGenerator::DICTIONARY_SIZE, $words);
        self::assertSame($words, array_values(array_unique($words)));
        self::assertSame($sorted, $words);

        foreach ($words as $word) {
            self::assertMatchesRegularExpression('/\A[а-яё]{3,8}\z/u', $word);
            self::assertStringNotContainsString('ё', $word);
        }
    }

    #[Test]
    public function it_generates_twelve_dictionary_words_that_survive_normalization(): void
    {
        $generator = new DictionarySecretPhraseGenerator(self::dictionaryPath());
        $dictionary = file(self::dictionaryPath(), FILE_IGNORE_NEW_LINES);

        $phrase = $generator->generate();
        $words = explode(' ', $phrase);

        self::assertCount(SecretPhraseNormalizer::WORD_COUNT, $words);
        self::assertSame([], array_diff($words, $dictionary));
        self::assertSame($phrase, new SecretPhraseNormalizer()->normalize($phrase));
        self::assertNotSame($phrase, $generator->generate());
    }

    #[Test]
    public function it_refuses_a_dictionary_of_the_wrong_size(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'dictionary');
        file_put_contents($path, "дом\nкот\n");

        try {
            $this->expectException(RuntimeException::class);
            new DictionarySecretPhraseGenerator($path)->generate();
        } finally {
            unlink($path);
        }
    }


    private static function dictionaryPath(): string
    {
        return dirname(__DIR__, 4).'/resources/secret_phrase/ru.txt';
    }
}
