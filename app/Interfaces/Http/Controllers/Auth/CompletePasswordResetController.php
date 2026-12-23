<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Auth;

use App\Application\Auth\UseCases\CompletePasswordResetHandler;
use App\Interfaces\Http\Requests\Auth\CompletePasswordResetRequest;
use Illuminate\Http\Response;

final readonly class CompletePasswordResetController
{
    public function __invoke(CompletePasswordResetRequest $request, CompletePasswordResetHandler $handler): Response
    {
        $handler->handle(
            (string) $request->validated('reset_token'),
            (string) $request->validated('password'),
        );

        return new Response(status: 204);
    }
}
