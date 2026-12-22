<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Auth;

use App\Application\Auth\UseCases\LogoutHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class LogoutController
{
    public function __invoke(Request $request, LogoutHandler $handler): Response
    {
        $handler->handle(CurrentUser::from($request));

        return new Response(status: 204);
    }
}
