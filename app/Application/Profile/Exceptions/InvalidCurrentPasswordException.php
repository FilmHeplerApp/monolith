<?php

declare(strict_types=1);

namespace App\Application\Profile\Exceptions;

use RuntimeException;

final class InvalidCurrentPasswordException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Current password is invalid.');
    }
}
