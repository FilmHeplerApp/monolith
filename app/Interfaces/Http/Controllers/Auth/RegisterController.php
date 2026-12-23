<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Auth;

use App\Application\Auth\UseCases\RegisterUserHandler;
use App\Interfaces\Http\Requests\Auth\RegisterRequest;
use App\Interfaces\Http\Resources\Auth\AuthResultResource;
use Illuminate\Http\JsonResponse;

final readonly class RegisterController
{
    public function __invoke(RegisterRequest $request, RegisterUserHandler $handler): JsonResponse
    {
        return AuthResultResource::make($handler->handle($request->command()))
            ->response()
            ->setStatusCode(201);
    }
}
