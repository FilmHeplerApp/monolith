<?php

declare(strict_types=1);

namespace App\Application\Auth\Exceptions;

use RuntimeException;

final class InvalidCredentialsException extends RuntimeException
{
    public function __construct(
        public readonly int  $failedAttempts,
        public readonly bool $suggestPasswordReset,
    ) {
        parent::__construct('Invalid login or password.');
    }
}
