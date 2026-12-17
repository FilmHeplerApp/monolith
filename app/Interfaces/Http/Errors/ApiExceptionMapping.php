<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors;

use Throwable;

interface ApiExceptionMapping
{
    public const string TAG = 'api.exception_mappings';


    public function supports(Throwable $exception): bool;

    public function map(Throwable $exception): ApiError;
}
