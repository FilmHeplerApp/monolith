<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Auth;

use App\Application\Auth\UseCases\LoginHandler;
use App\Interfaces\Http\Requests\Auth\LoginRequest;
use App\Interfaces\Http\Resources\Auth\AuthResultResource;
use Illuminate\Http\JsonResponse;

final readonly class LoginController
{
    public function __invoke(LoginRequest $request, LoginHandler $handler): JsonResponse
    {
        return AuthResultResource::make($handler->handle(
            (string) $request->validated('login'),
            (string) $request->validated('password'),
            $request->device(),
        ))->response();
    }
}
