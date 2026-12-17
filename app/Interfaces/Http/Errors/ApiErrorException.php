<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors;

use RuntimeException;

final class ApiErrorException extends RuntimeException
{
    public function __construct(public readonly ApiError $error)
    {
        parent::__construct($error->code->code());
    }
}
