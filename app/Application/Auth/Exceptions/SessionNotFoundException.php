<?php

declare(strict_types=1);

namespace App\Application\Auth\Exceptions;

use RuntimeException;

final class SessionNotFoundException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Session was not found.');
    }
}
