<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Profile;

use App\Application\Auth\Events\UserPasswordChanged;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;

final class ChangeMyPasswordTest extends ProfileApiTestCase
{
    private const string NEW_PASSWORD = 'New-password1';


    #[Test]
    public function it_changes_the_password_and_keeps_only_the_current_session(): void
    {
        Event::fake([UserPasswordChanged::class]);
        $user = $this->createUser();
        $other = $this->issueTokens($user, self::SECOND_DEVICE_ID);
        $current = $this->issueTokens($user);

        $this->withToken($current->accessToken)
            ->putJson(route('profile.password.update'), $this->payload())
            ->assertNoContent();

        $this->withToken($current->accessToken)->getJson(route('profile.show'))->assertOk();
        $this->assertApiError($this->withToken($other->accessToken)->getJson(route('profile.show')), 401, 'AUTH_SESSION_REVOKED');
        self::assertSame('password_changed', AuthSession::query()->whereKey($other->sessionId)->value(AuthSession::FIELD_REVOKE_REASON));
        Event::assertDispatchedTimes(UserPasswordChanged::class, 1);
        $this->postJson(route('auth.login'), $this->login(self::NEW_PASSWORD))->assertOk();
        $this->postJson(route('auth.login'), $this->login(self::PASSWORD))->assertUnauthorized();
    }

    #[Test]
    public function it_rejects_a_wrong_current_password(): void
    {
        $this->signIn();

        $this->assertApiError(
            $this->putJson(route('profile.password.update'), $this->payload(current: 'wrong')),
            403,
            'PROFILE_INVALID_PASSWORD',
        );
    }

    #[Test]
    public function it_rejects_an_unchanged_too_short_or_unconfirmed_password(): void
    {
        $this->signIn();
        $bodies = [
            $this->payload(password: self::PASSWORD),
            $this->payload(password: 'short'),
            [...$this->payload(), 'password_confirmation' => 'different'],
        ];

        foreach ($bodies as $body) {
            $this->assertApiError($this->putJson(route('profile.password.update'), $body), 422, 'VALIDATION_FAILED')
                ->assertJsonStructure(['error' => ['details' => ['fields' => ['password']]]]);
        }
    }


    private function payload(string $password = self::NEW_PASSWORD, string $current = self::PASSWORD): array
    {
        return ['current_password' => $current, 'password' => $password, 'password_confirmation' => $password];
    }

    private function login(string $password): array
    {
        return ['login' => 'anton', 'password' => $password, 'device' => $this->devicePayload()];
    }
}
