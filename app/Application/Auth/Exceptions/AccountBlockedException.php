<?php

declare(strict_types=1);

namespace App\Application\Auth\Exceptions;

use RuntimeException;

final class AccountBlockedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('User account is blocked.');
    }
}
