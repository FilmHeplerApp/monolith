<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\Events\UserLoggedOut;
use App\Domain\Users\Enums\UserPreference\InterfaceType;
use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Enums\UserPreference\Theme;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use App\Infrastructure\Persistence\Eloquent\Models\UserPreference as UserPreferenceModel;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Auth\HookedTokenIssuer;

final class SessionsTest extends AuthApiTestCase
{
    private const string SECOND_DEVICE_ID = '6a8d1e2f-3b4c-4d5e-8f60-718293a4b5c6';
    private const string THIRD_DEVICE_ID = '9c0e2f41-5a6b-4c7d-8e9f-a0b1c2d3e4f5';


    #[Test]
    public function logout_revokes_only_the_current_session(): void
    {
        Event::fake([UserLoggedOut::class]);
        $user = $this->createUser();
        $current = $this->issueTokens($user);
        $other = $this->issueTokens($user, self::SECOND_DEVICE_ID);
        $this->withToken($current->accessToken)->getJson(route('auth.sessions.index'))->assertOk();

        $this->withToken($current->accessToken)->postJson(route('auth.logout'))->assertNoContent();

        $this->assertApiError($this->withToken($current->accessToken)->getJson(route('auth.sessions.index')), 401, 'AUTH_SESSION_REVOKED');
        $this->withToken($other->accessToken)->getJson(route('auth.sessions.index'))->assertOk()->assertJsonCount(1, 'data');
        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $current->refreshToken]), 401, 'AUTH_SESSION_REVOKED');
        Event::assertDispatched(UserLoggedOut::class, static fn (UserLoggedOut $event): bool => $event->sessionId === $current->sessionId);
    }

    #[Test]
    public function logout_all_keeps_the_current_session_by_default(): void
    {
        Event::fake([UserLoggedOut::class]);
        $user = $this->createUser();
        $current = $this->issueTokens($user);
        $second = $this->issueTokens($user, self::SECOND_DEVICE_ID);
        $third = $this->issueTokens($user, self::THIRD_DEVICE_ID);

        $this->withToken($current->accessToken)
            ->postJson(route('auth.logout_all'))
            ->assertOk()
            ->assertExactJson(['data' => ['revoked_sessions' => 2]]);

        $this->withToken($current->accessToken)->getJson(route('auth.sessions.index'))->assertOk();
        $this->assertApiError($this->withToken($second->accessToken)->getJson(route('auth.sessions.index')), 401, 'AUTH_SESSION_REVOKED');
        $this->assertApiError($this->withToken($third->accessToken)->getJson(route('auth.sessions.index')), 401, 'AUTH_SESSION_REVOKED');
        Event::assertDispatchedTimes(UserLoggedOut::class, 2);
    }

    #[Test]
    public function logout_all_can_include_the_current_session(): void
    {
        $user = $this->createUser();
        $current = $this->issueTokens($user);
        $this->issueTokens($user, self::SECOND_DEVICE_ID);

        $this->withToken($current->accessToken)
            ->postJson(route('auth.logout_all', ['include_current' => 'true']))
            ->assertOk()
            ->assertJsonPath('data.revoked_sessions', 2);

        $this->assertApiError($this->withToken($current->accessToken)->getJson(route('auth.sessions.index')), 401, 'AUTH_SESSION_REVOKED');
    }

    #[Test]
    public function a_session_opened_during_logout_all_is_revoked_with_an_event(): void
    {
        Event::fake([UserLoggedOut::class]);
        $user = $this->createUser();
        $current = $this->issueTokens($user);
        $other = $this->issueTokens($user, self::SECOND_DEVICE_ID);
        $late = null;
        $this->app->instance(TokenIssuerContract::class, new HookedTokenIssuer(
            $this->app->make(TokenIssuerContract::class),
            function () use ($user, &$late): void {
                $late = $this->issueTokens($user, self::THIRD_DEVICE_ID);
            },
        ));

        $this->withToken($current->accessToken)
            ->postJson(route('auth.logout_all'))
            ->assertOk()
            ->assertJsonPath('data.revoked_sessions', 2);

        self::assertSame(
            [$current->sessionId],
            AuthSession::query()->whereNull(AuthSession::FIELD_REVOKED_AT)->pluck(AuthSession::FIELD_ID)->all(),
        );
        Event::assertDispatchedTimes(UserLoggedOut::class, 2);
        foreach ([$other->sessionId, $late?->sessionId] as $sessionId) {
            Event::assertDispatched(UserLoggedOut::class, static fn (UserLoggedOut $event): bool => $event->sessionId === $sessionId);
        }
    }

    #[Test]
    public function logout_all_accepts_include_current_as_a_json_boolean(): void
    {
        $user = $this->createUser();
        $current = $this->issueTokens($user);
        $this->issueTokens($user, self::SECOND_DEVICE_ID);

        $this->withToken($current->accessToken)
            ->postJson(route('auth.logout_all'), ['include_current' => false])
            ->assertOk()
            ->assertJsonPath('data.revoked_sessions', 1);
        $this->withToken($current->accessToken)->getJson(route('auth.sessions.index'))->assertOk();

        $this->withToken($current->accessToken)
            ->postJson(route('auth.logout_all'), ['include_current' => true])
            ->assertOk()
            ->assertJsonPath('data.revoked_sessions', 1);
        $this->assertApiError($this->withToken($current->accessToken)->getJson(route('auth.sessions.index')), 401, 'AUTH_SESSION_REVOKED');
    }

    #[Test]
    public function logout_all_rejects_an_unknown_include_current_value(): void
    {
        $current = $this->issueTokens($this->createUser());

        $this->assertApiError(
            $this->withToken($current->accessToken)->postJson(route('auth.logout_all', ['include_current' => 'yes'])),
            422,
            'VALIDATION_FAILED',
        )->assertJsonStructure(['error' => ['details' => ['fields' => ['include_current']]]]);

        $this->withToken($current->accessToken)->getJson(route('auth.sessions.index'))->assertOk();
    }

    #[Test]
    public function it_lists_active_sessions_and_marks_the_current_one(): void
    {
        $user = $this->createUser();
        $current = $this->issueTokens($user);
        $this->advanceTime('+1 minute');
        $other = $this->issueTokens($user, self::SECOND_DEVICE_ID);
        $revoked = $this->issueTokens($user, self::THIRD_DEVICE_ID);
        $this->withToken($revoked->accessToken)->postJson(route('auth.logout'))->assertNoContent();

        $response = $this->withToken($current->accessToken)->getJson(route('auth.sessions.index'));

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $other->sessionId)
            ->assertJsonPath('data.0.is_current', false)
            ->assertJsonPath('data.1.id', $current->sessionId)
            ->assertJsonPath('data.1.is_current', true)
            ->assertJsonPath('data.1.device_name', 'iPhone 15')
            ->assertJsonPath('data.1.platform', 'ios')
            ->assertJsonPath('data.1.app_version', '1.0.0')
            ->assertJsonPath('data.1.created_at', '2026-11-19T12:00:00Z')
            ->assertJsonMissingPath('data.0.ip_address');
    }

    #[Test]
    public function it_revokes_another_own_session_by_id(): void
    {
        $user = $this->createUser();
        $current = $this->issueTokens($user);
        $other = $this->issueTokens($user, self::SECOND_DEVICE_ID);

        $this->withToken($current->accessToken)->deleteJson(route('auth.sessions.destroy', $other->sessionId))->assertNoContent();

        $this->assertApiError($this->withToken($other->accessToken)->getJson(route('auth.sessions.index')), 401, 'AUTH_SESSION_REVOKED');
        self::assertSame('logout', AuthSession::query()->whereKey($other->sessionId)->value(AuthSession::FIELD_REVOKE_REASON));
    }

    #[Test]
    public function a_foreign_or_unknown_session_is_not_found(): void
    {
        $current = $this->issueTokens($this->createUser());
        $foreign = $this->issueTokens($this->createUser('other', 'other@example.com'));

        $this->assertApiError(
            $this->withToken($current->accessToken)->deleteJson(route('auth.sessions.destroy', $foreign->sessionId)),
            404,
            'NOT_FOUND',
        );
        $this->assertApiError(
            $this->withToken($current->accessToken)->deleteJson(route('auth.sessions.destroy', '01JD3M7Q8Y2W5V8R6X1C9B4N0T')),
            404,
            'NOT_FOUND',
        );
        $this->withToken($foreign->accessToken)->getJson(route('auth.sessions.index'))->assertOk();
    }

    #[Test]
    public function errors_follow_the_language_of_the_signed_in_user(): void
    {
        $user = $this->createUser();
        UserPreferenceModel::query()->insert([
            UserPreferenceModel::FIELD_USER_ID => $user->id,
            UserPreferenceModel::FIELD_TIMEZONE => 'Europe/Moscow',
            UserPreferenceModel::FIELD_THEME => Theme::SYSTEM->value,
            UserPreferenceModel::FIELD_LANGUAGE => Language::EN->value,
            UserPreferenceModel::FIELD_INTERFACE_TYPE => InterfaceType::SWIPE->value,
        ]);
        $tokens = $this->issueTokens($user);

        $response = $this->withToken($tokens->accessToken)
            ->withHeader('Accept-Language', 'ru')
            ->deleteJson(route('auth.sessions.destroy', '01JD3M7Q8Y2W5V8R6X1C9B4N0T'));

        $this->assertApiError($response, 404, 'NOT_FOUND')
            ->assertJsonPath('error.message', trans('api_errors.not_found', [], Language::EN->value));
    }
}
