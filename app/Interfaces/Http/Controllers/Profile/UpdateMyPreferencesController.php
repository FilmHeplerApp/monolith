<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Profile;

use App\Application\Profile\UseCases\UpdateMyPreferencesHandler;
use App\Interfaces\Http\Requests\Profile\UpdateMyPreferencesRequest;
use App\Interfaces\Http\Resources\Profile\PreferencesResource;
use Illuminate\Http\JsonResponse;

final readonly class UpdateMyPreferencesController
{
    public function __invoke(UpdateMyPreferencesRequest $request, UpdateMyPreferencesHandler $handler): JsonResponse
    {
        return PreferencesResource::make($handler->handle($request->command()))->response();
    }
}
