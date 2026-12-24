<?php

declare(strict_types=1);

namespace App\Application\Profile\UseCases;

use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\Enums\RevokeReason;
use App\Application\Auth\Events\UserPasswordChanged;
use App\Application\Auth\UseCases\RevokeUserSessionsHandler;
use App\Application\Profile\Services\CurrentPasswordGuard;
use App\Application\Profile\Services\ProfileUserUpdater;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Application\Users\Contracts\CredentialHasherContract;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\Policies\PasswordPolicy;
use App\Domain\Users\ValueObjects\User\PasswordHash;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;

final readonly class ChangeMyPasswordHandler
{
    public function __construct(
        private CurrentPasswordGuard      $passwordGuard,
        private PasswordPolicy            $passwordPolicy,
        private CredentialHasherContract  $hasher,
        private ProfileUserUpdater        $updater,
        private RevokeUserSessionsHandler $revokeSessions,
        private TransactionRunnerContract $transactions,
    ) {}

    public function handle(
        AuthenticatedUser $user,
        #[SensitiveParameter]
        string            $currentPassword,
        #[SensitiveParameter]
        string            $password,
        ?string           $ip,
    ): void {
        $userId = $user->userId;
        $verified = $this->passwordGuard->verify($userId, $currentPassword, $ip);
        $this->passwordPolicy->assertAllowed($password);

        if ($password === $currentPassword) {
            throw InvalidUserValueException::passwordUnchanged();
        }

        $passwordHash = PasswordHash::createFromHash($this->hasher->hash($password));

        $this->transactions->run(function () use ($user, $userId, $verified, $currentPassword, $passwordHash): void {
            $this->updater->update($userId, function (User $current) use ($verified, $currentPassword, $passwordHash): User {
                $this->passwordGuard->assertStillValid($verified, $current, $currentPassword);

                return $current->changePassword($passwordHash);
            });
            $this->revokeSessions->handle($userId, RevokeReason::PASSWORD_CHANGED, $user->sessionId);
            $this->transactions->afterCommit(static fn () => UserPasswordChanged::dispatch($userId));
        });

        Log::info('Password changed.', ['user_id' => $userId]);
    }
}
