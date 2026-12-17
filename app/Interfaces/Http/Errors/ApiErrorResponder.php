<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Errors;

use App\Interfaces\Http\Middleware\AssignRequestId;
use App\Interfaces\Http\Support\RequestLocale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

final readonly class ApiErrorResponder
{
    public function __construct(
        private ExceptionToApiErrorMapper $mapper,
        private RequestLocale             $locale,
    ) {}

    public function respond(Throwable $exception, Request $request): JsonResponse
    {
        $this->locale->applyIfMissing($request);
        $error = $this->mapper->map($exception);
        $requestId = AssignRequestId::idOf($request);

        return new JsonResponse(
            data: [
                'error' => [
                    'code' => $error->code->code(),
                    'message' => __($error->code->messageKey(), array_filter($error->details, is_scalar(...))),
                    'details' => (object) $error->details,
                    'request_id' => $requestId,
                ],
            ],
            status: $error->status,
            headers: [
                ...$error->headers,
                AssignRequestId::HEADER => $requestId,
            ],
        );
    }
}
