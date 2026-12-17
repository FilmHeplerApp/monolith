<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors;

use Throwable;

final readonly class ExceptionToApiErrorMapper
{
    public function __construct(private iterable $mappings) {}

    public function map(Throwable $exception): ApiError
    {
        if ($exception instanceof ApiErrorException) {
            return $exception->error;
        }

        foreach ($this->mappings as $mapping) {
            if ($mapping->supports($exception)) {
                return $mapping->map($exception);
            }
        }

        return ApiError::internal();
    }
}
