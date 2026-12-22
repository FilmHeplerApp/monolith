<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Users;

use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Services\SecretPhraseNormalizer;
use App\Infrastructure\Users\DictionarySecretPhraseGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DictionarySecretPhraseGeneratorTest extends TestCase
{
    private const array WORD_PATTERNS = [
        'ru' => '/\A[а-я]{3,8}\z/u',
        'en' => '/\A[a-z]{4,8}\z/',
    ];


    #[Test]
    #[DataProvider('languages')]
    public function the_dictionary_has_2048_unique_sorted_lowercase_words(Language $language): void
    {
        $words = file(self::dictionaryPath($language), FILE_IGNORE_NEW_LINES);
        $sorted = $words;
        sort($sorted, SORT_STRING);

        self::assertCount(DictionarySecretPhraseGenerator::DICTIONARY_SIZE, $words);
        self::assertSame($words, array_values(array_unique($words)));
        self::assertSame($sorted, $words);

        foreach ($words as $word) {
            self::assertMatchesRegularExpression(self::WORD_PATTERNS[$language->value], $word);
        }
    }

    #[Test]
    #[DataProvider('languages')]
    public function it_generates_twelve_dictionary_words_that_survive_normalization(Language $language): void
    {
        $generator = self::generator();
        $dictionary = file(self::dictionaryPath($language), FILE_IGNORE_NEW_LINES);

        $phrase = $generator->generate($language);
        $words = explode(' ', $phrase);

        self::assertCount(SecretPhraseNormalizer::WORD_COUNT, $words);
        self::assertSame([], array_diff($words, $dictionary));
        self::assertSame($phrase, new SecretPhraseNormalizer()->normalize($phrase));
        self::assertNotSame($phrase, $generator->generate($language));
    }

    #[Test]
    public function the_dictionaries_share_no_words(): void
    {
        self::assertSame([], array_intersect(
            file(self::dictionaryPath(Language::RU), FILE_IGNORE_NEW_LINES),
            file(self::dictionaryPath(Language::EN), FILE_IGNORE_NEW_LINES),
        ));
    }

    #[Test]
    public function it_refuses_a_dictionary_of_the_wrong_size(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'dictionary');
        file_put_contents($path, "дом\nкот\n");

        try {
            $this->expectException(RuntimeException::class);
            new DictionarySecretPhraseGenerator([Language::RU->value => $path])->generate(Language::RU);
        } finally {
            unlink($path);
        }
    }

    #[Test]
    public function it_refuses_a_language_without_a_dictionary(): void
    {
        $this->expectException(RuntimeException::class);

        new DictionarySecretPhraseGenerator([])->generate(Language::EN);
    }


    public static function languages(): array
    {
        return [
            'ru' => [Language::RU],
            'en' => [Language::EN],
        ];
    }


    private static function generator(): DictionarySecretPhraseGenerator
    {
        return new DictionarySecretPhraseGenerator([
            Language::RU->value => self::dictionaryPath(Language::RU),
            Language::EN->value => self::dictionaryPath(Language::EN),
        ]);
    }

    private static function dictionaryPath(Language $language): string
    {
        return sprintf('%s/resources/secret_phrase/%s.txt', dirname(__DIR__, 4), $language->value);
    }
}
