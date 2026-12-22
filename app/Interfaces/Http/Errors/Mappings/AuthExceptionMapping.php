<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Mappings;

use App\Application\Auth\Enums\ThrottleScope;
use App\Application\Auth\Exceptions\AccountBlockedException;
use App\Application\Auth\Exceptions\AttemptsLockedException;
use App\Application\Auth\Exceptions\AuthTokenException;
use App\Application\Auth\Exceptions\InvalidCredentialsException;
use App\Application\Auth\Exceptions\InvalidResetTokenException;
use App\Application\Auth\Exceptions\InvalidSecretPhraseException;
use App\Application\Auth\Exceptions\SessionNotFoundException;
use App\Domain\Users\Exceptions\UserAlreadyExistsException;
use App\Interfaces\Http\Errors\ApiError;
use App\Interfaces\Http\Errors\ApiErrorCode;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Codes\AuthErrorCode;
use App\Interfaces\Http\Errors\Codes\CommonErrorCode;
use App\Interfaces\Http\Support\ApiDate;
use Throwable;

final readonly class AuthExceptionMapping implements ApiExceptionMapping
{
    private const array TOKEN_REASONS = [
        AuthTokenException::TOKEN_MISSING => [401, AuthErrorCode::TokenMissing],
        AuthTokenException::EXPIRED => [401, AuthErrorCode::TokenExpired],
        AuthTokenException::SESSION_REVOKED => [401, AuthErrorCode::SessionRevoked],
        AuthTokenException::SESSION_EXPIRED => [401, AuthErrorCode::SessionRevoked],
        AuthTokenException::INVALID_REFRESH_TOKEN => [401, AuthErrorCode::RefreshTokenInvalid],
        AuthTokenException::REFRESH_TOKEN_EXPIRED => [401, AuthErrorCode::RefreshTokenInvalid],
        AuthTokenException::REFRESH_TOKEN_ALREADY_ROTATED => [409, AuthErrorCode::RefreshTokenAlreadyRotated],
        AuthTokenException::REFRESH_TOKEN_REUSED => [401, AuthErrorCode::RefreshTokenReused],
    ];
    private const array INVALID_TOKEN = [401, AuthErrorCode::TokenInvalid];


    public function supports(Throwable $exception): bool
    {
        return $exception instanceof AuthTokenException
            || $exception instanceof InvalidCredentialsException
            || $exception instanceof AttemptsLockedException
            || $exception instanceof AccountBlockedException
            || $exception instanceof UserAlreadyExistsException
            || $exception instanceof InvalidSecretPhraseException
            || $exception instanceof InvalidResetTokenException
            || $exception instanceof SessionNotFoundException;
    }

    public function map(Throwable $exception): ApiError
    {
        return match (true) {
            $exception instanceof AuthTokenException => self::token($exception),
            $exception instanceof InvalidCredentialsException => self::error(401, AuthErrorCode::InvalidCredentials, [
                'failed_attempts' => $exception->failedAttempts,
                'suggest_password_reset' => $exception->suggestPasswordReset,
            ]),
            $exception instanceof AttemptsLockedException => self::locked($exception),
            $exception instanceof AccountBlockedException => self::error(403, AuthErrorCode::AccountBlocked),
            $exception instanceof UserAlreadyExistsException => self::error(
                409,
                $exception->field === UserAlreadyExistsException::FIELD_EMAIL ? AuthErrorCode::EmailTaken : AuthErrorCode::NicknameTaken,
            ),
            $exception instanceof InvalidSecretPhraseException => self::error(401, AuthErrorCode::InvalidSecretPhrase),
            $exception instanceof InvalidResetTokenException => self::error(401, AuthErrorCode::InvalidResetToken),
            $exception instanceof SessionNotFoundException => self::error(404, CommonErrorCode::NotFound),
        };
    }


    private static function token(AuthTokenException $exception): ApiError
    {
        [$status, $code] = self::TOKEN_REASONS[$exception->reason()] ?? self::INVALID_TOKEN;

        return self::error($status, $code);
    }

    private static function locked(AttemptsLockedException $exception): ApiError
    {
        return self::error(
            status: 423,
            code: $exception->scope === ThrottleScope::LOGIN ? AuthErrorCode::LoginLocked : AuthErrorCode::PasswordResetLocked,
            details: [
                'locked_until' => ApiDate::format($exception->lockedUntil),
                'retry_after_seconds' => $exception->retryAfterSeconds,
            ],
            headers: ['Retry-After' => (string) $exception->retryAfterSeconds],
        );
    }

    private static function error(
        int          $status,
        ApiErrorCode $code,
        array        $details = [],
        array        $headers = [],
    ): ApiError {
        return new ApiError(
            status: $status,
            code: $code,
            details: $details,
            headers: $headers,
        );
    }
}
