<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Profile;

use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class ProfileAuthenticationTest extends ProfileApiTestCase
{
    private const array ROUTES = [
        'profile.show' => 'GET',
        'profile.update' => 'PATCH',
        'profile.email.update' => 'PUT',
        'profile.password.update' => 'PUT',
        'profile.avatar.store' => 'POST',
        'profile.avatar.destroy' => 'DELETE',
        'profile.preferences.show' => 'GET',
        'profile.preferences.update' => 'PATCH',
    ];


    public static function routes(): iterable
    {
        foreach (self::ROUTES as $name => $method) {
            yield $name => [$method, $name];
        }
    }

    #[Test]
    #[DataProvider('routes')]
    public function it_requires_a_token(string $method, string $name): void
    {
        $this->assertApiError($this->json($method, route($name)), 401, 'AUTH_TOKEN_MISSING');
    }

    #[Test]
    public function every_profile_route_is_checked(): void
    {
        $names = array_filter(
            array_map(static fn (RegisteredRoute $route): ?string => $route->getName(), Route::getRoutes()->getRoutes()),
            static fn (?string $name): bool => str_starts_with((string) $name, 'profile.'),
        );

        self::assertEqualsCanonicalizing(array_keys(self::ROUTES), array_values($names));
    }
}
