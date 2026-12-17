<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors;

use App\Interfaces\Http\Middleware\AssignRequestId;
use App\Interfaces\Http\Support\AuthenticatedUserId;
use Illuminate\Http\Request;
use Throwable;

final class ApiErrorReporting
{
    public static function isClientError(Throwable $exception): bool
    {
        $request = self::apiRequest();

        if ($request === null || !app()->bound(ExceptionToApiErrorMapper::class)) {
            return false;
        }

        return app(ExceptionToApiErrorMapper::class)->map($exception)->status < 500;
    }

    public static function context(): array
    {
        $request = self::apiRequest();

        if ($request === null) {
            return [];
        }

        return [
            AssignRequestId::ATTRIBUTE => AssignRequestId::idOf($request),
            'user_id' => AuthenticatedUserId::of($request),
        ];
    }


    private static function apiRequest(): ?Request
    {
        if (!app()->bound('request')) {
            return null;
        }

        $request = app('request');

        return $request instanceof Request && $request->is('api/*') ? $request : null;
    }
}
