<?php

declare(strict_types=1);

namespace App\Application\Auth\Exceptions;

use RuntimeException;

final class InvalidSecretPhraseException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Invalid login or secret phrase.');
    }
}
