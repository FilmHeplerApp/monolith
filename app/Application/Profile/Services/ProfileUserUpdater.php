<?php

declare(strict_types=1);

namespace App\Application\Profile\Services;

use App\Application\Profile\DTOs\UserUpdate;
use App\Application\Profile\Exceptions\ProfileValueTakenException;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Domain\Users\Exceptions\UserAlreadyExistsException;
use App\Domain\Users\Exceptions\UserConcurrentModificationException;
use App\Domain\Users\Exceptions\UserNotFoundException;
use App\Domain\Users\Repositories\UserRepository;
use Closure;

final readonly class ProfileUserUpdater
{
    public function __construct(
        private UserRepository            $users,
        private TransactionRunnerContract $transactions,
    ) {}

    public function update(int $userId, Closure $change): UserUpdate
    {
        try {
            try {
                return $this->attempt($userId, $change);
            } catch (UserConcurrentModificationException) {
                return $this->attempt($userId, $change);
            }
        } catch (UserAlreadyExistsException $exception) {
            throw ProfileValueTakenException::fromUserException($exception);
        }
    }


    private function attempt(int $userId, Closure $change): UserUpdate
    {
        return $this->transactions->run(function () use ($userId, $change): UserUpdate {
            $before = $this->users->findById($userId) ?? throw UserNotFoundException::byId($userId);
            $after = $change($before);

            return new UserUpdate($before, $after === $before ? $before : $this->users->save($after));
        });
    }
}
