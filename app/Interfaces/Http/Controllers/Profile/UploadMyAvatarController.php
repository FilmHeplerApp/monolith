<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Profile;

use App\Application\Profile\UseCases\UploadMyAvatarHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use App\Interfaces\Http\Requests\Profile\UploadMyAvatarRequest;
use App\Interfaces\Http\Resources\Profile\ProfileResource;
use Illuminate\Http\JsonResponse;

final readonly class UploadMyAvatarController
{
    public function __invoke(UploadMyAvatarRequest $request, UploadMyAvatarHandler $handler): JsonResponse
    {
        return ProfileResource::make($handler->handle(CurrentUser::from($request)->userId, $request->contents()))->response();
    }
}
