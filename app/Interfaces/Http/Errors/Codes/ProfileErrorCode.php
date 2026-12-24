<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Codes;

use App\Interfaces\Http\Errors\ApiErrorCode;

enum ProfileErrorCode: string implements ApiErrorCode
{
    case NicknameTaken = 'PROFILE_NICKNAME_TAKEN';
    case EmailTaken = 'PROFILE_EMAIL_TAKEN';
    case InvalidPassword = 'PROFILE_INVALID_PASSWORD';
    case AvatarInvalidDimensions = 'PROFILE_AVATAR_INVALID_DIMENSIONS';
    case AvatarUnprocessable = 'PROFILE_AVATAR_UNPROCESSABLE';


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
