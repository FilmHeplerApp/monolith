<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Profile;

use App\Application\Profile\UseCases\DeleteMyAvatarHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class DeleteMyAvatarController
{
    public function __invoke(Request $request, DeleteMyAvatarHandler $handler): Response
    {
        $handler->handle(CurrentUser::from($request)->userId);

        return new Response(status: 204);
    }
}
