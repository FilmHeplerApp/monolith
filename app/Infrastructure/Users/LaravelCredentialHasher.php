<?php

declare(strict_types=1);

namespace App\Infrastructure\Users;

use App\Application\Users\Contracts\CredentialHasherContract;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

final readonly class LaravelCredentialHasher implements CredentialHasherContract
{
    public function hash(
        #[SensitiveParameter]
        string $plain,
    ): string {
        return Hash::make($plain);
    }

    public function verify(
        #[SensitiveParameter]
        string $plain,
        string $hash,
    ): bool {
        return Hash::check($plain, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return Hash::needsRehash($hash);
    }
}
