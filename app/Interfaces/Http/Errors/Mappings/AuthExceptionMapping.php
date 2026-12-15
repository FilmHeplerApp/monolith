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
use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\Exceptions\UserAlreadyExistsException;
use App\Domain\Users\Exceptions\UserConcurrentModificationException;
use App\Interfaces\Http\Errors\ApiError;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Support\ApiDate;
use Throwable;

final readonly class AuthExceptionMapping implements ApiExceptionMapping
{
    private const array TOKEN_REASONS = [
        AuthTokenException::TOKEN_MISSING => [401, 'AUTH_TOKEN_MISSING'],
        AuthTokenException::EXPIRED => [401, 'AUTH_TOKEN_EXPIRED'],
        AuthTokenException::SESSION_REVOKED => [401, 'AUTH_SESSION_REVOKED'],
        AuthTokenException::SESSION_EXPIRED => [401, 'AUTH_SESSION_REVOKED'],
        AuthTokenException::INVALID_REFRESH_TOKEN => [401, 'AUTH_REFRESH_TOKEN_INVALID'],
        AuthTokenException::REFRESH_TOKEN_EXPIRED => [401, 'AUTH_REFRESH_TOKEN_INVALID'],
        AuthTokenException::REFRESH_TOKEN_ALREADY_ROTATED => [409, 'AUTH_REFRESH_TOKEN_ALREADY_ROTATED'],
        AuthTokenException::REFRESH_TOKEN_REUSED => [401, 'AUTH_REFRESH_TOKEN_REUSED'],
    ];
    private const array INVALID_TOKEN = [401, 'AUTH_TOKEN_INVALID'];


    public function supports(Throwable $exception): bool
    {
        return $exception instanceof AuthTokenException
            || $exception instanceof InvalidCredentialsException
            || $exception instanceof AttemptsLockedException
            || $exception instanceof AccountBlockedException
            || $exception instanceof UserAlreadyExistsException
            || $exception instanceof InvalidSecretPhraseException
            || $exception instanceof InvalidResetTokenException
            || $exception instanceof SessionNotFoundException
            || $exception instanceof UserConcurrentModificationException
            || $exception instanceof InvalidUserValueException;
    }

    public function map(Throwable $exception): ApiError
    {
        return match (true) {
            $exception instanceof AuthTokenException => self::token($exception),
            $exception instanceof InvalidCredentialsException => self::error(401, 'AUTH_INVALID_CREDENTIALS', [
                'failed_attempts' => $exception->failedAttempts,
                'suggest_password_reset' => $exception->suggestPasswordReset,
            ]),
            $exception instanceof AttemptsLockedException => self::locked($exception),
            $exception instanceof AccountBlockedException => self::error(403, 'AUTH_ACCOUNT_BLOCKED'),
            $exception instanceof UserAlreadyExistsException => self::error(
                409,
                $exception->field === UserAlreadyExistsException::FIELD_EMAIL ? 'AUTH_EMAIL_TAKEN' : 'AUTH_NICKNAME_TAKEN',
            ),
            $exception instanceof InvalidSecretPhraseException => self::error(401, 'AUTH_INVALID_SECRET_PHRASE'),
            $exception instanceof InvalidResetTokenException => self::error(401, 'AUTH_INVALID_RESET_TOKEN'),
            $exception instanceof SessionNotFoundException => new ApiError(404, 'NOT_FOUND', 'api_errors.not_found'),
            $exception instanceof UserConcurrentModificationException => new ApiError(409, 'CONFLICT', 'api_errors.conflict'),
            $exception instanceof InvalidUserValueException => new ApiError(
                status: 422,
                code: 'VALIDATION_FAILED',
                messageKey: 'api_errors.validation_failed',
                details: ['fields' => $exception->field === null ? [] : [$exception->field => [$exception->getMessage()]]],
            ),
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
            code: $exception->scope === ThrottleScope::LOGIN ? 'AUTH_LOGIN_LOCKED' : 'AUTH_PASSWORD_RESET_LOCKED',
            details: [
                'locked_until' => ApiDate::format($exception->lockedUntil),
                'retry_after_seconds' => $exception->retryAfterSeconds,
            ],
            headers: ['Retry-After' => (string) $exception->retryAfterSeconds],
        );
    }

    private static function error(
        int    $status,
        string $code,
        array  $details = [],
        array  $headers = [],
    ): ApiError {
        return new ApiError(
            status: $status,
            code: $code,
            messageKey: 'api_errors.'.strtolower($code),
            details: $details,
            headers: $headers,
        );
    }
}
