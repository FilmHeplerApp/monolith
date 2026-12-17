<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Domain\Users\Enums\User\UserStatus;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\ApiTestCase;

final class RefreshTokensTest extends ApiTestCase
{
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
        $old = $this->issueTokens($this->createUser());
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
        $user = $this->createUser();
        $tokens = $this->issueTokens($user);
        UserModel::query()->whereKey($user->id)->update([UserModel::FIELD_STATUS => UserStatus::BLOCKED->value]);

        $this->assertApiError($this->postJson(route('auth.refresh'), ['refresh_token' => $tokens->refreshToken]), 401, 'AUTH_SESSION_REVOKED');
        self::assertSame('account_unavailable', AuthSession::query()->value(AuthSession::FIELD_REVOKE_REASON));
    }

    #[Test]
    public function refresh_puts_the_current_role_into_the_new_access_token(): void
    {
        $user = $this->createUser();
        $tokens = $this->issueTokens($user);
        UserModel::query()->whereKey($user->id)->update([UserModel::FIELD_ROLE => 'admin']);

        $access = (string) $this->postJson(route('auth.refresh'), ['refresh_token' => $tokens->refreshToken])->json('data.tokens.access_token');
        $claims = json_decode(base64_decode(strtr(explode('.', $access)[1], '-_', '+/')), true);

        self::assertSame('admin', $claims['role']);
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
}
