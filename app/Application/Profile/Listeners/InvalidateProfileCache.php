<?php

declare(strict_types=1);

namespace App\Application\Profile\Listeners;

use App\Application\Auth\Events\UserLoggedOut;
use App\Application\Profile\Contracts\ProfileCacheContract;
use App\Application\Profile\Events\UserPreferencesChanged;
use App\Application\Profile\Events\UserProfileChanged;

final readonly class InvalidateProfileCache
{
    public function __construct(private ProfileCacheContract $cache) {}

    public function handle(UserProfileChanged|UserPreferencesChanged|UserLoggedOut $event): void
    {
        $this->cache->forget($event->userId);
    }
}
