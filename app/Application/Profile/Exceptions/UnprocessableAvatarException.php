<?php

declare(strict_types=1);

namespace App\Application\Profile\Exceptions;

use RuntimeException;
use Throwable;

final class UnprocessableAvatarException extends RuntimeException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('Avatar image could not be processed.', previous: $previous);
    }
}
