<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources\Profile;

use App\Interfaces\Http\Support\ApiDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $library = $this->resource->library;

        return [
            'id' => $this->resource->userId,
            'nickname' => $this->resource->nickname,
            'email' => $this->resource->email,
            'birthday' => $this->resource->birthday?->getValue()->format('Y-m-d'),
            'age' => $this->resource->age,
            'role' => $this->resource->role->value,
            'avatar' => $this->resource->avatarUrl === null ? null : ['url' => $this->resource->avatarUrl],
            'registered_at' => $this->resource->registeredAt === null ? null : ApiDate::format($this->resource->registeredAt),
            'preferences' => PreferencesResource::make($this->resource->preferences)->toArray($request),
            'library_counts' => [
                'watched' => $library->watched,
                'planned' => $library->planned,
                'not_interested' => $library->notInterested,
            ],
            'stats_summary' => [
                'watched_count' => $library->watched,
                'average_rating' => $library->averageRating,
                'total_watch_minutes' => $library->totalWatchMinutes,
            ],
            'subscription' => null,
        ];
    }
}
