<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AuthResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'user' => AuthUserResource::make($this->resource->user)->toArray($request),
            'tokens' => TokenPairResource::make($this->resource->tokens)->toArray($request),
        ];

        if ($this->resource->secretPhrase !== null) {
            $data['secret_phrase'] = $this->resource->secretPhrase;
        }

        return $data;
    }
}
