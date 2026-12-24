<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Profile;

use App\Application\Profile\UseCases\ChangeMyEmailHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use App\Interfaces\Http\Requests\Profile\ChangeMyEmailRequest;
use App\Interfaces\Http\Resources\Profile\ProfileResource;
use Illuminate\Http\JsonResponse;

final readonly class ChangeMyEmailController
{
    public function __invoke(ChangeMyEmailRequest $request, ChangeMyEmailHandler $handler): JsonResponse
    {
        return ProfileResource::make($handler->handle(
            CurrentUser::from($request)->userId,
            (string) $request->validated('email'),
            (string) $request->validated('current_password'),
            $request->ip(),
        ))->response();
    }
}
