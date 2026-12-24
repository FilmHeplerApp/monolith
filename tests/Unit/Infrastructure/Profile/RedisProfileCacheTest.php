<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Profile;

use App\Application\Profile\DTOs\LibraryStats;
use App\Application\Profile\DTOs\PreferencesView;
use App\Application\Profile\DTOs\ProfileView;
use App\Domain\Users\Enums\User\UserRole;
use App\Domain\Users\Enums\UserPreference\InterfaceType;
use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Enums\UserPreference\Theme;
use App\Domain\Users\ValueObjects\User\Birthday;
use App\Domain\Users\ValueObjects\UserPreference\Timezone;
use App\Infrastructure\Profile\RedisProfileCache;
use DateTimeImmutable;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class RedisProfileCacheTest extends TestCase
{
    #[Test]
    public function it_restores_an_equal_profile(): void
    {
        $cache = new RedisProfileCache(new Repository(new ArrayStore), 600);

        foreach ([$this->profile(), $this->profile(withOptional: false)] as $profile) {
            $cache->put($profile, (string) $cache->currentVersion(42));

            self::assertEquals($profile, $cache->get(42));
        }

        $cache->forget(42);

        self::assertNull($cache->get(42));
    }

    #[Test]
    public function it_stores_only_plain_values(): void
    {
        $store = new Repository(new ArrayStore);
        new RedisProfileCache($store, 600)->put($this->profile(), '0');

        $payload = $store->get(RedisProfileCache::KEY_PREFIX.'42');

        self::assertSame($payload, unserialize(serialize($payload), ['allowed_classes' => false]));
    }

    #[Test]
    public function a_profile_read_before_an_invalidation_is_not_served(): void
    {
        $cache = new RedisProfileCache(new Repository(new ArrayStore), 600);
        $version = (string) $cache->currentVersion(42);
        $cache->forget(42);

        $cache->put($this->profile(), $version);
        self::assertNull($cache->get(42));

        $cache->put($this->profile(), (string) $cache->currentVersion(42));
        self::assertNotNull($cache->get(42));
    }

    #[Test]
    public function a_payload_of_an_older_format_is_a_miss(): void
    {
        $store = new Repository(new ArrayStore);
        $store->put(RedisProfileCache::KEY_PREFIX.'42', ['version' => '0', 'profile' => ['user_id' => 42]]);

        self::assertNull(new RedisProfileCache($store, 600)->get(42));
    }

    #[Test]
    public function an_unavailable_store_does_not_break_the_caller(): void
    {
        Log::spy();
        $store = Mockery::mock(Repository::class);
        $store->shouldReceive('get', 'put', 'forget')->andThrow(new RuntimeException('Redis is unavailable.'));
        $cache = new RedisProfileCache($store, 600);

        self::assertNull($cache->get(42));
        self::assertNull($cache->currentVersion(42));
        $cache->put($this->profile(), '0');
        $cache->forget(42);

        Log::shouldHaveReceived('warning')->times(4);
    }


    private function profile(bool $withOptional = true): ProfileView
    {
        return new ProfileView(
            userId: 42,
            nickname: 'anton',
            email: 'anton@example.com',
            birthday: $withOptional ? Birthday::createFromDateTime(new DateTimeImmutable('1995-04-12')) : null,
            role: UserRole::USER,
            avatarUrl: $withOptional ? 'https://cdn.example.com/users/avatars/1/avatar.webp' : null,
            registeredAt: $withOptional ? new DateTimeImmutable('2026-11-01T10:00:00+00:00') : null,
            preferences: new PreferencesView(
                timezone: Timezone::createFromString('Europe/Kiev'),
                theme: Theme::DARK,
                language: Language::EN,
                interfaceType: InterfaceType::LIST,
            ),
            library: new LibraryStats(120, 14, 37, $withOptional ? 7.42 : null, 48210),
        );
    }
}
