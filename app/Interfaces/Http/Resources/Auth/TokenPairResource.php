<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources\Auth;

use App\Interfaces\Http\Support\ApiDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class TokenPairResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'token_type' => $this->resource->tokenType,
            'access_token' => $this->resource->accessToken,
            'access_token_expires_at' => ApiDate::format($this->resource->accessTokenExpiresAt),
            'refresh_token' => $this->resource->refreshToken,
            'refresh_token_expires_at' => ApiDate::format($this->resource->refreshTokenExpiresAt),
        ];
    }
}
