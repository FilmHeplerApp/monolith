<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Profile;

use App\Application\Profile\Contracts\LibraryStatsProviderContract;
use App\Application\Profile\DTOs\LibraryStats;
use App\Application\Profile\UseCases\GetMyProfileHandler;
use App\Application\Profile\UseCases\UpdateMyProfileHandler;
use App\Domain\Users\Repositories\UserRepository;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;

final class GetMyProfileTest extends ProfileApiTestCase
{
    #[Test]
    public function it_requires_a_token(): void
    {
        $this->assertApiError($this->getJson(route('profile.show')), 401, 'AUTH_TOKEN_MISSING');
    }

    #[Test]
    public function it_returns_a_stable_schema_without_an_avatar_and_preferences(): void
    {
        $user = $this->signIn();

        $this->getJson(route('profile.show'))->assertOk()->assertExactJson(['data' => [
            'id' => $user->id,
            'nickname' => 'anton',
            'email' => 'anton@example.com',
            'birthday' => '1994-03-12',
            'age' => 32,
            'role' => 'user',
            'avatar' => null,
            'registered_at' => self::NOW,
            'preferences' => ['timezone' => 'Europe/Moscow', 'theme' => 'system', 'language' => 'ru', 'interface_type' => 'swipe'],
            'library_counts' => ['watched' => 0, 'planned' => 0, 'not_interested' => 0],
            'stats_summary' => ['watched_count' => 0, 'average_rating' => null, 'total_watch_minutes' => 0],
            'subscription' => null,
        ]]);
    }

    #[Test]
    public function it_returns_an_absolute_avatar_url_and_stored_preferences(): void
    {
        Storage::fake('s3', ['url' => 'https://cdn.example.com']);
        $user = $this->signIn();
        $this->storePreferences($user);
        $this->app->make(UserRepository::class)->save($user->changeAvatar('users/avatars/some-uuid/avatar.webp'));

        $this->getJson(route('profile.show'))
            ->assertOk()
            ->assertJsonPath('data.avatar.url', 'https://cdn.example.com/users/avatars/some-uuid/avatar.webp')
            ->assertJsonPath('data.preferences', ['timezone' => 'Europe/Moscow', 'theme' => 'dark', 'language' => 'en', 'interface_type' => 'list']);
    }

    #[Test]
    public function the_second_read_does_not_touch_the_database(): void
    {
        $user = $this->signIn();
        $handler = $this->app->make(GetMyProfileHandler::class);
        $first = $handler->handle((int) $user->id);
        DB::enableQueryLog();

        $second = $handler->handle((int) $user->id);

        self::assertSame([], DB::getQueryLog());
        self::assertEquals($first, $second);
    }

    #[Test]
    public function the_age_of_a_cached_profile_follows_the_calendar_of_the_user(): void
    {
        $this->advanceTime('+535 minutes');
        $user = $this->signIn();
        UserModel::query()->whereKey($user->id)->update([UserModel::FIELD_BIRTHDAY => '1995-11-20']);
        $this->getJson(route('profile.show'))->assertOk()->assertJsonPath('data.age', 30);
        self::assertTrue($this->isProfileCached($user));

        $this->advanceTime('+6 minutes');

        self::assertTrue($this->isProfileCached($user));
        $this->getJson(route('profile.show'))->assertOk()->assertJsonPath('data.age', 31);
    }

    #[Test]
    public function a_missing_birthday_gives_no_age(): void
    {
        $user = $this->signIn();
        UserModel::query()->whereKey($user->id)->update([UserModel::FIELD_BIRTHDAY => null]);

        foreach (['database', 'cache'] as $source) {
            self::assertSame($source === 'cache', $this->isProfileCached($user));

            $data = $this->getJson(route('profile.show'))->assertOk()->json('data');

            self::assertSame(['birthday' => null, 'age' => null], array_intersect_key($data, ['birthday' => true, 'age' => true]));
        }
    }

    #[Test]
    public function a_change_during_a_read_does_not_leave_the_old_profile_in_the_cache(): void
    {
        $user = $this->signIn();
        $userId = (int) $user->id;
        $change = fn () => $this->app->make(UpdateMyProfileHandler::class)->handle($userId, 'miranda');
        $stats = new class($change) implements LibraryStatsProviderContract
        {
            public function __construct(private ?Closure $duringFirstRead) {}

            public function forUser(int $userId): LibraryStats
            {
                $change = $this->duringFirstRead;
                $this->duringFirstRead = null;

                if ($change !== null) {
                    $change();
                }

                return new LibraryStats(0, 0, 0, null, 0);
            }
        };
        $this->app->instance(LibraryStatsProviderContract::class, $stats);

        self::assertSame('anton', $this->app->make(GetMyProfileHandler::class)->handle($userId)->nickname);

        $this->getJson(route('profile.show'))->assertOk()->assertJsonPath('data.nickname', 'miranda');
    }

    #[Test]
    public function logout_removes_the_cached_profile(): void
    {
        $user = $this->signIn();
        $this->getJson(route('profile.show'))->assertOk();
        self::assertTrue($this->isProfileCached($user));

        $this->postJson(route('auth.logout'))->assertNoContent();

        self::assertFalse($this->isProfileCached($user));
    }
}
