<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors;

interface ApiErrorCode
{
    public function code(): string;

    public function messageKey(): string;
}
