<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Mappings;

use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\Exceptions\UserConcurrentModificationException;
use App\Domain\Users\Exceptions\UserNotFoundException;
use App\Interfaces\Http\Errors\ApiError;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Codes\CommonErrorCode;
use Throwable;

final readonly class UserExceptionMapping implements ApiExceptionMapping
{
    public function supports(Throwable $exception): bool
    {
        return $exception instanceof InvalidUserValueException
            || $exception instanceof UserConcurrentModificationException
            || $exception instanceof UserNotFoundException;
    }

    public function map(Throwable $exception): ApiError
    {
        return match (true) {
            $exception instanceof InvalidUserValueException => new ApiError(
                status: 422,
                code: CommonErrorCode::ValidationFailed,
                details: ['fields' => $exception->field === null ? [] : [$exception->field => [$exception->getMessage()]]],
            ),
            $exception instanceof UserConcurrentModificationException => new ApiError(
                status: 409,
                code: CommonErrorCode::Conflict,
            ),
            $exception instanceof UserNotFoundException => new ApiError(
                status: 404,
                code: CommonErrorCode::NotFound,
            ),
        };
    }
}
