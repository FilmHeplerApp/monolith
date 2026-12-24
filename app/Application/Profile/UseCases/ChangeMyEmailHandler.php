<?php

declare(strict_types=1);

namespace App\Application\Profile\UseCases;

use App\Application\Profile\DTOs\ProfileView;
use App\Application\Profile\Events\UserProfileChanged;
use App\Application\Profile\Services\CurrentPasswordGuard;
use App\Application\Profile\Services\ProfileUserUpdater;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Exceptions\UserAlreadyExistsException;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\ValueObjects\User\Email;
use SensitiveParameter;

final readonly class ChangeMyEmailHandler
{
    public function __construct(
        private CurrentPasswordGuard      $passwordGuard,
        private ProfileUserUpdater        $updater,
        private UserRepository            $users,
        private TransactionRunnerContract $transactions,
        private GetMyProfileHandler       $profile,
    ) {}

    public function handle(
        int     $userId,
        string  $email,
        #[SensitiveParameter]
        string  $currentPassword,
        ?string $ip,
    ): ProfileView {
        $newEmail = Email::createFromString($email);
        $verified = $this->passwordGuard->verify($userId, $currentPassword, $ip);

        $update = $this->updater->update($userId, function (User $user) use ($verified, $newEmail, $currentPassword): User {
            $this->passwordGuard->assertStillValid($verified, $user, $currentPassword);

            return $this->changeEmail($user, $newEmail);
        });

        if ($update->isChanged()) {
            $this->transactions->afterCommit(static fn () => UserProfileChanged::dispatch($userId));
        }

        return $this->profile->refresh($userId);
    }


    private function changeEmail(User $user, Email $email): User
    {
        if ($email->getValue() === $user->email->getValue()) {
            return $user;
        }

        if ($this->users->existsByEmail($email)) {
            throw UserAlreadyExistsException::emailTaken();
        }

        return $user->changeEmail($email);
    }
}
