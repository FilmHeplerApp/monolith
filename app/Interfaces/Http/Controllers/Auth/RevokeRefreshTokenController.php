<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Auth;

use App\Application\Auth\UseCases\RevokeRefreshTokenHandler;
use App\Interfaces\Http\Requests\Auth\RefreshTokenRequest;
use Illuminate\Http\Response;

final readonly class RevokeRefreshTokenController
{
    public function __invoke(RefreshTokenRequest $request, RevokeRefreshTokenHandler $handler): Response
    {
        $handler->handle($request->refreshToken());

        return new Response(status: 204);
    }
}
