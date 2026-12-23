<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Application\Auth\Events\UserLoggedOut;
use App\Domain\Users\Enums\User\UserStatus;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;

final class RefreshTokensTest extends AuthApiTestCase
{
    private const array VARYING_CLAIMS = ['iat', 'nbf', 'exp', 'jti'];


    #[Test]
    public function it_rotates_the_pair_and_the_new_pair_works(): void
    {
        $old = $this->issueTokens($this->createUser());
        $this->advanceTime('+5 minutes');

        $response = $this->postJson(route('auth.refresh'), ['refresh_token' => $old->refreshToken]);

        $response->assertOk()
            ->assertJsonPath('data.tokens.token_type', 'Bearer')
            ->assertJsonPath('data.tokens.access_token_expires_at', '2026-11-19T12:20:00Z');
        self::assertNotSame($old->refreshToken, $response->json('data.tokens.refresh_token'));
        $this->withToken((string) $response->json('data.tokens.access_token'))->getJson(route('auth.sessions.index'))->assertOk();
        $this->postJson(route('auth.refresh'), ['refresh_token' => $response->json('data.tokens.refresh_token')])->assertOk();
        self::assertSame('2026-11-19 12:05:00', AuthSession::query()->value(AuthSession::FIELD_LAST_USED_AT));
    }

    #[Test]
    public function a_repeated_refresh_within_the_grace_period_is_a_conflict(): void
    {
        $old = $this->issueTokens($this->createUser());
        $new = $this->postJson(route('auth.refresh'), ['refresh_token' => $old->refreshToken])->assertOk();
        $this->advanceTime('+2 seconds');

        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $old->refreshToken]), 409, 'AUTH_REFRESH_TOKEN_ALREADY_ROTATED');
        $this->postJson(route('auth.refresh'), ['refresh_token' => $new->json('data.tokens.refresh_token')])->assertOk();
    }

    #[Test]
    public function a_reused_refresh_token_revokes_the_whole_session(): void
    {
        Event::fake([UserLoggedOut::class]);
        $user = $this->createUser();
        $old = $this->issueTokens($user);
        $new = $this->postJson(route('auth.refresh'), ['refresh_token' => $old->refreshToken])->assertOk();
        $this->advanceTime('+20 seconds');

        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $old->refreshToken]), 401, 'AUTH_REFRESH_TOKEN_REUSED');
        $this->assertApiError(
            $this->postJson(route('auth.refresh'), ['refresh_token' => $new->json('data.tokens.refresh_token')]),
            401,
            'AUTH_SESSION_REVOKED',
        );
        $this->assertApiError(
            $this->withToken((string) $new->json('data.tokens.access_token'))->getJson(route('auth.sessions.index')),
            401,
            'AUTH_SESSION_REVOKED',
        );
        self::assertSame('reuse_detected', AuthSession::query()->value(AuthSession::FIELD_REVOKE_REASON));
        Event::assertDispatchedTimes(UserLoggedOut::class, 1);
        Event::assertDispatched(UserLoggedOut::class, static fn (UserLoggedOut $event): bool => $event->userId === $user->id && $event->sessionId === $old->sessionId);
    }

    #[Test]
    public function a_rejected_refresh_does_not_announce_a_logout(): void
    {
        Event::fake([UserLoggedOut::class]);
        $old = $this->issueTokens($this->createUser());
        $this->postJson(route('auth.refresh'), ['refresh_token' => $old->refreshToken])->assertOk();

        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $old->refreshToken]), 409, 'AUTH_REFRESH_TOKEN_ALREADY_ROTATED');
        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => 'garbage']), 401, 'AUTH_REFRESH_TOKEN_INVALID');

        Event::assertNotDispatched(UserLoggedOut::class);
    }

    #[Test]
    public function an_unknown_refresh_token_is_rejected(): void
    {
        $this->assertApiError(
            $this->postJson(route('auth.refresh'), ['refresh_token' => 'rt1.01JD3M7Q8Y2W5V8R6X1C9B4N0T.'.str_repeat('a', 43)]),
            401,
            'AUTH_REFRESH_TOKEN_INVALID',
        );
        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => 'garbage']), 401, 'AUTH_REFRESH_TOKEN_INVALID');
    }

    #[Test]
    public function an_expired_refresh_token_is_rejected(): void
    {
        $old = $this->issueTokens($this->createUser());
        $this->advanceTime('+31 days');

        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $old->refreshToken]), 401, 'AUTH_REFRESH_TOKEN_INVALID');
    }

    #[Test]
    public function refresh_of_a_blocked_user_revokes_the_session(): void
    {
        Event::fake([UserLoggedOut::class]);
        $user = $this->createUser();
        $tokens = $this->issueTokens($user);
        UserModel::query()->whereKey($user->id)->update([UserModel::FIELD_STATUS => UserStatus::BLOCKED->value]);

        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $tokens->refreshToken]), 401, 'AUTH_SESSION_REVOKED');
        self::assertSame('account_unavailable', AuthSession::query()->value(AuthSession::FIELD_REVOKE_REASON));
        Event::assertDispatched(UserLoggedOut::class, static fn (UserLoggedOut $event): bool => $event->userId === $user->id && $event->sessionId === $tokens->sessionId);
    }

    #[Test]
    public function refresh_of_a_deleted_user_revokes_the_session(): void
    {
        $user = $this->createUser();
        $tokens = $this->issueTokens($user);
        UserModel::query()->whereKey($user->id)->delete();
        Event::fake([UserLoggedOut::class]);

        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $tokens->refreshToken]), 401, 'AUTH_SESSION_REVOKED');
        self::assertSame('account_unavailable', AuthSession::query()->value(AuthSession::FIELD_REVOKE_REASON));
        Event::assertDispatched(UserLoggedOut::class, static fn (UserLoggedOut $event): bool => $event->userId === $user->id && $event->sessionId === $tokens->sessionId);
    }

    #[Test]
    public function a_session_ends_after_ninety_days_even_when_it_is_refreshed(): void
    {
        $refreshToken = $this->issueTokens($this->createUser())->refreshToken;

        foreach (range(1, 3) as $rotation) {
            $this->advanceTime('+29 days');
            $response = $this->postJson(route('auth.refresh'), ['refresh_token' => $refreshToken])->assertOk();
            $refreshToken = (string) $response->json('data.tokens.refresh_token');
        }

        $response->assertJsonPath('data.tokens.refresh_token_expires_at', '2027-02-17T12:00:00Z');
        $this->advanceTime('+4 days');
        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $refreshToken]), 401, 'AUTH_SESSION_REVOKED');
    }

    #[Test]
    public function refresh_puts_the_current_role_into_the_new_access_token(): void
    {
        $user = $this->createUser();
        $tokens = $this->issueTokens($user);
        UserModel::query()->whereKey($user->id)->update([UserModel::FIELD_ROLE => 'admin']);

        $access = (string) $this->postJson(route('auth.refresh'), ['refresh_token' => $tokens->refreshToken])->json('data.tokens.access_token');

        self::assertSame('admin', self::claims($access)['role']);
    }

    #[Test]
    public function login_and_refresh_issue_access_tokens_with_the_same_claims(): void
    {
        $this->createUser();
        $login = $this->postJson(route('auth.login'), ['login' => 'anton', 'password' => self::PASSWORD, 'device' => $this->devicePayload()]);
        $this->advanceTime('+5 minutes');
        $refresh = $this->postJson(route('auth.refresh'), ['refresh_token' => $login->json('data.tokens.refresh_token')]);

        $issued = self::claims((string) $login->json('data.tokens.access_token'));
        $refreshed = self::claims((string) $refresh->json('data.tokens.access_token'));
        $varying = array_flip(self::VARYING_CLAIMS);

        self::assertEqualsCanonicalizing(array_keys($issued), array_keys($refreshed));
        self::assertSame(array_diff_key($issued, $varying), array_diff_key($refreshed, $varying));
        self::assertSame('user', $refreshed['role']);
    }

    #[Test]
    public function a_refresh_token_revokes_its_own_session(): void
    {
        $user = $this->createUser();
        $first = $this->issueTokens($user);
        $second = $this->issueTokens($user, '6a8d1e2f-3b4c-4d5e-8f60-718293a4b5c6');

        $this->postJson(route('auth.revoke'), ['refresh_token' => $first->refreshToken])->assertNoContent();

        $this->assertApiError($this->withToken($first->accessToken)->getJson(route('auth.sessions.index')), 401, 'AUTH_SESSION_REVOKED');
        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $first->refreshToken]), 401, 'AUTH_SESSION_REVOKED');
        $this->withToken($second->accessToken)->getJson(route('auth.sessions.index'))->assertOk();
        $this->assertApiError(
            $this->postJson(route('auth.revoke'), ['refresh_token' => 'rt1.'.$second->sessionId.'.'.str_repeat('b', 43)]),
            401,
            'AUTH_REFRESH_TOKEN_INVALID',
        );
    }

    #[Test]
    public function revoking_the_same_refresh_token_again_announces_the_logout_again(): void
    {
        Event::fake([UserLoggedOut::class]);
        $tokens = $this->issueTokens($this->createUser());

        $this->postJson(route('auth.revoke'), ['refresh_token' => $tokens->refreshToken])->assertNoContent();
        $this->postJson(route('auth.revoke'), ['refresh_token' => $tokens->refreshToken])->assertNoContent();

        Event::assertDispatchedTimes(UserLoggedOut::class, 2);
    }


    private static function claims(string $accessToken): array
    {
        return json_decode(base64_decode(strtr(explode('.', $accessToken)[1], '-_', '+/')), true, flags: JSON_THROW_ON_ERROR);
    }
}
