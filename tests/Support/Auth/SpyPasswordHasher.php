<?php

declare(strict_types=1);

namespace Tests\Support\Auth;

use App\Application\Users\Contracts\PasswordHasherContract;
use App\Domain\Users\ValueObjects\User\PasswordHash;

final class SpyPasswordHasher implements PasswordHasherContract
{
    public array $verifiedAgainst = [];


    public function hash(string $plain): PasswordHash
    {
        return PasswordHash::createFromHash(password_hash($plain, PASSWORD_BCRYPT, ['cost' => 4]));
    }

    public function verify(string $plain, PasswordHash $hash): bool
    {
        $this->verifiedAgainst[] = $hash->getValue();

        return password_verify($plain, $hash->getValue());
    }

    public function needsRehash(PasswordHash $hash): bool
    {
        return false;
    }
}
