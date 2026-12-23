<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Application\Auth\Contracts\PasswordResetTokenStoreContract;
use App\Application\Auth\Events\UserLoggedIn;
use App\Application\Auth\Events\UserLoggedInFromNewDevice;
use App\Application\Auth\UseCases\CompletePasswordResetHandler;
use App\Application\Users\Contracts\CredentialHasherContract;
use App\Domain\Users\Enums\User\UserStatus;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use Closure;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Auth\SpyCredentialHasher;

final class LoginTest extends AuthApiTestCase
{
    private const string OTHER_DEVICE_ID = '6a8d1e2f-3b4c-4d5e-8f60-718293a4b5c6';


    #[Test]
    public function it_logs_in_by_email_in_any_case(): void
    {
        $this->createUser();

        $this->postJson(route('auth.login'), $this->payload('ANTON@Example.com'))
            ->assertOk()
            ->assertJsonPath('data.user.nickname', 'anton')
            ->assertJsonMissingPath('data.secret_phrase')
            ->assertJsonStructure(['data' => ['tokens' => ['access_token', 'refresh_token', 'access_token_expires_at', 'refresh_token_expires_at']]]);
    }

    #[Test]
    public function it_logs_in_by_nickname_case_sensitively(): void
    {
        $this->createUser(nickname: 'Anton');

        $this->postJson(route('auth.login'), $this->payload('Anton'))->assertOk();
        $this->assertApiError($this->postJson(route('auth.login'), $this->payload('anton')), 401, 'AUTH_INVALID_CREDENTIALS');
    }

    #[Test]
    public function it_rejects_a_wrong_password_and_suggests_a_reset_after_three_failures(): void
    {
        $this->createUser();

        $this->assertApiError($this->postJson(route('auth.login'), $this->payload('anton', 'wrong-password')), 401, 'AUTH_INVALID_CREDENTIALS')
            ->assertJsonPath('error.details.failed_attempts', 1)
            ->assertJsonPath('error.details.suggest_password_reset', false);
        $this->postJson(route('auth.login'), $this->payload('anton', 'wrong-password'));

        $this->postJson(route('auth.login'), $this->payload('anton', 'wrong-password'))
            ->assertJsonPath('error.details.failed_attempts', 3)
            ->assertJsonPath('error.details.suggest_password_reset', true);
    }

    #[Test]
    public function it_locks_the_login_after_five_failures_even_for_the_right_password(): void
    {
        $this->createUser();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('auth.login'), $this->payload('anton', 'wrong-password'))->assertUnauthorized();
        }

        $this->assertApiError($this->postJson(route('auth.login'), $this->payload('anton')), 423, 'AUTH_LOGIN_LOCKED')
            ->assertJsonPath('error.details.locked_until', '2026-11-19T13:00:00Z')
            ->assertJsonPath('error.details.retry_after_seconds', 3600)
            ->assertHeader('Retry-After', '3600');

        $this->advanceTime('+61 minutes');

        $this->postJson(route('auth.login'), $this->payload('anton'))->assertOk();
    }

    #[Test]
    public function a_control_character_in_the_login_does_not_bypass_the_lock(): void
    {
        $this->createUser();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('auth.login'), $this->payload('anton', 'wrong-password'))->assertUnauthorized();
        }

        $this->assertApiError($this->postJson(route('auth.login'), $this->payload("anton\0zz")), 401, 'AUTH_INVALID_CREDENTIALS')
            ->assertJsonPath('error.details.failed_attempts', 1);
        $this->assertApiError($this->postJson(route('auth.login'), $this->payload("anton\u{0007}")), 401, 'AUTH_INVALID_CREDENTIALS');
        $this->assertApiError($this->postJson(route('auth.login'), $this->payload('anton')), 423, 'AUTH_LOGIN_LOCKED');
    }

    #[Test]
    public function it_rejects_a_blocked_user(): void
    {
        $this->createUser(status: UserStatus::BLOCKED);

        $this->assertApiError($this->postJson(route('auth.login'), $this->payload('anton')), 403, 'AUTH_ACCOUNT_BLOCKED');
    }

    #[Test]
    public function it_reports_a_login_from_a_new_device_only(): void
    {
        Event::fake([UserLoggedIn::class, UserLoggedInFromNewDevice::class]);
        $this->createUser();

        $this->postJson(route('auth.login'), $this->payload('anton'))->assertOk();
        $this->postJson(route('auth.login'), $this->payload('anton'))->assertOk();
        $this->postJson(route('auth.login'), $this->payload('anton', deviceId: self::OTHER_DEVICE_ID))->assertOk();

        Event::assertDispatchedTimes(UserLoggedIn::class, 3);
        Event::assertDispatchedTimes(UserLoggedInFromNewDevice::class, 2);
        Event::assertDispatched(
            UserLoggedInFromNewDevice::class,
            static fn (UserLoggedInFromNewDevice $event): bool => $event->platform === 'ios' && $event->deviceName === 'iPhone 15',
        );
    }


    #[Test]
    public function a_device_stays_known_after_its_ended_sessions_are_pruned(): void
    {
        Event::fake([UserLoggedInFromNewDevice::class]);
        $this->createUser();
        $accessToken = (string) $this->postJson(route('auth.login'), $this->payload('anton'))->assertOk()->json('data.tokens.access_token');
        $this->withToken($accessToken)->postJson(route('auth.logout'))->assertNoContent();
        $this->advanceTime('+31 days');
        $this->artisan('auth:prune-sessions')->assertSuccessful();

        $this->postJson(route('auth.login'), $this->payload('anton'))->assertOk();

        Event::assertDispatchedTimes(UserLoggedInFromNewDevice::class, 1);
    }


    #[Test]
    public function a_password_reset_during_the_password_check_rejects_the_login(): void
    {
        Event::fake([UserLoggedIn::class, UserLoggedInFromNewDevice::class]);
        $user = $this->createUser();
        $this->duringPasswordCheck(function () use ($user): void {
            $token = $this->app->make(PasswordResetTokenStoreContract::class)->issue((int) $user->id)->token;
            $this->app->make(CompletePasswordResetHandler::class)->handle($token, 'New-password1');
        });

        $this->assertApiError($this->postJson(route('auth.login'), $this->payload('anton')), 401, 'AUTH_INVALID_CREDENTIALS');

        self::assertSame(0, AuthSession::query()->whereNull(AuthSession::FIELD_REVOKED_AT)->count());
        Event::assertNotDispatched(UserLoggedIn::class);
        Event::assertNotDispatched(UserLoggedInFromNewDevice::class);
        $this->postJson(route('auth.login'), $this->payload('anton', 'New-password1'))->assertOk();
    }

    #[Test]
    public function a_block_during_the_password_check_rejects_the_login(): void
    {
        Event::fake([UserLoggedIn::class, UserLoggedInFromNewDevice::class]);
        $user = $this->createUser();
        $this->duringPasswordCheck(static function () use ($user): void {
            UserModel::query()->whereKey($user->id)->update([UserModel::FIELD_STATUS => UserStatus::BLOCKED->value]);
        });

        $this->assertApiError($this->postJson(route('auth.login'), $this->payload('anton')), 403, 'AUTH_ACCOUNT_BLOCKED');

        self::assertSame(0, AuthSession::query()->count());
        Event::assertNotDispatched(UserLoggedIn::class);
        Event::assertNotDispatched(UserLoggedInFromNewDevice::class);
    }


    private function duringPasswordCheck(Closure $change): void
    {
        $hasher = new SpyCredentialHasher;
        $hasher->beforeVerify = $change;
        $this->app->instance(CredentialHasherContract::class, $hasher);
    }

    private function payload(
        string $login,
        string $password = self::PASSWORD,
        string $deviceId = self::DEVICE_ID,
    ): array {
        return ['login' => $login, 'password' => $password, 'device' => $this->devicePayload($deviceId)];
    }
}
