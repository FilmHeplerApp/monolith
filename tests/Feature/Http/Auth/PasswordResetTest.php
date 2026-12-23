<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\Events\UserPasswordChanged;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\Services\SecretPhraseNormalizer;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\Auth\ConflictingUserRepository;

final class PasswordResetTest extends AuthApiTestCase
{
    private const string PHRASE = 'ёлка дом кот лес мир сад сыр чай нос рот лук мох';
    private const string NEW_PASSWORD = 'Another-password2';


    #[Test]
    public function the_phrase_is_accepted_in_another_case_with_yo_and_commas(): void
    {
        $this->userWithPhrase();

        $response = $this->postJson(route('auth.password_reset.verify'), [
            'login' => 'ANTON@example.com',
            'secret_phrase' => '  Елка,ДОМ  кот, лес мир сад сыр чай нос рот лук МОХ ',
        ]);

        $response->assertOk()->assertJsonPath('data.expires_at', '2026-11-19T12:10:00Z');
        self::assertIsString($response->json('data.reset_token'));
    }

    #[Test]
    public function the_phrase_is_accepted_for_a_nickname_login(): void
    {
        $this->userWithPhrase();

        $this->postJson(route('auth.password_reset.verify'), ['login' => 'anton', 'secret_phrase' => self::PHRASE])->assertOk();
    }

    #[Test]
    public function a_wrong_phrase_or_unknown_login_is_rejected_the_same_way(): void
    {
        $this->userWithPhrase();

        $this->assertApiError(
            $this->postJson(route('auth.password_reset.verify'), ['login' => 'anton', 'secret_phrase' => 'дом '.self::PHRASE]),
            401,
            'AUTH_INVALID_SECRET_PHRASE',
        );
        $this->assertApiError(
            $this->postJson(route('auth.password_reset.verify'), ['login' => 'nobody', 'secret_phrase' => self::PHRASE]),
            401,
            'AUTH_INVALID_SECRET_PHRASE',
        );
    }

    #[Test]
    public function a_control_character_in_the_login_finds_no_user(): void
    {
        $this->userWithPhrase();

        $this->assertApiError(
            $this->postJson(route('auth.password_reset.verify'), ['login' => "anton\0zz", 'secret_phrase' => self::PHRASE]),
            401,
            'AUTH_INVALID_SECRET_PHRASE',
        );
    }

    #[Test]
    public function a_user_without_a_phrase_is_rejected_like_a_wrong_phrase(): void
    {
        $this->createUser();
        UserModel::query()->update([UserModel::FIELD_SECRET_PHRASE_HASH => null]);

        $this->assertApiError(
            $this->postJson(route('auth.password_reset.verify'), ['login' => 'anton', 'secret_phrase' => self::PHRASE]),
            401,
            'AUTH_INVALID_SECRET_PHRASE',
        );
    }

    #[Test]
    public function a_correct_phrase_clears_the_failed_attempts(): void
    {
        $this->userWithPhrase();
        $this->failPhrase(4);
        $this->resetToken();

        $this->failPhrase(4);

        $this->postJson(route('auth.password_reset.verify'), ['login' => 'anton', 'secret_phrase' => self::PHRASE])->assertOk();
    }

    #[Test]
    public function completing_the_reset_clears_the_failed_logins_by_email_and_nickname(): void
    {
        $this->userWithPhrase();
        foreach (range(1, 4) as $attempt) {
            $this->login('wrong-password');
            $this->login('wrong-password', 'anton@example.com');
        }

        $this->complete($this->resetToken())->assertNoContent();

        $this->assertApiError($this->login('wrong-password'), 401, 'AUTH_INVALID_CREDENTIALS')
            ->assertJsonPath('error.details.failed_attempts', 1);
        $this->assertApiError($this->login('wrong-password', 'ANTON@example.com'), 401, 'AUTH_INVALID_CREDENTIALS')
            ->assertJsonPath('error.details.failed_attempts', 1);
    }

    #[Test]
    public function a_concurrent_change_of_the_user_is_retried_once(): void
    {
        $this->userWithPhrase();
        $resetToken = $this->resetToken();
        $this->conflictOnNextSaves(1);

        $this->complete($resetToken)->assertNoContent();

        $this->login(self::NEW_PASSWORD)->assertOk();
    }

    #[Test]
    public function a_second_concurrent_change_of_the_user_is_a_conflict(): void
    {
        $this->userWithPhrase();
        $resetToken = $this->resetToken();
        $this->conflictOnNextSaves(2);

        $this->assertApiError($this->complete($resetToken), 409, 'CONFLICT');

        $this->login(self::PASSWORD)->assertOk();
    }

    #[Test]
    public function completing_the_reset_changes_the_password_and_revokes_all_sessions(): void
    {
        Event::fake([UserPasswordChanged::class]);
        $user = $this->userWithPhrase();
        $first = $this->issueTokens($user);
        $second = $this->issueTokens($user, '6a8d1e2f-3b4c-4d5e-8f60-718293a4b5c6');
        $resetToken = $this->resetToken();

        $this->postJson(route('auth.password_reset.complete'), [
            'reset_token' => $resetToken,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertNoContent();

        $this->assertApiError($this->login(self::PASSWORD), 401, 'AUTH_INVALID_CREDENTIALS');
        $this->login(self::NEW_PASSWORD)->assertOk();
        $this->assertApiError($this->withToken($first->accessToken)->getJson(route('auth.sessions.index')), 401, 'AUTH_SESSION_REVOKED');
        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $second->refreshToken]), 401, 'AUTH_SESSION_REVOKED');
        self::assertSame(
            ['password_changed', 'password_changed'],
            AuthSession::query()->whereKey([$first->sessionId, $second->sessionId])->pluck(AuthSession::FIELD_REVOKE_REASON)->all(),
        );
        Event::assertDispatched(UserPasswordChanged::class, static fn (UserPasswordChanged $event): bool => $event->userId === $user->id);
    }

    #[Test]
    public function a_failed_session_revocation_keeps_the_old_password(): void
    {
        Event::fake([UserPasswordChanged::class]);
        $user = $this->userWithPhrase();
        $session = $this->issueTokens($user);
        $resetToken = $this->resetToken();
        $this->mock(TokenIssuerContract::class)
            ->shouldReceive('listActiveSessions')
            ->andThrow(new RuntimeException('Sessions are unavailable.'));

        $this->assertApiError($this->complete($resetToken), 500, 'INTERNAL_ERROR');

        self::assertTrue(Hash::check(self::PASSWORD, (string) UserModel::query()->whereKey($user->id)->value(UserModel::FIELD_PASSWORD)));
        self::assertNull(AuthSession::query()->whereKey($session->sessionId)->value(AuthSession::FIELD_REVOKED_AT));
        Event::assertNotDispatched(UserPasswordChanged::class);
    }

    #[Test]
    public function a_reset_token_works_only_once(): void
    {
        $this->userWithPhrase();
        $resetToken = $this->resetToken();

        $this->complete($resetToken)->assertNoContent();

        $this->assertApiError($this->complete($resetToken), 401, 'AUTH_INVALID_RESET_TOKEN');
    }

    #[Test]
    public function a_reset_token_expires_after_ten_minutes(): void
    {
        $this->userWithPhrase();
        $resetToken = $this->resetToken();

        $this->advanceTime('+11 minutes');

        $this->assertApiError($this->complete($resetToken), 401, 'AUTH_INVALID_RESET_TOKEN');
    }

    #[Test]
    public function a_weak_password_keeps_the_reset_token(): void
    {
        $this->userWithPhrase();
        $resetToken = $this->resetToken();

        $this->assertApiError(
            $this->postJson(route('auth.password_reset.complete'), [
                'reset_token' => $resetToken,
                'password' => 'short',
                'password_confirmation' => 'short',
            ]),
            422,
            'VALIDATION_FAILED',
        )->assertJsonStructure(['error' => ['details' => ['fields' => ['password']]]]);

        $this->complete($resetToken)->assertNoContent();
    }

    #[Test]
    public function five_wrong_phrases_lock_the_reset(): void
    {
        $this->userWithPhrase();

        foreach (range(1, 5) as $attempt) {
            $this->assertApiError(
                $this->postJson(route('auth.password_reset.verify'), ['login' => 'anton', 'secret_phrase' => 'wrong']),
                401,
                'AUTH_INVALID_SECRET_PHRASE',
            );
        }

        $this->assertApiError(
            $this->postJson(route('auth.password_reset.verify'), ['login' => 'anton', 'secret_phrase' => self::PHRASE]),
            423,
            'AUTH_PASSWORD_RESET_LOCKED',
        )
            ->assertJsonPath('error.details.retry_after_seconds', 3600)
            ->assertHeader('Retry-After', '3600');
        $this->login(self::PASSWORD)->assertOk();
    }


    private function userWithPhrase(): User
    {
        $user = $this->createUser();
        $normalizer = new SecretPhraseNormalizer;
        UserModel::query()->whereKey($user->id)->update([
            UserModel::FIELD_SECRET_PHRASE_HASH => Hash::make($normalizer->digest((string) $normalizer->normalize(self::PHRASE))),
        ]);

        return $user;
    }

    private function resetToken(): string
    {
        return (string) $this->postJson(route('auth.password_reset.verify'), ['login' => 'anton', 'secret_phrase' => self::PHRASE])
            ->assertOk()
            ->json('data.reset_token');
    }

    private function complete(string $resetToken): TestResponse
    {
        return $this->postJson(route('auth.password_reset.complete'), [
            'reset_token' => $resetToken,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ]);
    }

    private function login(string $password, string $login = 'anton'): TestResponse
    {
        return $this->postJson(route('auth.login'), ['login' => $login, 'password' => $password, 'device' => $this->devicePayload()]);
    }

    private function failPhrase(int $times): void
    {
        foreach (range(1, $times) as $attempt) {
            $this->assertApiError(
                $this->postJson(route('auth.password_reset.verify'), ['login' => 'anton', 'secret_phrase' => 'wrong']),
                401,
                'AUTH_INVALID_SECRET_PHRASE',
            );
        }
    }

    private function conflictOnNextSaves(int $conflicts): void
    {
        $users = $this->app->make(UserRepository::class);
        $this->app->instance(UserRepository::class, new ConflictingUserRepository($users, $conflicts));
    }
}
