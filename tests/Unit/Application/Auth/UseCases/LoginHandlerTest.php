<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Auth\UseCases;

use App\Application\Auth\DTOs\AuthSettings;
use App\Application\Auth\DTOs\DeviceInfo;
use App\Application\Auth\Enums\ThrottleScope;
use App\Application\Auth\Events\UserLoggedIn;
use App\Application\Auth\Events\UserLoggedInFromNewDevice;
use App\Application\Auth\Exceptions\AccountBlockedException;
use App\Application\Auth\Exceptions\AttemptsLockedException;
use App\Application\Auth\Exceptions\InvalidCredentialsException;
use App\Application\Auth\Services\ThrottleGuard;
use App\Application\Auth\Services\UserByLoginFinder;
use App\Application\Auth\UseCases\IssueSessionTokens;
use App\Application\Auth\UseCases\LoginHandler;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Enums\User\UserRole;
use App\Domain\Users\Enums\User\UserStatus;
use App\Domain\Users\Policies\BirthdayPolicy;
use App\Domain\Users\ValueObjects\User\Birthday;
use App\Domain\Users\ValueObjects\User\Email;
use App\Domain\Users\ValueObjects\User\Nickname;
use App\Domain\Users\ValueObjects\User\PasswordHash;
use App\Domain\Users\ValueObjects\User\SecretPhraseHash;
use DateTimeImmutable;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Auth\FakeTokenIssuer;
use Tests\Support\Auth\InMemoryLoginThrottle;
use Tests\Support\Auth\InMemoryUserRepository;
use Tests\Support\Auth\SpyCredentialHasher;
use Tests\Support\FrozenClock;
use Tests\Support\ImmediateTransactionRunner;
use Tests\TestCase;
use Throwable;

final class LoginHandlerTest extends TestCase
{
    private const string PASSWORD = 'Secret-password1';


    private FrozenClock $clock;
    private InMemoryUserRepository $users;
    private SpyCredentialHasher $hasher;
    private InMemoryLoginThrottle $throttle;
    private FakeTokenIssuer $tokens;
    private LoginHandler $handler;


    #[Test]
    public function an_unknown_login_spends_time_on_a_dummy_hash_and_counts_a_failure(): void
    {
        $exception = $this->failLogin('nobody', self::PASSWORD);

        self::assertInstanceOf(InvalidCredentialsException::class, $exception);
        self::assertSame(1, $exception->failedAttempts);
        self::assertFalse($exception->suggestPasswordReset);
        self::assertSame([LoginHandler::DUMMY_PASSWORD_HASH], $this->hasher->verifiedAgainst);
        self::assertSame(PASSWORD_BCRYPT, password_get_info(LoginHandler::DUMMY_PASSWORD_HASH)['algo']);
        self::assertSame(1, $this->throttle->attemptsOf(ThrottleScope::LOGIN, 'nobody'));
    }

    #[Test]
    public function the_third_failure_suggests_a_password_reset(): void
    {
        $this->createUser();

        $this->failLogin('anton', 'wrong-password');
        $this->failLogin('anton', 'wrong-password');
        $exception = $this->failLogin('anton', 'wrong-password');

        self::assertInstanceOf(InvalidCredentialsException::class, $exception);
        self::assertSame(3, $exception->failedAttempts);
        self::assertTrue($exception->suggestPasswordReset);
    }

    #[Test]
    public function a_locked_login_is_rejected_before_the_password_is_checked(): void
    {
        $this->createUser();

        foreach (range(1, 5) as $attempt) {
            $this->failLogin('anton', 'wrong-password');
        }
        $this->hasher->verifiedAgainst = [];
        $exception = $this->failLogin('anton', self::PASSWORD);

        self::assertInstanceOf(AttemptsLockedException::class, $exception);
        self::assertSame(3600, $exception->retryAfterSeconds);
        self::assertSame([], $this->hasher->verifiedAgainst);
        self::assertSame([], $this->tokens->sessions);

        $this->clock->advance('+61 minutes');
        $this->handler->handle('anton', self::PASSWORD, $this->device());

        self::assertCount(1, $this->tokens->sessions);
    }

    #[Test]
    public function a_password_reset_during_the_password_check_rejects_the_login(): void
    {
        Event::fake([UserLoggedIn::class, UserLoggedInFromNewDevice::class]);
        $user = $this->createUser();
        $this->hasher->beforeVerify = function () use ($user): void {
            $this->users->save($user->changePassword(PasswordHash::createFromHash($this->hasher->hash('New-password1'))));
        };

        $exception = $this->failLogin('anton', self::PASSWORD);

        self::assertInstanceOf(InvalidCredentialsException::class, $exception);
        self::assertSame(1, $exception->failedAttempts);
        self::assertSame(1, $this->throttle->attemptsOf(ThrottleScope::LOGIN, 'anton'));
        self::assertSame([], $this->tokens->sessions);
        Event::assertNotDispatched(UserLoggedIn::class);
        Event::assertNotDispatched(UserLoggedInFromNewDevice::class);
    }

    #[Test]
    public function a_block_during_the_password_check_rejects_the_login(): void
    {
        Event::fake([UserLoggedIn::class, UserLoggedInFromNewDevice::class]);
        $user = $this->createUser();
        $this->hasher->beforeVerify = function () use ($user): void {
            $this->users->save($this->changed($user, status: UserStatus::BLOCKED));
        };

        self::assertInstanceOf(AccountBlockedException::class, $this->failLogin('anton', self::PASSWORD));
        self::assertSame([], $this->tokens->sessions);
        Event::assertNotDispatched(UserLoggedIn::class);
        Event::assertNotDispatched(UserLoggedInFromNewDevice::class);
    }

    #[Test]
    public function a_parallel_rehash_of_the_same_password_does_not_reject_the_login(): void
    {
        $user = $this->createUser();
        $this->hasher->beforeVerify = function () use ($user): void {
            $this->users->save($user->changePassword(PasswordHash::createFromHash($this->hasher->hash(self::PASSWORD))));
        };

        $this->handler->handle('anton', self::PASSWORD, $this->device());

        self::assertCount(1, $this->tokens->sessions);
        self::assertCount(2, $this->hasher->verifiedAgainst);
    }

    #[Test]
    public function an_unchanged_user_is_not_checked_twice_and_the_session_gets_the_current_role(): void
    {
        $user = $this->createUser();
        $this->hasher->beforeVerify = function () use ($user): void {
            $this->users->save($this->changed($user, role: UserRole::MODERATOR));
        };

        $result = $this->handler->handle('anton', self::PASSWORD, $this->device());

        self::assertSame(UserRole::MODERATOR, $result->user->role);
        self::assertCount(1, $this->hasher->verifiedAgainst);
    }

    #[Test]
    public function a_parallel_attempt_beyond_the_limit_is_rejected_before_the_password_check(): void
    {
        $this->createUser();
        foreach (range(1, 4) as $attempt) {
            $this->failLogin('anton', 'wrong-password');
        }
        $this->hasher->verifiedAgainst = [];
        $parallel = null;
        $this->hasher->beforeVerify = function () use (&$parallel): void {
            $parallel = $this->failLogin('anton', self::PASSWORD);
        };

        $exception = $this->failLogin('anton', 'wrong-password');

        self::assertInstanceOf(InvalidCredentialsException::class, $exception);
        self::assertSame(5, $exception->failedAttempts);
        self::assertInstanceOf(AttemptsLockedException::class, $parallel);
        self::assertCount(1, $this->hasher->verifiedAgainst);
        self::assertSame([], $this->tokens->sessions);
    }

    #[Test]
    public function a_blocked_user_with_the_right_password_is_told_so_without_a_failure(): void
    {
        $this->createUser(UserStatus::BLOCKED);

        self::assertInstanceOf(AccountBlockedException::class, $this->failLogin('anton', self::PASSWORD));
        self::assertInstanceOf(InvalidCredentialsException::class, $this->failLogin('anton', 'wrong-password'));
        self::assertSame(1, $this->throttle->attemptsOf(ThrottleScope::LOGIN, 'anton'));
        self::assertSame([], $this->tokens->sessions);
    }

    #[Test]
    public function a_success_clears_failures_and_announces_the_login_after_commit(): void
    {
        Event::fake([UserLoggedIn::class]);
        $user = $this->createUser();
        $this->failLogin('anton', 'wrong-password');

        $result = $this->handler->handle(' anton ', self::PASSWORD, $this->device());

        self::assertSame($user->id, $result->user->id);
        self::assertSame(0, $this->throttle->attemptsOf(ThrottleScope::LOGIN, 'anton'));
        self::assertSame('access-'.$result->tokens->sessionId, $result->tokens->accessToken);
        Event::assertDispatched(
            UserLoggedIn::class,
            static fn (UserLoggedIn $event): bool => $event->userId === $user->id && $event->sessionId === $result->tokens->sessionId,
        );
    }


    protected function setUp(): void
    {
        parent::setUp();

        $this->clock = FrozenClock::at('2026-11-19T12:00:00Z');
        $this->users = new InMemoryUserRepository;
        $this->hasher = new SpyCredentialHasher;
        $this->throttle = new InMemoryLoginThrottle($this->clock);
        $this->tokens = new FakeTokenIssuer($this->clock);
        $transactions = new ImmediateTransactionRunner;
        $settings = new AuthSettings;
        $this->handler = new LoginHandler(
            finder: new UserByLoginFinder($this->users),
            users: $this->users,
            hasher: $this->hasher,
            throttle: new ThrottleGuard($this->throttle, $this->clock),
            sessionTokens: new IssueSessionTokens($this->tokens, $this->tokens, $transactions, $this->clock, $settings),
            transactions: $transactions,
            settings: $settings,
        );
    }


    private function createUser(UserStatus $status = UserStatus::VALID): User
    {
        $user = $this->users->save(User::register(
            nickname: Nickname::createFromString('anton'),
            email: Email::createFromString('anton@example.com'),
            password: PasswordHash::createFromHash($this->hasher->hash(self::PASSWORD)),
            secretPhraseHash: SecretPhraseHash::createFromHash($this->hasher->hash('phrase')),
            birthday: Birthday::createFromDateTime(new DateTimeImmutable('1994-03-12')),
            birthdayPolicy: new BirthdayPolicy,
        ));

        if ($status === UserStatus::VALID) {
            return $user;
        }

        return $this->users->save($this->changed($user, status: $status));
    }

    private function changed(
        User       $user,
        ?UserStatus $status = null,
        ?UserRole  $role = null,
    ): User {
        return User::reconstitute(
            id: $user->id,
            version: $user->version,
            nickname: $user->nickname,
            email: $user->email,
            password: $user->password,
            avatarKey: $user->avatarKey,
            embedding: $user->embedding,
            status: $status ?? $user->status,
            isActive: $user->isActive,
            role: $role ?? $user->role,
            lastActiveAt: $user->lastActiveAt,
            birthday: $user->birthday,
            secretPhraseHash: $user->secretPhraseHash,
        );
    }

    private function failLogin(string $login, string $password): Throwable
    {
        try {
            $this->handler->handle($login, $password, $this->device());
        } catch (Throwable $exception) {
            return $exception;
        }

        self::fail('The login must fail.');
    }

    private function device(): DeviceInfo
    {
        return new DeviceInfo(deviceId: '0b5f6c3e-7d0a-4a56-9a3f-0c1f5b7e9a11', platform: 'ios', ipAddress: '203.0.113.5');
    }
}
