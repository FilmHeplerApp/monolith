<?php

declare(strict_types=1);

namespace App\Application\Profile\UseCases;

use App\Application\Profile\DTOs\ProfileView;
use App\Application\Profile\Events\UserProfileChanged;
use App\Application\Profile\Services\ProfileUserUpdater;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Exceptions\UserAlreadyExistsException;
use App\Domain\Users\Policies\NicknamePolicy;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\ValueObjects\User\Nickname;

final readonly class UpdateMyProfileHandler
{
    public function __construct(
        private ProfileUserUpdater        $updater,
        private UserRepository            $users,
        private NicknamePolicy            $nicknamePolicy,
        private TransactionRunnerContract $transactions,
        private GetMyProfileHandler       $profile,
    ) {}

    public function handle(int $userId, string $nickname): ProfileView
    {
        $newNickname = Nickname::createFromString($nickname);
        $update = $this->updater->update($userId, fn (User $user): User => $this->changeNickname($user, $newNickname));

        if ($update->isChanged()) {
            $this->transactions->afterCommit(static fn () => UserProfileChanged::dispatch($userId));
        }

        return $this->profile->refresh($userId);
    }


    private function changeNickname(User $user, Nickname $nickname): User
    {
        if ($nickname->getValue() === $user->nickname->getValue()) {
            return $user;
        }

        $changed = $user->changeNickname($nickname, $this->nicknamePolicy);

        if ($this->users->existsByNickname($nickname)) {
            throw UserAlreadyExistsException::nicknameTaken();
        }

        return $changed;
    }
}
