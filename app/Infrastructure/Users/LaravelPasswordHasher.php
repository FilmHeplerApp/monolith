<?php

declare(strict_types=1);

namespace App\Infrastructure\Users;

use App\Application\Users\Contracts\PasswordHasherContract;
use App\Domain\Users\ValueObjects\User\PasswordHash;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

final readonly class LaravelPasswordHasher implements PasswordHasherContract
{
    public function hash(#[SensitiveParameter] string $plain): PasswordHash
    {
        return PasswordHash::createFromHash(Hash::make($plain));
    }

    public function verify(#[SensitiveParameter] string $plain, PasswordHash $hash): bool
    {
        return Hash::check($plain, $hash->getValue());
    }

    public function needsRehash(PasswordHash $hash): bool
    {
        return Hash::needsRehash($hash->getValue());
    }
}
