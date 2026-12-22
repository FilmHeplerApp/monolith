<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Auth;

use App\Application\Auth\UseCases\LogoutAllHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use App\Interfaces\Http\Requests\Auth\LogoutAllRequest;
use Illuminate\Http\JsonResponse;

final readonly class LogoutAllController
{
    public function __invoke(LogoutAllRequest $request, LogoutAllHandler $handler): JsonResponse
    {
        return new JsonResponse([
            'data' => [
                'revoked_sessions' => $handler->handle(CurrentUser::from($request), $request->includeCurrent()),
            ],
        ]);
    }
}
