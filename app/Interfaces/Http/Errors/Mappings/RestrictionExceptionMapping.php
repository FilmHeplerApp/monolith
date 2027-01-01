<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Mappings;

use App\Application\Catalog\Exceptions\TitleNotFoundException;
use App\Application\Restrictions\Exceptions\TitleAccessDeniedException;
use App\Interfaces\Http\Errors\ApiError;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Codes\RestrictionErrorCode;
use Throwable;

final readonly class RestrictionExceptionMapping implements ApiExceptionMapping
{
    public function supports(Throwable $exception): bool
    {
        return $exception instanceof TitleNotFoundException
            || $exception instanceof TitleAccessDeniedException;
    }

    public function map(Throwable $exception): ApiError
    {
        return match (true) {
            $exception instanceof TitleNotFoundException => new ApiError(404, RestrictionErrorCode::TitleNotFound),
            $exception instanceof TitleAccessDeniedException => new ApiError(
                status: 403,
                code: RestrictionErrorCode::TitleAgeRestricted,
                details: $exception->details,
            ),
        };
    }
}
