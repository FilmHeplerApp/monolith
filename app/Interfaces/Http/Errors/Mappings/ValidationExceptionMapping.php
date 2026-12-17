<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Mappings;

use App\Interfaces\Http\Errors\ApiError;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Codes\CommonErrorCode;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class ValidationExceptionMapping implements ApiExceptionMapping
{
    public function supports(Throwable $exception): bool
    {
        return $exception instanceof ValidationException;
    }

    public function map(Throwable $exception): ApiError
    {
        assert($exception instanceof ValidationException);

        return new ApiError(
            status: 422,
            code: CommonErrorCode::ValidationFailed,
            details: ['fields' => $exception->errors()],
        );
    }
}
