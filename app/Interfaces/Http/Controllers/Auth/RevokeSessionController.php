<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Auth;

use App\Application\Auth\UseCases\RevokeSessionHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class RevokeSessionController
{
    public function __invoke(
        Request              $request,
        string               $session,
        RevokeSessionHandler $handler,
    ): Response {
        $handler->handle(CurrentUser::from($request), $session);

        return new Response(status: 204);
    }
}
