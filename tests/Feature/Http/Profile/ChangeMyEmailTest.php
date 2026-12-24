<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Profile;

use App\Application\Auth\Contracts\PasswordResetTokenStoreContract;
use App\Application\Auth\UseCases\CompletePasswordResetHandler;
use App\Application\Profile\Events\UserProfileChanged;
use App\Application\Users\Contracts\CredentialHasherContract;
use App\Domain\Users\Repositories\UserRepository;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Auth\SpyCredentialHasher;

final class ChangeMyEmailTest extends ProfileApiTestCase
{
    #[Test]
    public function it_changes_the_email_and_the_new_one_works_for_login(): void
    {
        $this->signIn();

        $this->putJson(route('profile.email.update'), $this->payload('New@Example.com'))
            ->assertOk()
            ->assertJsonPath('data.email', 'new@example.com');

        $this->postJson(route('auth.login'), $this->login('new@example.com'))->assertOk();
        $this->postJson(route('auth.login'), $this->login('anton@example.com'))->assertUnauthorized();
    }

    #[Test]
    public function the_same_email_in_another_case_changes_nothing(): void
    {
        $user = $this->signIn();

        $this->putJson(route('profile.email.update'), $this->payload('ANTON@example.com'))->assertOk();

        self::assertSame($user->version, $this->app->make(UserRepository::class)->findById((int) $user->id)?->version);
    }

    #[Test]
    public function only_a_real_change_dispatches_the_event(): void
    {
        Event::fake([UserProfileChanged::class]);
        $user = $this->signIn();

        $this->putJson(route('profile.email.update'), $this->payload('ANTON@example.com'))->assertOk();
        Event::assertNotDispatched(UserProfileChanged::class);

        $this->putJson(route('profile.email.update'), $this->payload('new@example.com'))->assertOk();
        Event::assertDispatchedTimes(UserProfileChanged::class, 1);
        Event::assertDispatched(UserProfileChanged::class, static fn (UserProfileChanged $event): bool => $event->userId === $user->id);
    }

    #[Test]
    public function it_rejects_a_taken_email(): void
    {
        $this->createUser('miranda', 'miranda@example.com');
        $this->signIn();

        $this->assertApiError($this->putJson(route('profile.email.update'), $this->payload('miranda@example.com')), 409, 'PROFILE_EMAIL_TAKEN');
    }

    #[Test]
    public function five_wrong_passwords_lock_further_attempts(): void
    {
        $this->signIn();

        for ($i = 0; $i < 5; $i++) {
            $this->assertApiError(
                $this->putJson(route('profile.email.update'), $this->payload('new@example.com', 'wrong')),
                403,
                'PROFILE_INVALID_PASSWORD',
            );
        }

        $this->assertApiError($this->putJson(route('profile.email.update'), $this->payload('new@example.com')), 423, 'AUTH_LOGIN_LOCKED')
            ->assertHeader('Retry-After', '3600');
    }

    #[Test]
    public function a_correct_password_resets_the_attempt_counter(): void
    {
        $this->signIn();

        for ($round = 0; $round < 2; $round++) {
            for ($i = 0; $i < 4; $i++) {
                $this->assertApiError(
                    $this->putJson(route('profile.email.update'), $this->payload('anton@example.com', 'wrong')),
                    403,
                    'PROFILE_INVALID_PASSWORD',
                );
            }

            $this->putJson(route('profile.email.update'), $this->payload('anton@example.com'))->assertOk();
        }
    }

    #[Test]
    public function it_requires_the_current_password_and_a_valid_email(): void
    {
        $this->signIn();

        $this->assertApiError($this->putJson(route('profile.email.update'), ['email' => 'not-an-email']), 422, 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['details' => ['fields' => ['email', 'current_password']]]]);
    }

    #[Test]
    public function a_password_reset_during_the_check_rejects_the_change(): void
    {
        $user = $this->signIn();
        $hasher = new SpyCredentialHasher;
        $hasher->beforeVerify = function () use ($user): void {
            $token = $this->app->make(PasswordResetTokenStoreContract::class)->issue((int) $user->id)->token;
            $this->app->make(CompletePasswordResetHandler::class)->handle($token, 'New-password1');
        };
        $this->app->instance(CredentialHasherContract::class, $hasher);

        $this->assertApiError($this->putJson(route('profile.email.update'), $this->payload('new@example.com')), 403, 'PROFILE_INVALID_PASSWORD');

        self::assertSame('anton@example.com', $this->app->make(UserRepository::class)->findById((int) $user->id)?->email->getValue());
    }

    #[Test]
    public function a_user_deleted_during_the_request_is_not_found(): void
    {
        $user = $this->signIn();
        $hasher = new SpyCredentialHasher;
        $hasher->beforeVerify = fn () => $this->app->make(UserRepository::class)->delete($user);
        $this->app->instance(CredentialHasherContract::class, $hasher);

        $this->assertApiError($this->putJson(route('profile.email.update'), $this->payload('new@example.com')), 404, 'NOT_FOUND');
    }


    private function payload(string $email, string $password = self::PASSWORD): array
    {
        return ['email' => $email, 'current_password' => $password];
    }

    private function login(string $login): array
    {
        return ['login' => $login, 'password' => self::PASSWORD, 'device' => $this->devicePayload()];
    }
}
