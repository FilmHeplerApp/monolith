<?php

declare(strict_types=1);

namespace App\Application\Auth\Exceptions;

use RuntimeException;

final class InvalidResetTokenException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Password reset token is invalid or expired.');
    }
}
