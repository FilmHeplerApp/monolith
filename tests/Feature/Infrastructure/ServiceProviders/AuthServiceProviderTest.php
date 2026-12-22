<?php

declare(strict_types=1);

namespace Tests\Feature\Infrastructure\ServiceProviders;

use App\Infrastructure\ServiceProviders\AuthServiceProvider;
use FilmHelper\JwtAuth\Exception\InvalidConfigurationException;
use FilmHelper\JwtAuth\Key\KeySet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionProperty;
use Tests\TestCase;

final class AuthServiceProviderTest extends TestCase
{
    #[Test]
    #[DataProvider('missingKeys')]
    public function a_web_request_fails_at_boot_without_jwt_keys(string $key, mixed $value): void
    {
        $this->runningInConsole(false);
        $this->app->forgetInstance(KeySet::class);
        config([$key => $value]);

        $this->expectException(InvalidConfigurationException::class);

        new AuthServiceProvider($this->app)->boot();
    }

    public static function missingKeys(): iterable
    {
        yield 'signing key id' => ['jwt.signing_key.kid', ''];
        yield 'signing secret' => ['jwt.signing_key.secret', null];
        yield 'verification keys' => ['jwt.verification_keys', []];
    }

    #[Test]
    public function a_web_request_boots_with_configured_jwt_keys(): void
    {
        $this->runningInConsole(false);
        $this->app->forgetInstance(KeySet::class);

        new AuthServiceProvider($this->app)->boot();

        self::assertTrue($this->app->resolved(KeySet::class));
    }

    #[Test]
    public function console_commands_boot_without_jwt_keys(): void
    {
        $this->runningInConsole(true);
        $this->app->forgetInstance(KeySet::class);
        config(['jwt.signing_key.secret' => '']);

        new AuthServiceProvider($this->app)->boot();

        self::assertFalse($this->app->resolved(KeySet::class));
    }


    private function runningInConsole(bool $console): void
    {
        new ReflectionProperty($this->app, 'isRunningInConsole')->setValue($this->app, $console);
    }
}
