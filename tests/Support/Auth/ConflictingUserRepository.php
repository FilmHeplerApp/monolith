<?php

declare(strict_types=1);

namespace Tests\Support\Auth;

use App\Domain\Users\Entities\User;
use App\Domain\Users\Exceptions\UserConcurrentModificationException;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\ValueObjects\User\Email;
use App\Domain\Users\ValueObjects\User\Nickname;
use DateTimeImmutable;

final class ConflictingUserRepository implements UserRepository
{
    public function __construct(
        private readonly UserRepository $users,
        private int                     $conflicts,
    ) {}


    public function save(User $user): User
    {
        if ($this->conflicts > 0 && $user->id !== null) {
            $this->conflicts--;

            throw UserConcurrentModificationException::byId($user->id);
        }

        return $this->users->save($user);
    }

    public function touchLastActiveAt(int $id, DateTimeImmutable $lastActiveAt): void
    {
        $this->users->touchLastActiveAt($id, $lastActiveAt);
    }

    public function findById(int $id): ?User
    {
        return $this->users->findById($id);
    }

    public function findByIdForShare(int $id): ?User
    {
        return $this->users->findByIdForShare($id);
    }

    public function findByEmail(Email $email): ?User
    {
        return $this->users->findByEmail($email);
    }

    public function findByNickname(Nickname $nickname): ?User
    {
        return $this->users->findByNickname($nickname);
    }

    public function existsByEmail(Email $email): bool
    {
        return $this->users->existsByEmail($email);
    }

    public function existsByNickname(Nickname $nickname): bool
    {
        return $this->users->existsByNickname($nickname);
    }

    public function delete(User $user): void
    {
        $this->users->delete($user);
    }

    public function forceDelete(User $user): void
    {
        $this->users->forceDelete($user);
    }
}
