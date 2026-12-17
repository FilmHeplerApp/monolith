<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\System;

use App\Domain\Shared\Contracts\ClockContract;
use App\Interfaces\Http\Support\ApiDate;
use Illuminate\Http\JsonResponse;

final readonly class PingController
{
    public function __construct(private ClockContract $clock) {}

    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'data' => [
                'status' => 'ok',
                'time' => ApiDate::format($this->clock->now()),
            ],
        ]);
    }
}
