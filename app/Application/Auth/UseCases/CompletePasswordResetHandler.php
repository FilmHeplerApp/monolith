<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\PasswordResetTokenStoreContract;
use App\Application\Auth\Enums\RevokeReason;
use App\Application\Auth\Enums\ThrottleScope;
use App\Application\Auth\Events\UserPasswordChanged;
use App\Application\Auth\Exceptions\InvalidResetTokenException;
use App\Application\Auth\Services\ThrottleGuard;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Application\Users\Contracts\CredentialHasherContract;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Exceptions\UserConcurrentModificationException;
use App\Domain\Users\Policies\PasswordPolicy;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\ValueObjects\User\PasswordHash;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;

final readonly class CompletePasswordResetHandler
{
    public function __construct(
        private PasswordResetTokenStoreContract $resetTokens,
        private UserRepository                  $users,
        private CredentialHasherContract        $hasher,
        private PasswordPolicy                  $passwordPolicy,
        private RevokeUserSessionsHandler       $revokeSessions,
        private ThrottleGuard                   $throttle,
        private TransactionRunnerContract       $transactions,
    ) {}


    public function handle(
        #[SensitiveParameter]
        string $resetToken,
        #[SensitiveParameter]
        string $password,
    ): void {
        $this->passwordPolicy->assertAllowed($password);

        $userId = $this->resetTokens->consume($resetToken) ?? throw new InvalidResetTokenException;
        $passwordHash = PasswordHash::createFromHash($this->hasher->hash($password));

        $user = $this->transactions->run(function () use ($userId, $passwordHash): User {
            $user = $this->changePassword($userId, $passwordHash);
            $this->revokeSessions->handle($userId, RevokeReason::PASSWORD_CHANGED);
            $this->transactions->afterCommit(static fn () => UserPasswordChanged::dispatch($userId));

            return $user;
        });

        $logins = [$user->email->getValue(), $user->nickname->getValue()];
        $this->throttle->clear(ThrottleScope::LOGIN, ...$logins);
        $this->throttle->clear(ThrottleScope::PASSWORD_RESET, ...$logins);

        Log::info('Password reset completed.', ['user_id' => $userId]);
    }


    private function changePassword(int $userId, PasswordHash $password): User
    {
        try {
            return $this->users->save($this->loadUser($userId)->changePassword($password));
        } catch (UserConcurrentModificationException) {
            return $this->users->save($this->loadUser($userId)->changePassword($password));
        }
    }

    private function loadUser(int $userId): User
    {
        return $this->users->findById($userId) ?? throw new InvalidResetTokenException;
    }
}
