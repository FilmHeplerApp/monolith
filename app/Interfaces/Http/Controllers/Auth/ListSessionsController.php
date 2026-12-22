<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Auth;

use App\Application\Auth\UseCases\ListSessionsHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use App\Interfaces\Http\Resources\Auth\SessionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class ListSessionsController
{
    public function __invoke(Request $request, ListSessionsHandler $handler): JsonResponse
    {
        return SessionResource::collection($handler->handle(CurrentUser::from($request)))->response();
    }
}
