<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Profile;

use App\Application\Profile\UseCases\GetMyPreferencesHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use App\Interfaces\Http\Resources\Profile\PreferencesResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class GetMyPreferencesController
{
    public function __invoke(Request $request, GetMyPreferencesHandler $handler): JsonResponse
    {
        return PreferencesResource::make($handler->handle(CurrentUser::from($request)->userId))->response();
    }
}
