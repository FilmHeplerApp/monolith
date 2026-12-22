<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Auth;

use App\Application\Auth\UseCases\RefreshTokensHandler;
use App\Interfaces\Http\Requests\Auth\RefreshTokenRequest;
use App\Interfaces\Http\Resources\Auth\TokenPairResource;
use Illuminate\Http\JsonResponse;

final readonly class RefreshTokensController
{
    public function __invoke(RefreshTokenRequest $request, RefreshTokensHandler $handler): JsonResponse
    {
        return new JsonResponse([
            'data' => [
                'tokens' => TokenPairResource::make($handler->handle($request->refreshToken()))->toArray($request),
            ],
        ]);
    }
}
