<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Domain\Users\Enums\User\UserStatus;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use FilmHelper\JwtAuth\Jwt\JwtEncoder;
use FilmHelper\JwtAuth\Key\KeyLoader;
use FilmHelper\JwtAuth\Key\SigningKey;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

final class AccessTokenTest extends AuthApiTestCase
{
    #[Test]
    public function a_protected_route_requires_a_token(): void
    {
        $this->assertApiError($this->getJson(route('auth.sessions.index')), 401, 'AUTH_TOKEN_MISSING');
    }

    #[Test]
    public function a_valid_token_opens_a_protected_route(): void
    {
        $this->actingAsUser()->getJson(route('auth.sessions.index'))->assertOk();
    }

    #[Test]
    public function an_expired_token_is_rejected(): void
    {
        $this->actingAsUser();
        $this->advanceTime('+16 minutes');

        $this->assertApiError($this->getJson(route('auth.sessions.index')), 401, 'AUTH_TOKEN_EXPIRED');
    }

    #[Test]
    public function a_token_signed_by_another_key_is_rejected(): void
    {
        $this->actingAsUser();
        $now = $this->clock->now()->getTimestamp();
        $forged = new JwtEncoder()->encode([
            'iss' => 'filmhelper-api',
            'aud' => 'filmhelper-mobile',
            'sub' => '1',
            'sid' => $this->tokens?->sessionId,
            'jti' => '01JD3M7Q8Y2W5V8R6X1C9B4N0T',
            'typ' => 'access',
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 900,
        ], SigningKey::eddsa('testing', sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair())));

        $response = $this->withToken($forged)->getJson(route('auth.sessions.index'));

        $this->assertApiError($response, 401, 'AUTH_TOKEN_INVALID');
        self::assertSame(__('api_errors.auth_token_invalid'), $response->json('error.message'));
    }

    #[Test]
    public function a_correctly_signed_token_whose_subject_is_not_a_correct_user_id_is_rejected_and_logged(): void
    {
        $this->actingAsUser();
        Log::spy();
        $now = $this->clock->now()->getTimestamp();
        $forged = new JwtEncoder()->encode([
            'iss' => config('jwt.issuer'),
            'aud' => config('jwt.audience'),
            'sub' => '12abc',
            'sid' => $this->tokens?->sessionId,
            'jti' => '01JD3M7Q8Y2W5V8R6X1C9B4N0T',
            'typ' => 'access',
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 900,
        ], KeyLoader::eddsaFromBase64((string) config('jwt.signing_key.kid'), (string) config('jwt.signing_key.secret')));

        $this->assertApiError($this->withToken($forged)->getJson(route('auth.sessions.index')), 401, 'AUTH_TOKEN_INVALID');

        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Signed access token has a subject that is not a user id.', ['session_id' => $this->tokens?->sessionId]);
    }

    #[Test]
    public function a_garbage_token_is_rejected(): void
    {
        $this->assertApiError($this->withToken('not-a-jwt')->getJson(route('auth.sessions.index')), 401, 'AUTH_TOKEN_INVALID');
    }

    #[Test]
    public function a_token_of_a_blocked_user_is_rejected_at_once(): void
    {
        $user = $this->createUser();
        $this->actingAsUser($user);
        UserModel::query()->whereKey($user->id)->update([UserModel::FIELD_STATUS => UserStatus::BLOCKED->value]);

        $this->assertApiError($this->getJson(route('auth.sessions.index')), 403, 'AUTH_ACCOUNT_BLOCKED');
    }

    #[Test]
    public function a_token_of_a_deleted_user_is_rejected(): void
    {
        $user = $this->createUser();
        $this->actingAsUser($user);
        UserModel::query()->whereKey($user->id)->delete();

        $this->assertApiError($this->getJson(route('auth.sessions.index')), 401, 'AUTH_SESSION_REVOKED');
    }

    #[Test]
    public function an_unexpected_failure_of_a_signed_in_user_is_logged_with_the_user_id(): void
    {
        Route::middleware(['api', 'auth.jwt'])->get('/api/v1/testing/boom', static fn () => throw new RuntimeException('Database is down.'));
        $user = $this->createUser();
        Log::spy();

        $this->assertApiError($this->actingAsUser($user)->getJson('/api/v1/testing/boom'), 500, 'INTERNAL_ERROR');

        Log::shouldHaveReceived('error')
            ->withArgs(static fn (string $message, array $context): bool => $message === 'Database is down.'
                && $context['user_id'] === $user->id)
            ->once();
    }
}
