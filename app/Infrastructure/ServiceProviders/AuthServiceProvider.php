<?php

declare(strict_types=1);

namespace App\Infrastructure\ServiceProviders;

use App\Application\Auth\Contracts\DeviceHistoryContract;
use App\Application\Auth\Contracts\LoginThrottleContract;
use App\Application\Auth\Contracts\PasswordResetTokenStoreContract;
use App\Application\Auth\Contracts\SecretPhraseGeneratorContract;
use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\AuthSettings;
use App\Application\Users\Contracts\CredentialHasherContract;
use App\Domain\Shared\Contracts\ClockContract;
use App\Domain\Users\Policies\MinimumAgePolicy;
use App\Infrastructure\Auth\CachedSessionStateChecker;
use App\Infrastructure\Auth\CacheLoginThrottle;
use App\Infrastructure\Auth\CachePasswordResetTokenStore;
use App\Infrastructure\Auth\JwtTokenIssuer;
use App\Infrastructure\Auth\PackageClockAdapter;
use App\Infrastructure\Auth\PostgresSessionStore;
use App\Infrastructure\Auth\SessionStateCache;
use App\Infrastructure\Users\DictionarySecretPhraseGenerator;
use App\Infrastructure\Users\LaravelCredentialHasher;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Mappings\AuthExceptionMapping;
use FilmHelper\JwtAuth\Clock\ClockInterface;
use FilmHelper\JwtAuth\Exception\InvalidConfigurationException;
use FilmHelper\JwtAuth\Key\KeyLoader;
use FilmHelper\JwtAuth\Key\KeySet;
use FilmHelper\JwtAuth\Random\RandomGeneratorInterface;
use FilmHelper\JwtAuth\Random\SecureRandomGenerator;
use FilmHelper\JwtAuth\Session\SessionStateCheckerInterface;
use FilmHelper\JwtAuth\Session\SessionStoreInterface;
use FilmHelper\JwtAuth\Token\TokenServiceConfig;
use FilmHelper\JwtAuth\TokenService;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerTokens();
        $this->registerAuth();
        $this->registerErrorMappings();
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $this->app->make(KeySet::class);
    }


    private function registerTokens(): void
    {
        $this->app->singleton(KeySet::class, static fn (): KeySet => self::keySet());
        $this->app->bind(ClockInterface::class, PackageClockAdapter::class);
        $this->app->bind(RandomGeneratorInterface::class, SecureRandomGenerator::class);
        $this->app->bind(SessionStateCache::class, static fn (Application $app): SessionStateCache => new SessionStateCache(
            $app->make(Repository::class),
            (int) config('jwt.session_state_cache_ttl'),
        ));
        $this->app->bind(SessionStoreInterface::class, PostgresSessionStore::class);
        $this->app->bind(DeviceHistoryContract::class, PostgresSessionStore::class);
        $this->app->bind(SessionStateCheckerInterface::class, CachedSessionStateChecker::class);
        $this->app->singleton(TokenService::class, static fn (Application $app): TokenService => new TokenService(
            config: new TokenServiceConfig(
                issuer: (string) config('jwt.issuer'),
                audience: (string) config('jwt.audience'),
                accessTtlSeconds: (int) config('jwt.access_ttl'),
                refreshTtlSeconds: (int) config('jwt.refresh_ttl'),
                sessionAbsoluteTtlSeconds: (int) config('jwt.session_absolute_ttl'),
                leewaySeconds: (int) config('jwt.leeway'),
                reuseGraceSeconds: (int) config('jwt.reuse_grace'),
            ),
            keys: $app->make(KeySet::class),
            sessions: $app->make(SessionStoreInterface::class),
            sessionStateChecker: $app->make(SessionStateCheckerInterface::class),
            clock: $app->make(ClockInterface::class),
            random: $app->make(RandomGeneratorInterface::class),
        ));
        $this->app->bind(TokenIssuerContract::class, JwtTokenIssuer::class);
    }

    private function registerAuth(): void
    {
        $this->app->bind(CredentialHasherContract::class, LaravelCredentialHasher::class);
        $this->app->singleton(SecretPhraseGeneratorContract::class, static fn (): DictionarySecretPhraseGenerator => new DictionarySecretPhraseGenerator(
            (array) config('auth.secret_phrase_dictionaries'),
        ));
        $this->app->bind(LoginThrottleContract::class, static fn (Application $app): CacheLoginThrottle => new CacheLoginThrottle(
            $app->make(Repository::class),
            $app->make(ClockContract::class),
            (int) config('auth.login_max_attempts'),
            (int) config('auth.login_lock_seconds'),
        ));
        $this->app->bind(PasswordResetTokenStoreContract::class, static fn (Application $app): CachePasswordResetTokenStore => new CachePasswordResetTokenStore(
            $app->make(Repository::class),
            $app->make(ClockContract::class),
            (int) config('auth.password_reset_ttl'),
        ));
        $this->app->bind(MinimumAgePolicy::class, static fn (Application $app): MinimumAgePolicy => new MinimumAgePolicy(
            $app->make(ClockContract::class),
            (int) config('auth.minimum_age'),
        ));
        $this->app->bind(AuthSettings::class, static fn (): AuthSettings => new AuthSettings(
            suggestResetAfterAttempts: (int) config('auth.suggest_reset_after_attempts'),
            newDeviceWindowDays: (int) config('auth.new_device_window_days'),
        ));
    }

    private function registerErrorMappings(): void
    {
        $this->app->tag([AuthExceptionMapping::class], ApiExceptionMapping::TAG);
    }

    private static function keySet(): KeySet
    {
        $kid = config('jwt.signing_key.kid');
        $secret = config('jwt.signing_key.secret');
        $verificationKeys = (array) config('jwt.verification_keys');

        if (!is_string($kid) || $kid === '' || !is_string($secret) || $secret === '' || $verificationKeys === []) {
            throw new InvalidConfigurationException('JWT keys are not configured: set JWT_SIGNING_KEY_ID, JWT_SIGNING_SECRET_KEY and JWT_VERIFICATION_PUBLIC_KEY.');
        }

        $keys = [];

        foreach ($verificationKeys as $verificationKid => $publicKey) {
            $keys[] = KeyLoader::eddsaPublicFromBase64((string) $verificationKid, (string) $publicKey);
        }

        return new KeySet(KeyLoader::eddsaFromBase64($kid, $secret), ...$keys);
    }
}
