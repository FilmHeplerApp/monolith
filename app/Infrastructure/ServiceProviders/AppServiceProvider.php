<?php

namespace App\Infrastructure\ServiceProviders;

use App\Application\Catalog\Contracts\CatalogBulkWriterContract;
use App\Application\Catalog\Contracts\TitleRepositoryContract;
use App\Application\Import\Contracts\ProviderClientFactoryContract;
use App\Application\Media\Contracts\ImageCompressorContract;
use App\Application\Media\Contracts\ImageDownloaderContract;
use App\Application\Media\Contracts\ImageInspectorContract;
use App\Application\Media\Contracts\ImageStorageContract;
use App\Application\Media\Contracts\ImageUrlGeneratorContract;
use App\Application\Media\Contracts\TitleImageIngestionOutboxContract;
use App\Application\Media\Contracts\TitleImageIngestionQueueContract;
use App\Application\Media\DTOs\TitleImageIngestionRelaySettings;
use App\Application\Shared\Contracts\AdminAuditLogContract;
use App\Application\Shared\Contracts\SystemSettingsContract;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Domain\Shared\Contracts\ClockContract;
use App\Domain\Users\Repositories\UserPreferenceRepository;
use App\Domain\Users\Repositories\UserRepository;
use App\Infrastructure\Media\Compression\GdImageCompressor;
use App\Infrastructure\Media\Compression\ImageCompressor;
use App\Infrastructure\Media\Compression\SpecImageCompressor;
use App\Infrastructure\Media\Config\ImageConfig;
use App\Infrastructure\Media\Download\HttpImageDownloader;
use App\Infrastructure\Media\Download\IpAddressClassifier;
use App\Infrastructure\Media\Download\PublicHostResolver;
use App\Infrastructure\Media\Inspection\HeaderImageInspector;
use App\Infrastructure\Media\Queue\LaravelTitleImageIngestionQueue;
use App\Infrastructure\Media\Storage\DiskImageUrlGenerator;
use App\Infrastructure\Media\Storage\S3ImageStorage;
use App\Infrastructure\Persistence\DatabaseTransactionRunner;
use App\Infrastructure\Persistence\Eloquent\Bulk\Catalog\CatalogBulkWriter;
use App\Infrastructure\Persistence\Eloquent\Media\EloquentTitleImageIngestionOutbox;
use App\Infrastructure\Persistence\Eloquent\Repositories\Catalog\EloquentTitleRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\Shared\EloquentAdminAuditLog;
use App\Infrastructure\Persistence\Eloquent\Repositories\Users\EloquentUserPreferenceRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\Users\EloquentUserRepository;
use App\Infrastructure\Settings\CachedSystemSettings;
use App\Infrastructure\Time\SystemClock;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\ExceptionToApiErrorMapper;
use App\Interfaces\Http\Errors\Mappings\AuthenticationExceptionMapping;
use App\Interfaces\Http\Errors\Mappings\HttpExceptionMapping;
use App\Interfaces\Http\Errors\Mappings\UserExceptionMapping;
use App\Interfaces\Http\Errors\Mappings\ValidationExceptionMapping;
use App\Interfaces\Http\Support\AuthenticatedUserId;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageManagerInterface;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            CatalogBulkWriterContract::class,
            CatalogBulkWriter::class,
        );
        $this->app->bind(
            TitleRepositoryContract::class,
            EloquentTitleRepository::class,
        );
        $this->app->bind(
            TitleImageIngestionOutboxContract::class,
            EloquentTitleImageIngestionOutbox::class,
        );
        $this->app->bind(
            TitleImageIngestionQueueContract::class,
            LaravelTitleImageIngestionQueue::class,
        );
        $this->app->bind(
            TitleImageIngestionRelaySettings::class,
            static fn (): TitleImageIngestionRelaySettings => new TitleImageIngestionRelaySettings(
                publishLimit: ImageConfig::outboxPublishLimit(),
                chunk: ImageConfig::outboxChunk(),
                maxQueueSize: ImageConfig::outboxMaxQueueSize(),
                staleAfterMinutes: ImageConfig::outboxStaleAfterMinutes(),
            ),
        );
        $this->app->bind(
            UserRepository::class,
            EloquentUserRepository::class,
        );
        $this->app->bind(
            UserPreferenceRepository::class,
            EloquentUserPreferenceRepository::class,
        );
        $this->app->singleton(
            ImageManagerInterface::class,
            static fn (): ImageManager => new ImageManager(new Driver),
        );
        $this->app->bind(
            SpecImageCompressor::class,
            GdImageCompressor::class,
        );
        $this->app->bind(
            ImageCompressorContract::class,
            ImageCompressor::class,
        );
        $this->app->bind(
            ImageDownloaderContract::class,
            static fn (): HttpImageDownloader => new HttpImageDownloader(
                new PublicHostResolver(new IpAddressClassifier),
            ),
        );
        $this->app->bind(
            ImageInspectorContract::class,
            HeaderImageInspector::class,
        );
        $this->app->bind(
            ImageStorageContract::class,
            S3ImageStorage::class,
        );
        $this->app->bind(
            ImageUrlGeneratorContract::class,
            DiskImageUrlGenerator::class,
        );
        $this->app->singleton(
            ClockContract::class,
            SystemClock::class,
        );
        $this->app->bind(
            TransactionRunnerContract::class,
            DatabaseTransactionRunner::class,
        );
        $this->app->bind(
            SystemSettingsContract::class,
            static fn (Application $app): CachedSystemSettings => new CachedSystemSettings(
                cache: $app->make(CacheRepository::class),
                transactions: $app->make(TransactionRunnerContract::class),
                clock: $app->make(ClockContract::class),
                ttlSeconds: (int) config('api.system_settings_cache_ttl'),
            ),
        );
        $this->app->bind(
            AdminAuditLogContract::class,
            EloquentAdminAuditLog::class,
        );
        $this->app->tag([
            ValidationExceptionMapping::class,
            AuthenticationExceptionMapping::class,
            HttpExceptionMapping::class,
            UserExceptionMapping::class,
        ], ApiExceptionMapping::TAG);
        $this->app->bind(
            ExceptionToApiErrorMapper::class,
            static fn (Application $app): ExceptionToApiErrorMapper => new ExceptionToApiErrorMapper(
                $app->tagged(ApiExceptionMapping::TAG),
            ),
        );
    }

    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(!$this->app->isProduction());

        $this->app->make(ProviderClientFactoryContract::class);

        Factory::guessFactoryNamesUsing(function (string $modelName) {
            return 'Database\\Factories\\'.class_basename($modelName).'Factory';
        });

        $this->configureRateLimiting();
    }


    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', static fn (Request $request): Limit => Limit::perMinute((int) config('api.rate_limits.api'))
            ->by(self::userOrIpKey($request)));
        RateLimiter::for('auth', static fn (Request $request): Limit => Limit::perMinute((int) config('api.rate_limits.auth'))
            ->by('ip:'.$request->ip()));
        RateLimiter::for('search', static fn (Request $request): Limit => Limit::perMinute((int) config('api.rate_limits.search'))
            ->by(self::userOrIpKey($request)));
        RateLimiter::for('heavy', static fn (Request $request): Limit => Limit::perMinute((int) config('api.rate_limits.heavy'))
            ->by(self::userOrIpKey($request)));
    }

    private static function userOrIpKey(Request $request): string
    {
        $userId = AuthenticatedUserId::of($request);

        return $userId === null ? 'ip:'.$request->ip() : 'user:'.$userId;
    }
}
