<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Codes;

use App\Interfaces\Http\Errors\ApiErrorCode;

enum RestrictionErrorCode: string implements ApiErrorCode
{
    case TitleNotFound = 'TITLE_NOT_FOUND';
    case TitleAgeRestricted = 'TITLE_AGE_RESTRICTED';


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
