<?php

declare(strict_types=1);

namespace Tests\Support\Http;

use App\Interfaces\Http\Errors\ApiErrorCode;

enum TestErrorCode: string implements ApiErrorCode
{
    case First = 'FIRST';
    case Second = 'SECOND';
    case Third = 'THIRD';
    case FromGenerator = 'FROM_GENERATOR';
    case Domain = 'DOMAIN';


    public function code(): string
    {
        return $this->value;
    }

    public function messageKey(): string
    {
        return 'api_errors.bad_request';
    }
}
