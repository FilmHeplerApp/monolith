<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Profile;

use App\Application\Profile\UseCases\ChangeMyPasswordHandler;
use App\Interfaces\Http\Auth\CurrentUser;
use App\Interfaces\Http\Requests\Profile\ChangeMyPasswordRequest;
use Illuminate\Http\Response;

final readonly class ChangeMyPasswordController
{
    public function __invoke(ChangeMyPasswordRequest $request, ChangeMyPasswordHandler $handler): Response
    {
        $handler->handle(
            CurrentUser::from($request),
            (string) $request->validated('current_password'),
            (string) $request->validated('password'),
            $request->ip(),
        );

        return new Response(status: 204);
    }
}
