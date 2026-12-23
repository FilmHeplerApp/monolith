<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Application\Users\Contracts\CredentialHasherContract;
use App\Domain\Users\Repositories\UserRepository;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\Auth\AuthApiTestCase;
use Tests\Support\Auth\SpyCredentialHasher;

#[Group('pgsql')]
final class LoginPasswordLockTest extends AuthApiTestCase
{
    private const string NEW_HASH = '$2y$04$A9I/V2gSvtIffrS93JDMgeAFMeJbZdansyE07rxECzydcDlCFR/nq';


    private string $peerName;
    private Connection $peer;


    #[Test]
    public function a_password_change_waits_while_a_login_holds_the_user_row(): void
    {
        $userId = (int) $this->createUser()->id;
        DB::beginTransaction();
        $this->app->make(UserRepository::class)->findByIdForShare($userId);

        try {
            $this->peer->statement("SET lock_timeout = '200ms'");
            $this->peer->table(UserModel::TABLE_NAME)->where(UserModel::FIELD_ID, $userId)->update([UserModel::FIELD_PASSWORD => self::NEW_HASH]);
            self::fail('The password change must wait for the login.');
        } catch (QueryException $exception) {
            self::assertSame('55P03', $exception->getCode());
        } finally {
            DB::commit();
        }

        $this->peer->statement('SET lock_timeout = 0');
        $this->peer->table(UserModel::TABLE_NAME)->where(UserModel::FIELD_ID, $userId)->update([UserModel::FIELD_PASSWORD => self::NEW_HASH]);

        self::assertSame(self::NEW_HASH, UserModel::query()->whereKey($userId)->value(UserModel::FIELD_PASSWORD));
    }

    #[Test]
    public function a_login_waits_for_an_uncommitted_password_change(): void
    {
        $userId = (int) $this->createUser()->id;
        $this->peer->beginTransaction();
        $this->peer->table(UserModel::TABLE_NAME)->where(UserModel::FIELD_ID, $userId)->update([UserModel::FIELD_PASSWORD => self::NEW_HASH]);

        try {
            DB::statement("SET lock_timeout = '200ms'");
            DB::transaction(fn () => $this->app->make(UserRepository::class)->findByIdForShare($userId));
            self::fail('The login must wait for the password change.');
        } catch (QueryException $exception) {
            self::assertSame('55P03', $exception->getCode());
        } finally {
            $this->peer->commit();
        }

        DB::statement('SET lock_timeout = 0');
        $user = DB::transaction(fn () => $this->app->make(UserRepository::class)->findByIdForShare($userId));

        self::assertSame(self::NEW_HASH, $user?->password->getValue());
    }

    #[Test]
    public function the_login_itself_does_not_pass_an_uncommitted_password_change(): void
    {
        $userId = (int) $this->createUser()->id;
        $hasher = new SpyCredentialHasher;
        $hasher->beforeVerify = function () use ($userId): void {
            $this->peer->beginTransaction();
            $this->peer->table(UserModel::TABLE_NAME)->where(UserModel::FIELD_ID, $userId)->update([UserModel::FIELD_PASSWORD => self::NEW_HASH]);
        };
        $this->app->instance(CredentialHasherContract::class, $hasher);
        DB::statement("SET lock_timeout = '200ms'");

        try {
            $status = $this->postJson(route('auth.login'), [
                'login' => 'anton',
                'password' => self::PASSWORD,
                'device' => $this->devicePayload(),
            ])->status();
        } finally {
            $this->peer->rollBack();
            DB::statement('SET lock_timeout = 0');
        }

        self::assertNotSame(200, $status);
        self::assertSame(0, AuthSession::query()->count());
    }


    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            self::markTestSkipped('Row locks require PostgreSQL.');
        }

        $this->peerName = 'login_lock_peer_'.bin2hex(random_bytes(8));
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
