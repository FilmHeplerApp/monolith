<?php

declare(strict_types=1);

namespace App\Application\Users\Contracts;

use App\Domain\Users\ValueObjects\User\PasswordHash;

interface PasswordHasherContract
{
    public function hash(string $plain): PasswordHash;

    public function verify(string $plain, PasswordHash $hash): bool;

    public function needsRehash(PasswordHash $hash): bool;
}
