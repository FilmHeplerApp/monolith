<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AuthUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'nickname' => $this->resource->nickname->getValue(),
            'email' => $this->resource->email->getValue(),
            'role' => $this->resource->role->value,
        ];
    }
}
