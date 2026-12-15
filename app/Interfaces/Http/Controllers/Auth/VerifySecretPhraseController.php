<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Auth;

use App\Application\Auth\UseCases\VerifySecretPhraseHandler;
use App\Interfaces\Http\Requests\Auth\VerifySecretPhraseRequest;
use App\Interfaces\Http\Support\ApiDate;
use Illuminate\Http\JsonResponse;

final readonly class VerifySecretPhraseController
{
    public function __invoke(VerifySecretPhraseRequest $request, VerifySecretPhraseHandler $handler): JsonResponse
    {
        $token = $handler->handle(
            (string) $request->validated('login'),
            (string) $request->validated('secret_phrase'),
            $request->ip(),
        );

        return new JsonResponse([
            'data' => [
                'reset_token' => $token->token,
                'expires_at' => ApiDate::format($token->expiresAt),
            ],
        ]);
    }
}
