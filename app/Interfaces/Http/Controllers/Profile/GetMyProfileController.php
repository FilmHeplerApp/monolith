<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Profile;

use App\Application\Profile\UseCases\GetMyProfileHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use App\Interfaces\Http\Resources\Profile\ProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class GetMyProfileController
{
    public function __invoke(Request $request, GetMyProfileHandler $handler): JsonResponse
    {
        return ProfileResource::make($handler->handle(CurrentUser::from($request)->userId))->response();
    }
}
