<?php

declare(strict_types=1);

namespace Tests\Support\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class NamedItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->resource['name'],
            'note' => $this->resource['note'] ?? null,
        ];
    }
}
