<?php

declare(strict_types=1);

namespace Tests\Feature\Users;

use App\Domain\Users\Entities\UserPreference;
use App\Domain\Users\Policies\TimezonePolicy;
use App\Domain\Users\Repositories\UserPreferenceRepository;
use App\Infrastructure\Persistence\Eloquent\Models\UserPreference as UserPreferenceModel;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\Auth\AuthApiTestCase;

#[Group('pgsql')]
final class UserPreferenceCreationLockTest extends AuthApiTestCase
{
    private string $peerName;
    private Connection $peer;


    #[Test]
    public function creation_waits_for_an_uncommitted_row_and_keeps_it(): void
    {
        $userId = (int) $this->createUser()->id;
        $preferences = $this->app->make(UserPreferenceRepository::class);
        $default = UserPreference::createDefault($userId, new TimezonePolicy);
        $this->peer->beginTransaction();
        $this->peer->table(UserPreferenceModel::TABLE_NAME)->insert([
            UserPreferenceModel::FIELD_USER_ID => $userId,
            UserPreferenceModel::FIELD_TIMEZONE => 'Europe/Kyiv',
            UserPreferenceModel::FIELD_THEME => 'dark',
            UserPreferenceModel::FIELD_LANGUAGE => 'en',
            UserPreferenceModel::FIELD_INTERFACE_TYPE => 'list',
        ]);

        try {
            DB::statement("SET lock_timeout = '200ms'");
            DB::transaction(static fn () => $preferences->createIfMissing($default));
            self::fail('The creation must wait for the other transaction.');
        } catch (QueryException $exception) {
            self::assertSame('55P03', $exception->getCode());
        } finally {
            $this->peer->commit();
            DB::statement('SET lock_timeout = 0');
        }

        $stored = DB::transaction(static function () use ($preferences, $default, $userId): ?UserPreference {
            $preferences->createIfMissing($default);

            return $preferences->findByUserIdForUpdate($userId);
        });

        self::assertSame('Europe/Kyiv', $stored?->timezone->getValue());
        self::assertSame(1, UserPreferenceModel::query()->count());
    }


    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            self::markTestSkipped('Row locks require PostgreSQL.');
        }

        $this->peerName = 'preference_lock_peer_'.bin2hex(random_bytes(8));
        $this->peer = DB::connectUsing($this->peerName, DB::connection()->getConfig());
    }

    protected function tearDown(): void
    {
        if (isset($this->peerName)) {
            DB::purge($this->peerName);
        }

        parent::tearDown();
    }
}
