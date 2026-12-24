<?php

declare(strict_types=1);

namespace App\Application\Profile\UseCases;

use App\Application\Profile\Events\UserProfileChanged;
use App\Application\Profile\Services\AvatarRemover;
use App\Application\Profile\Services\ProfileUserUpdater;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Domain\Users\Entities\User;

final readonly class DeleteMyAvatarHandler
{
    public function __construct(
        private ProfileUserUpdater        $updater,
        private AvatarRemover             $avatars,
        private TransactionRunnerContract $transactions,
    ) {}

    public function handle(int $userId): void
    {
        $previousKey = $this->updater->update(
            $userId,
            static fn (User $user): User => $user->avatarKey === null ? $user : $user->changeAvatar(null),
        )->before->avatarKey;

        if ($previousKey === null) {
            return;
        }

        $this->transactions->afterCommit(static fn () => UserProfileChanged::dispatch($userId));
        $this->transactions->afterCommit(fn () => $this->avatars->remove($userId, $previousKey));
    }
}
