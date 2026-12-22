<?php

declare(strict_types=1);

namespace Tests\Support\Auth;

use App\Application\Users\Contracts\CredentialHasherContract;

final class SpyCredentialHasher implements CredentialHasherContract
{
    public array $verifiedAgainst = [];


    public function hash(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 4]);
    }

    public function verify(string $plain, string $hash): bool
    {
        $this->verifiedAgainst[] = $hash;

        return password_verify($plain, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return false;
    }
}
