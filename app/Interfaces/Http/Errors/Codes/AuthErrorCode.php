<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Codes;

use App\Interfaces\Http\Errors\ApiErrorCode;

enum AuthErrorCode: string implements ApiErrorCode
{
    case TokenMissing = 'AUTH_TOKEN_MISSING';
    case TokenInvalid = 'AUTH_TOKEN_INVALID';
    case TokenExpired = 'AUTH_TOKEN_EXPIRED';
    case SessionRevoked = 'AUTH_SESSION_REVOKED';
    case RefreshTokenInvalid = 'AUTH_REFRESH_TOKEN_INVALID';
    case RefreshTokenAlreadyRotated = 'AUTH_REFRESH_TOKEN_ALREADY_ROTATED';
    case RefreshTokenReused = 'AUTH_REFRESH_TOKEN_REUSED';
    case InvalidCredentials = 'AUTH_INVALID_CREDENTIALS';
    case LoginLocked = 'AUTH_LOGIN_LOCKED';
    case AccountBlocked = 'AUTH_ACCOUNT_BLOCKED';
    case EmailTaken = 'AUTH_EMAIL_TAKEN';
    case NicknameTaken = 'AUTH_NICKNAME_TAKEN';
    case InvalidSecretPhrase = 'AUTH_INVALID_SECRET_PHRASE';
    case PasswordResetLocked = 'AUTH_PASSWORD_RESET_LOCKED';
    case InvalidResetToken = 'AUTH_INVALID_RESET_TOKEN';


    private const string MESSAGE_KEY_PREFIX = 'api_errors.';


    public function code(): string
    {
        return $this->value;
    }

    public function messageKey(): string
    {
        return self::MESSAGE_KEY_PREFIX.strtolower($this->value);
    }
}
