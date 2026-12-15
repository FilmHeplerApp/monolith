<?php

declare(strict_types=1);

namespace App\Application\Auth\Contracts;

use App\Application\Auth\DTOs\PasswordResetToken;

interface PasswordResetTokenStoreContract
{
    public function issue(int $userId): PasswordResetToken;

    public function consume(string $token): ?int;
}
