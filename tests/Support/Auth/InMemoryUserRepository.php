<?php

declare(strict_types=1);

namespace Tests\Support\Auth;

use App\Domain\Users\Entities\User;
use App\Domain\Users\Exceptions\UserNotFoundException;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\ValueObjects\User\Email;
use App\Domain\Users\ValueObjects\User\Nickname;
use DateTimeImmutable;
use LogicException;

final class InMemoryUserRepository implements UserRepository
{
    public array $users = [];
    public int $saves = 0;


    public function save(User $user): User
    {
        $this->saves++;
        $id = $user->id ?? count($this->users) + 1;
        $stored = User::reconstitute(
            id: $id,
            version: ($user->version ?? 0) + 1,
            nickname: $user->nickname,
            email: $user->email,
            password: $user->password,
            avatarKey: $user->avatarKey,
            embedding: $user->embedding,
            status: $user->status,
            isActive: $user->isActive,
            role: $user->role,
            lastActiveAt: $user->lastActiveAt,
            birthday: $user->birthday,
            secretPhraseHash: $user->secretPhraseHash,
        );
        $this->users[$id] = $stored;

        return $stored;
    }

    public function touchLastActiveAt(int $id, DateTimeImmutable $lastActiveAt): void
    {
        if (!isset($this->users[$id])) {
            throw UserNotFoundException::byId($id);
        }
    }

    public function findById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function findByIdForShare(int $id): ?User
    {
        return $this->findById($id);
    }

    public function findByEmail(Email $email): ?User
    {
        return array_find($this->users, static fn (User $user): bool => $user->email->getValue() === $email->getValue());
    }

    public function findByNickname(Nickname $nickname): ?User
    {
        return array_find($this->users, static fn (User $user): bool => $user->nickname->getValue() === $nickname->getValue());
    }

    public function existsByEmail(Email $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    public function existsByNickname(Nickname $nickname): bool
    {
        return $this->findByNickname($nickname) !== null;
    }

    public function delete(User $user): void
    {
        throw new LogicException('Not supported by the in-memory repository.');
    }

    public function forceDelete(User $user): void
    {
        throw new LogicException('Not supported by the in-memory repository.');
    }
}
