<?php

declare(strict_types=1);

namespace Tests\Feature\Http\System;

use App\Domain\Users\Enums\UserPreference\Language;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\ApiTestCase;
use Tests\Support\CreatesUserPreferencesSchema;
use Tests\Support\UsesIsolatedPostgresSchema;

final class LocaleTest extends ApiTestCase
{
    use CreatesUserPreferencesSchema;
    use UsesIsolatedPostgresSchema;


    private const string RUSSIAN = 'Ресурс не найден.';
    private const string ENGLISH = 'The resource was not found.';
    private const string URI = '/api/v1/testing/missing';


    public static function acceptLanguages(): array
    {
        return [
            'english' => ['en', self::ENGLISH],
            'english with region and weights' => ['en-US,en;q=0.9,ru;q=0.5', self::ENGLISH],
            'russian' => ['ru-RU', self::RUSSIAN],
            'first supported language wins' => ['fr-FR,de;q=0.9,en;q=0.8,ru;q=0.7', self::ENGLISH],
            'unsupported language falls back' => ['fr', self::RUSSIAN],
        ];
    }

    #[Test]
    public function without_a_header_messages_are_in_russian(): void
    {
        $this->getJson(self::URI)->assertJsonPath('error.message', self::RUSSIAN);
        $this->getJson('/api/v1/nope')->assertJsonPath('error.message', self::RUSSIAN);
    }

    #[Test]
    #[DataProvider('acceptLanguages')]
    public function the_accept_language_header_selects_the_language(string $header, string $message): void
    {
        $this->withHeader('Accept-Language', $header)->getJson(self::URI)->assertJsonPath('error.message', $message);
    }

    #[Test]
    #[DataProvider('acceptLanguages')]
    public function the_header_is_used_for_unmatched_routes(string $header, string $message): void
    {
        $this->withHeader('Accept-Language', $header)->getJson('/api/v1/nope')->assertJsonPath('error.message', $message);
    }

    #[Test]
    public function the_language_of_an_authenticated_user_wins_over_the_header(): void
    {
        $this->createUserPreferencesSchema();
        $userId = $this->createUserWithLanguage(Language::EN);
        $this->actingAs(new GenericUser(['id' => $userId]));

        $this->withHeader('Accept-Language', 'ru')->getJson(self::URI)->assertJsonPath('error.message', self::ENGLISH);
    }

    #[Test]
    public function an_authenticated_user_without_preferences_uses_the_header(): void
    {
        $this->createUserPreferencesSchema();
        $this->actingAs(new GenericUser(['id' => 999]));

        $this->withHeader('Accept-Language', 'en')->getJson(self::URI)->assertJsonPath('error.message', self::ENGLISH);
    }


    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->get(self::URI, static fn () => abort(404));
    }
}
