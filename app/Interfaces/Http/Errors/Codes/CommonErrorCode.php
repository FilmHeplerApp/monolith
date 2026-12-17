<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors\Codes;

use App\Interfaces\Http\Errors\ApiErrorCode;

enum CommonErrorCode: string implements ApiErrorCode
{
    case BadRequest = 'BAD_REQUEST';
    case Unauthenticated = 'UNAUTHENTICATED';
    case Forbidden = 'FORBIDDEN';
    case NotFound = 'NOT_FOUND';
    case MethodNotAllowed = 'METHOD_NOT_ALLOWED';
    case Conflict = 'CONFLICT';
    case PayloadTooLarge = 'PAYLOAD_TOO_LARGE';
    case ValidationFailed = 'VALIDATION_FAILED';
    case TooManyRequests = 'TOO_MANY_REQUESTS';
    case InternalError = 'INTERNAL_ERROR';
    case ServiceUnavailable = 'SERVICE_UNAVAILABLE';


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
