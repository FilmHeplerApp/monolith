<?php

declare(strict_types=1);

namespace Tests\Feature\Shared;

use App\Application\Shared\Contracts\SystemSettingsContract;
use App\Domain\Shared\Contracts\ClockContract;
use App\Infrastructure\Persistence\Eloquent\Models\Shared\SystemSetting;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesSharedSchema;
use Tests\Support\FrozenClock;
use Tests\TestCase;

final class SystemSettingsTest extends TestCase
{
    use CreatesSharedSchema;


    private const string KEY = 'onboarding.parameters';
    private const array DEFAULT = ['cards' => 10, 'genres' => ['min' => 3, 'max' => 5]];


    #[Test]
    public function a_value_is_written_and_read_through_the_service(): void
    {
        $actorId = $this->createSharedUser();
        $settings = app(SystemSettingsContract::class);

        $settings->put(self::KEY, ['cards' => 12], $actorId);

        self::assertSame(['cards' => 12], $settings->get(self::KEY));
        $row = SystemSetting::query()->findOrFail(self::KEY);
        self::assertSame($actorId, $row->updated_by_user_id);
        self::assertSame('2026-11-19 12:00:00', $row->updated_at->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function a_database_row_replaces_the_config_value_entirely(): void
    {
        config(['onboarding_test' => self::DEFAULT]);
        $settings = app(SystemSettingsContract::class);

        self::assertSame(self::DEFAULT, $settings->get(self::KEY) ?? config('onboarding_test'));

        $settings->put(self::KEY, ['genres' => ['min' => 1]], null);

        self::assertSame(['genres' => ['min' => 1]], $settings->get(self::KEY) ?? config('onboarding_test'));
    }

    #[Test]
    public function a_second_put_updates_the_row_and_the_cache(): void
    {
        $settings = app(SystemSettingsContract::class);

        $settings->put(self::KEY, ['cards' => 1], null);
        self::assertSame(['cards' => 1], $settings->get(self::KEY));
        $settings->put(self::KEY, ['cards' => 2], null);

        self::assertSame(['cards' => 2], $settings->get(self::KEY));
        self::assertSame(1, DB::table(SystemSetting::TABLE_NAME)->count());
    }

    #[Test]
    public function deleting_the_actor_keeps_the_setting(): void
    {
        $actorId = $this->createSharedUser();
        app(SystemSettingsContract::class)->put(self::KEY, ['cards' => 12], $actorId);

        DB::table('users')->delete($actorId);

        self::assertNull(SystemSetting::query()->findOrFail(self::KEY)->updated_by_user_id);
    }


    protected function setUp(): void
    {
        parent::setUp();

        $this->createSharedSchema();
        $this->app->instance(ClockContract::class, FrozenClock::at('2026-11-19T12:00:00Z'));
    }
}
