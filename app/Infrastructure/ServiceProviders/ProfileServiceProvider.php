<?php

declare(strict_types=1);

namespace App\Infrastructure\ServiceProviders;

use App\Application\Auth\Events\UserLoggedOut;
use App\Application\Profile\Contracts\LibraryStatsProviderContract;
use App\Application\Profile\Contracts\ProfileCacheContract;
use App\Application\Profile\Events\UserPreferencesChanged;
use App\Application\Profile\Events\UserProfileChanged;
use App\Application\Profile\Listeners\InvalidateProfileCache;
use App\Domain\Users\Policies\AvatarDimensionsPolicy;
use App\Infrastructure\Media\Config\ImageConfig;
use App\Infrastructure\Profile\RedisProfileCache;
use App\Infrastructure\Profile\ZeroLibraryStatsProvider;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Mappings\ProfileExceptionMapping;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class ProfileServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProfileCacheContract::class, static fn (Application $app): RedisProfileCache => new RedisProfileCache(
            $app->make(Repository::class),
            (int) config('profile.cache_ttl'),
        ));
        $this->app->bind(LibraryStatsProviderContract::class, ZeroLibraryStatsProvider::class);
        $this->app->bind(AvatarDimensionsPolicy::class, static fn (): AvatarDimensionsPolicy => new AvatarDimensionsPolicy(
            minSide: (int) config('profile.avatar_min_side'),
            maxSide: (int) config('profile.avatar_max_side'),
            maxPixels: ImageConfig::maxPixels(),
        ));
        $this->app->tag([ProfileExceptionMapping::class], ApiExceptionMapping::TAG);
    }

    public function boot(): void
    {
        Event::listen(
            [UserProfileChanged::class, UserPreferencesChanged::class, UserLoggedOut::class],
            InvalidateProfileCache::class,
        );
    }
}
