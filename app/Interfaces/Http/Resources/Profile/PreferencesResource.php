<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources\Profile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PreferencesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'timezone' => $this->resource->timezone->getValue(),
            'theme' => $this->resource->theme->value,
            'language' => $this->resource->language->value,
            'interface_type' => $this->resource->interfaceType->value,
        ];
    }
}
