<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Application\Auth\Events\UserLoggedInFromNewDevice;
use App\Application\Auth\Events\UserRegistered;
use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Enums\UserPreference\Theme;
use App\Domain\Users\Repositories\UserPreferenceRepository;
use App\Domain\Users\Services\SecretPhraseNormalizer;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserPreference as UserPreferenceModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

final class RegisterTest extends AuthApiTestCase
{
    #[Test]
    public function it_registers_a_user_with_a_secret_phrase_and_default_preferences(): void
    {
        Event::fake([UserRegistered::class, UserLoggedInFromNewDevice::class]);

        $response = $this->withHeader('Accept-Language', 'ru')->postJson(route('auth.register'), $this->payload());

        $response->assertCreated()
            ->assertJsonPath('data.user.nickname', 'anton')
            ->assertJsonPath('data.user.email', 'anton@example.com')
            ->assertJsonPath('data.user.role', 'user')
            ->assertJsonPath('data.tokens.token_type', 'Bearer')
            ->assertJsonPath('data.tokens.access_token_expires_at', '2026-11-19T12:15:00Z')
            ->assertJsonPath('data.tokens.refresh_token_expires_at', '2026-12-19T12:00:00Z');

        $phrase = (string) $response->json('data.secret_phrase');
        $words = explode(' ', $phrase);
        $dictionary = file(resource_path('secret_phrase/ru.txt'), FILE_IGNORE_NEW_LINES);
        $normalizer = new SecretPhraseNormalizer;
        $user = UserModel::query()->firstOrFail();
        $preference = UserPreferenceModel::query()->where(UserPreferenceModel::FIELD_USER_ID, $user->id)->firstOrFail();

        self::assertCount(12, $words);
        self::assertSame([], array_diff($words, $dictionary));
        self::assertTrue(Hash::check($normalizer->digest((string) $normalizer->normalize($phrase)), (string) $user->secret_phrase_hash));
        self::assertSame('Europe/Moscow', $preference->timezone);
        self::assertSame(Theme::SYSTEM, $preference->theme);
        self::assertSame(Language::RU, $preference->language);
        self::assertSame(1, AuthSession::query()->count());
        Event::assertDispatched(UserRegistered::class, static fn (UserRegistered $event): bool => $event->userId === $user->id);
        Event::assertNotDispatched(UserLoggedInFromNewDevice::class);
        $this->withToken((string) $response->json('data.tokens.access_token'))
            ->getJson(route('auth.sessions.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    #[Test]
    public function an_english_speaking_client_gets_an_english_phrase_and_english_preferences(): void
    {
        $response = $this->withHeader('Accept-Language', 'en-US,en;q=0.9')->postJson(route('auth.register'), $this->payload());

        $response->assertCreated();

        $phrase = (string) $response->json('data.secret_phrase');
        $dictionary = file(resource_path('secret_phrase/en.txt'), FILE_IGNORE_NEW_LINES);
        $preference = UserPreferenceModel::query()->firstOrFail();

        self::assertCount(12, explode(' ', $phrase));
        self::assertSame([], array_diff(explode(' ', $phrase), $dictionary));
        self::assertSame(Language::EN, $preference->language);
        $this->postJson(route('auth.password_reset.verify'), ['login' => 'anton', 'secret_phrase' => '  '.mb_strtoupper(str_replace(' ', ', ', $phrase)).' '])
            ->assertOk();
    }

    #[Test]
    public function it_uses_a_valid_device_timezone_and_ignores_an_invalid_one(): void
    {
        $this->postJson(route('auth.register'), $this->payload(device: ['timezone' => 'Asia/Tokyo']))->assertCreated();
        $this->postJson(route('auth.register'), $this->payload('second', 'second@example.com', device: ['timezone' => 'Mars/Olympus']))->assertCreated();

        self::assertSame(['Asia/Tokyo', 'Europe/Moscow'], UserPreferenceModel::query()->orderBy('id')->pluck(UserPreferenceModel::FIELD_TIMEZONE)->all());
    }

    #[Test]
    public function it_rejects_an_email_taken_in_another_case(): void
    {
        $this->createUser(email: 'anton@example.com');

        $this->assertApiError(
            $this->postJson(route('auth.register'), $this->payload('other', 'Anton@Example.COM')),
            409,
            'AUTH_EMAIL_TAKEN',
        );
    }

    #[Test]
    public function it_rejects_a_taken_nickname(): void
    {
        $this->createUser(nickname: 'anton', email: 'first@example.com');

        $this->assertApiError($this->postJson(route('auth.register'), $this->payload('anton')), 409, 'AUTH_NICKNAME_TAKEN');
    }

    #[Test]
    public function it_rejects_the_nickname_of_a_soft_deleted_user(): void
    {
        $user = $this->createUser(nickname: 'anton', email: 'first@example.com');
        UserModel::query()->whereKey($user->id)->delete();

        $this->assertApiError($this->postJson(route('auth.register'), $this->payload('anton')), 409, 'AUTH_NICKNAME_TAKEN');
    }

    #[Test]
    public function a_failure_inside_the_transaction_leaves_no_user_and_no_event(): void
    {
        Event::fake([UserRegistered::class]);
        $this->mock(UserPreferenceRepository::class)
            ->shouldReceive('save')
            ->andThrow(new RuntimeException('Preferences are unavailable.'));

        $this->assertApiError($this->postJson(route('auth.register'), $this->payload()), 500, 'INTERNAL_ERROR');

        self::assertSame(0, DB::table(UserModel::TABLE_NAME)->count());
        self::assertSame(0, AuthSession::query()->count());
        Event::assertNotDispatched(UserRegistered::class);
    }

    #[Test]
    #[DataProvider('invalidPayloads')]
    public function it_rejects_invalid_input(array $overrides, string $field): void
    {
        $response = $this->postJson(route('auth.register'), [...$this->payload(), ...$overrides]);

        $this->assertApiError($response, 422, 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['details' => ['fields' => [$field]]]]);
        self::assertSame(0, DB::table(UserModel::TABLE_NAME)->count());
    }

    public static function invalidPayloads(): array
    {
        return [
            'password with #' => [['password' => 'secret#pass', 'password_confirmation' => 'secret#pass'], 'password'],
            'confirmation mismatch' => [['password_confirmation' => 'another-password'], 'password'],
            'nickname with @' => [['nickname' => 'anton@x'], 'nickname'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'birthday in wrong format' => [['birthday' => '12.03.1994'], 'birthday'],
            'unknown platform' => [['device' => ['device_id' => self::DEVICE_ID, 'platform' => 'windows']], 'device.platform'],
        ];
    }


    private function payload(
        string $nickname = 'anton',
        string $email = 'anton@example.com',
        array  $device = [],
    ): array {
        return [
            'nickname' => $nickname,
            'email' => $email,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'birthday' => '1994-03-12',
            'device' => [...$this->devicePayload(), ...$device],
        ];
    }
}
