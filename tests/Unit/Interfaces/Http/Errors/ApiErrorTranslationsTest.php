<?php

declare(strict_types=1);

namespace Tests\Unit\Interfaces\Http\Errors;

use App\Domain\Users\Enums\UserPreference\Language;
use App\Interfaces\Http\Errors\ApiErrorCode;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ApiErrorTranslationsTest extends TestCase
{
    private const string CODES_DIRECTORY = 'app/Interfaces/Http/Errors/Codes';
    private const string CODES_NAMESPACE = 'App\\Interfaces\\Http\\Errors\\Codes\\';
    private const string MESSAGES_FILE = 'api_errors';


    public static function locales(): iterable
    {
        foreach (Language::cases() as $language) {
            yield $language->value => [$language];
        }
    }

    #[Test]
    public function the_codes_directory_contains_only_error_code_enums(): void
    {
        $classes = self::codeClasses();

        self::assertNotEmpty($classes);

        foreach ($classes as $class) {
            self::assertTrue(enum_exists($class), $class.' must be an enum.');
            self::assertTrue(is_subclass_of($class, ApiErrorCode::class), $class.' must implement '.ApiErrorCode::class.'.');
        }
    }

    #[Test]
    public function codes_are_unique_and_in_upper_snake_case(): void
    {
        $codes = array_map(static fn (ApiErrorCode $code): string => $code->code(), self::cases());

        self::assertSame(array_values(array_unique($codes)), $codes);

        foreach ($codes as $code) {
            self::assertMatchesRegularExpression('/\A[A-Z][A-Z0-9]*(_[A-Z0-9]+)*\z/', $code);
        }
    }

    #[Test]
    #[DataProvider('locales')]
    public function every_code_has_a_message(Language $language): void
    {
        foreach (self::cases() as $code) {
            self::assertTrue(
                Lang::hasForLocale($code->messageKey(), $language->value),
                sprintf('Translation "%s" is missing for locale "%s".', $code->messageKey(), $language->value),
            );
        }
    }

    #[Test]
    #[DataProvider('locales')]
    public function every_message_belongs_to_a_code(Language $language): void
    {
        $keys = array_map(static fn (ApiErrorCode $code): string => $code->messageKey(), self::cases());
        $messages = array_keys(require lang_path($language->value.'/'.self::MESSAGES_FILE.'.php'));

        foreach ($messages as $message) {
            self::assertContains(self::MESSAGES_FILE.'.'.$message, $keys, sprintf('Message "%s" in locale "%s" has no error code.', $message, $language->value));
        }
    }


    private static function cases(): array
    {
        return array_merge(...array_map(static fn (string $class): array => $class::cases(), self::codeClasses()));
    }

    private static function codeClasses(): array
    {
        $files = glob(base_path(self::CODES_DIRECTORY.'/*.php')) ?: [];

        return array_map(static fn (string $file): string => self::CODES_NAMESPACE.basename($file, '.php'), $files);
    }
}
