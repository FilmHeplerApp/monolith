<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors;

use App\Interfaces\Http\Errors\Codes\CommonErrorCode;

final readonly class ApiError
{
    public static function internal(): self
    {
        return new self(
            status: 500,
            code: CommonErrorCode::InternalError,
        );
    }

    public function __construct(
        public int          $status,
        public ApiErrorCode $code,
        public array        $details = [],
        public array        $headers = [],
    ) {}
}
