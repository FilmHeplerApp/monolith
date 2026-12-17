<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Mappings;

use App\Interfaces\Http\Errors\ApiError;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Codes\CommonErrorCode;
use Illuminate\Auth\AuthenticationException;
use Throwable;

final readonly class AuthenticationExceptionMapping implements ApiExceptionMapping
{
    public function supports(Throwable $exception): bool
    {
        return $exception instanceof AuthenticationException;
    }

    public function map(Throwable $exception): ApiError
    {
        return new ApiError(
            status: 401,
            code: CommonErrorCode::Unauthenticated,
        );
    }
}
