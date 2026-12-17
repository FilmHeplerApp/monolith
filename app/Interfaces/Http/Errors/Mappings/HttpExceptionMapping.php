<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Mappings;

use App\Interfaces\Http\Errors\ApiError;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Codes\CommonErrorCode;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final readonly class HttpExceptionMapping implements ApiExceptionMapping
{
    private const array CODES = [
        400 => CommonErrorCode::BadRequest,
        401 => CommonErrorCode::Unauthenticated,
        403 => CommonErrorCode::Forbidden,
        404 => CommonErrorCode::NotFound,
        405 => CommonErrorCode::MethodNotAllowed,
        409 => CommonErrorCode::Conflict,
        413 => CommonErrorCode::PayloadTooLarge,
        429 => CommonErrorCode::TooManyRequests,
        503 => CommonErrorCode::ServiceUnavailable,
    ];


    public function supports(Throwable $exception): bool
    {
        return $exception instanceof HttpExceptionInterface;
    }

    public function map(Throwable $exception): ApiError
    {
        assert($exception instanceof HttpExceptionInterface);

        $status = $exception->getStatusCode();
        $code = self::CODES[$status] ?? null;

        if ($code === null) {
            return $status >= 500 ? ApiError::internal() : new ApiError($status, CommonErrorCode::BadRequest);
        }

        $headers = $exception->getHeaders();
        $details = $code === CommonErrorCode::TooManyRequests && isset($headers['Retry-After'])
            ? ['retry_after_seconds' => (int) $headers['Retry-After']]
            : [];

        return new ApiError(
            status: $status,
            code: $code,
            details: $details,
            headers: $headers,
        );
    }
}
