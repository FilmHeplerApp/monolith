<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources\Auth;

use App\Interfaces\Http\Support\ApiDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'device_name' => $this->resource->deviceName,
            'platform' => $this->resource->platform,
            'app_version' => $this->resource->appVersion,
            'created_at' => ApiDate::format($this->resource->createdAt),
            'last_used_at' => ApiDate::format($this->resource->lastUsedAt),
            'is_current' => $this->resource->isCurrent,
        ];
    }
}
