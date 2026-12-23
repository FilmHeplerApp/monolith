<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\DTOs\AuthResult;
use App\Application\Auth\DTOs\AuthSettings;
use App\Application\Auth\DTOs\DeviceInfo;
use App\Application\Auth\DTOs\ThrottleState;
use App\Application\Auth\Enums\ThrottleScope;
use App\Application\Auth\Events\UserLoggedIn;
use App\Application\Auth\Exceptions\AccountBlockedException;
use App\Application\Auth\Exceptions\InvalidCredentialsException;
use App\Application\Auth\Services\ThrottleGuard;
use App\Application\Auth\Services\UserByLoginFinder;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Application\Users\Contracts\CredentialHasherContract;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Enums\User\UserStatus;
use App\Domain\Users\Exceptions\UserConcurrentModificationException;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\ValueObjects\User\PasswordHash;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;

final readonly class LoginHandler
{
    public const string DUMMY_PASSWORD_HASH = '$2y$12$Sw/Zw90kVaRwiObaUJfyr..yfo8tymvnluw8S7R1NomIXkQdTtAiu';


    public function __construct(
        private UserByLoginFinder         $finder,
        private UserRepository            $users,
        private CredentialHasherContract  $hasher,
        private ThrottleGuard             $throttle,
        private IssueSessionTokens        $sessionTokens,
        private TransactionRunnerContract $transactions,
        private AuthSettings              $settings,
    ) {}


    public function handle(
        string     $login,
        #[SensitiveParameter]
        string     $password,
        DeviceInfo $device,
    ): AuthResult {
        $login = trim($login);
        $this->throttle->assertNotLocked(ThrottleScope::LOGIN, $login);
        $attempt = $this->throttle->registerAttempt(ThrottleScope::LOGIN, $login);

        $user = $this->finder->find($login);

        if (!$this->passwordMatches($user, $password)) {
            throw $this->invalidCredentials($login, $device, $attempt);
        }

        assert($user instanceof User && $user->id !== null);

        if ($user->status === UserStatus::BLOCKED) {
            throw $this->accountBlocked($login);
        }

        $user = $this->rehashIfNeeded($user, $password);
        $userId = $user->id;

        [$user, $session] = $this->transactions->run(function () use ($user, $userId, $password, $login, $device, $attempt): array {
            $current = $this->users->findByIdForShare($userId);

            if ($current === null || !$this->passwordStillMatches($user, $current, $password)) {
                throw $this->invalidCredentials($login, $device, $attempt);
            }

            if ($current->status === UserStatus::BLOCKED) {
                throw $this->accountBlocked($login);
            }

            $session = $this->sessionTokens->issue($current, $device, detectNewDevice: true);
            $sessionId = $session->tokens->sessionId;
            $this->transactions->afterCommit(static fn () => UserLoggedIn::dispatch($userId, $sessionId));

            return [$current, $session];
        });

        $this->throttle->clear(ThrottleScope::LOGIN, $login);

        Log::info('User logged in.', [
            'user_id' => $userId,
            'session_id' => $session->tokens->sessionId,
            'platform' => $device->platform,
            'new_device' => $session->isNewDevice,
        ]);

        return new AuthResult($user, $session->tokens);
    }


    private function passwordMatches(
        ?User  $user,
        #[SensitiveParameter]
        string $password,
    ): bool {
        if ($user === null) {
            $this->hasher->verify($password, self::DUMMY_PASSWORD_HASH);

            return false;
        }

        return $this->hasher->verify($password, $user->password->getValue());
    }

    private function passwordStillMatches(
        User   $verified,
        User   $current,
        #[SensitiveParameter]
        string $password,
    ): bool {
        $hash = $current->password->getValue();

        return $hash === $verified->password->getValue() || $this->hasher->verify($password, $hash);
    }

    private function invalidCredentials(
        string        $login,
        DeviceInfo    $device,
        ThrottleState $attempt,
    ): InvalidCredentialsException {
        $this->throttle->registerFailure(ThrottleScope::LOGIN, $login, $device->ipAddress, $attempt);

        return new InvalidCredentialsException(
            failedAttempts: $attempt->attempts,
            suggestPasswordReset: $attempt->attempts >= $this->settings->suggestResetAfterAttempts,
        );
    }

    private function accountBlocked(string $login): AccountBlockedException
    {
        $this->throttle->clear(ThrottleScope::LOGIN, $login);

        return new AccountBlockedException;
    }

    private function rehashIfNeeded(
        User   $user,
        #[SensitiveParameter]
        string $password,
    ): User {
        if (!$this->hasher->needsRehash($user->password->getValue())) {
            return $user;
        }

        try {
            return $this->users->save($user->changePassword(PasswordHash::createFromHash($this->hasher->hash($password))));
        } catch (UserConcurrentModificationException) {
            Log::warning('Password rehash skipped after a concurrent user update.', ['user_id' => $user->id]);

            return $user;
        }
    }
}
