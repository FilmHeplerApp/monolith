<?php

declare(strict_types=1);

namespace App\Application\Profile\Services;

use App\Application\Auth\Enums\ThrottleScope;
use App\Application\Auth\Services\ThrottleGuard;
use App\Application\Profile\Exceptions\InvalidCurrentPasswordException;
use App\Application\Users\Contracts\CredentialHasherContract;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Exceptions\UserNotFoundException;
use App\Domain\Users\Repositories\UserRepository;
use SensitiveParameter;

final readonly class CurrentPasswordGuard
{
    public function __construct(
        private UserRepository           $users,
        private CredentialHasherContract $hasher,
        private ThrottleGuard            $throttle,
    ) {}

    public function verify(
        int     $userId,
        #[SensitiveParameter]
        string  $password,
        ?string $ip,
    ): User {
        $user = $this->users->findById($userId) ?? throw UserNotFoundException::byId($userId);
        $login = $user->email->getValue();

        $this->throttle->assertNotLocked(ThrottleScope::LOGIN, $login);
        $attempt = $this->throttle->registerAttempt(ThrottleScope::LOGIN, $login);

        if (!$this->hasher->verify($password, $user->password->getValue())) {
            $this->throttle->registerFailure(ThrottleScope::LOGIN, $login, $ip, $attempt);

            throw new InvalidCurrentPasswordException;
        }

        $this->throttle->clear(ThrottleScope::LOGIN, $login);

        return $user;
    }

    public function assertStillValid(
        User   $verified,
        User   $current,
        #[SensitiveParameter]
        string $password,
    ): void {
        $hash = $current->password->getValue();

        if ($hash !== $verified->password->getValue() && !$this->hasher->verify($password, $hash)) {
            throw new InvalidCurrentPasswordException;
        }
    }
}
