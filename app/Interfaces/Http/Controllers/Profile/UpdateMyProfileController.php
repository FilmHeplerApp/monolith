<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Profile;

use App\Application\Profile\UseCases\UpdateMyProfileHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use App\Interfaces\Http\Requests\Profile\UpdateMyProfileRequest;
use App\Interfaces\Http\Resources\Profile\ProfileResource;
use Illuminate\Http\JsonResponse;

final readonly class UpdateMyProfileController
{
    public function __invoke(UpdateMyProfileRequest $request, UpdateMyProfileHandler $handler): JsonResponse
    {
        return ProfileResource::make($handler->handle(
            CurrentUser::from($request)->userId,
            $request->nickname(),
        ))->response();
    }
}
