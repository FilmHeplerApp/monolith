<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Application\Auth\Events\UserLoggedIn;
use App\Application\Auth\Events\UserLoggedInFromNewDevice;
use App\Domain\Users\Enums\User\UserStatus;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\ApiTestCase;

final class LoginTest extends ApiTestCase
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


    private function payload(
        string $login,
        string $password = self::PASSWORD,
        string $deviceId = self::DEVICE_ID,
    ): array {
        return ['login' => $login, 'password' => $password, 'device' => $this->devicePayload($deviceId)];
    }
}
