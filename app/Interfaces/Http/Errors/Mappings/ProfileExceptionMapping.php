<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Mappings;

use App\Application\Media\Exceptions\ImageStorageException;
use App\Application\Profile\Exceptions\InvalidAvatarDimensionsException;
use App\Application\Profile\Exceptions\InvalidCurrentPasswordException;
use App\Application\Profile\Exceptions\ProfileValueTakenException;
use App\Application\Profile\Exceptions\UnprocessableAvatarException;
use App\Interfaces\Http\Errors\ApiError;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Codes\CommonErrorCode;
use App\Interfaces\Http\Errors\Codes\ProfileErrorCode;
use Throwable;

final readonly class ProfileExceptionMapping implements ApiExceptionMapping
{
    private const int PIXELS_IN_MEGAPIXEL = 1_000_000;


    public function supports(Throwable $exception): bool
    {
        return $exception instanceof ProfileValueTakenException
            || $exception instanceof InvalidCurrentPasswordException
            || $exception instanceof InvalidAvatarDimensionsException
            || $exception instanceof UnprocessableAvatarException
            || $exception instanceof ImageStorageException;
    }

    public function map(Throwable $exception): ApiError
    {
        return match (true) {
            $exception instanceof ProfileValueTakenException => new ApiError(
                status: 409,
                code: $exception->isEmail() ? ProfileErrorCode::EmailTaken : ProfileErrorCode::NicknameTaken,
            ),
            $exception instanceof InvalidCurrentPasswordException => new ApiError(403, ProfileErrorCode::InvalidPassword),
            $exception instanceof InvalidAvatarDimensionsException => new ApiError(
                status: 422,
                code: ProfileErrorCode::AvatarInvalidDimensions,
                details: [
                    'width' => $exception->width,
                    'height' => $exception->height,
                    'min_side' => $exception->limits->minSide,
                    'max_side' => $exception->limits->maxSide,
                    'max_megapixels' => intdiv($exception->limits->maxPixels, self::PIXELS_IN_MEGAPIXEL),
                ],
            ),
            $exception instanceof UnprocessableAvatarException => new ApiError(422, ProfileErrorCode::AvatarUnprocessable),
            $exception instanceof ImageStorageException => new ApiError(503, CommonErrorCode::ServiceUnavailable),
        };
    }
}
