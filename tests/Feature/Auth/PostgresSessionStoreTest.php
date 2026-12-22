<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Domain\Users\Entities\User;
use App\Domain\Users\Policies\BirthdayPolicy;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\ValueObjects\User\Birthday;
use App\Domain\Users\ValueObjects\User\Email;
use App\Domain\Users\ValueObjects\User\Nickname;
use App\Domain\Users\ValueObjects\User\PasswordHash;
use App\Domain\Users\ValueObjects\User\SecretPhraseHash;
use App\Infrastructure\Auth\CachedSessionStateChecker;
use App\Infrastructure\Auth\PostgresSessionStore;
use App\Infrastructure\Auth\SessionStateCache;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use DateTimeImmutable;
use FilmHelper\JwtAuth\Session\RefreshTokenRecord;
use FilmHelper\JwtAuth\Session\RotationStatus;
use FilmHelper\JwtAuth\Session\Session;
use FilmHelper\JwtAuth\Session\SessionStoreInterface;
use FilmHelper\JwtAuth\Tests\Support\SessionStoreContractTests;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\CreatesAuthSchema;
use Tests\Support\FrozenClock;
use Tests\Support\UsesIsolatedPostgresSchema;
use Tests\TestCase;

final class PostgresSessionStoreTest extends TestCase
{
    use CreatesAuthSchema;
    use SessionStoreContractTests;
    use UsesIsolatedPostgresSchema;


    private const string DEVICE_ID = '0b5f6c3e-7d0a-4a56-9a3f-0c1f5b7e9a11';


    private Repository $cache;


    #[Test]
    public function it_stores_device_metadata_and_truncates_the_user_agent(): void
    {
        $store = $this->createStore();
        $store->create($this->authSession('S', ['user_agent' => str_repeat('a', 300), 'device_name' => 'iPhone']), $this->token('S'));

        $session = $store->findSession($this->sessionId('S'));

        self::assertSame(255, strlen((string) $session?->metadata['user_agent']));
        self::assertSame('iPhone', $session?->metadata['device_name']);
        self::assertSame(self::DEVICE_ID, $session?->metadata['device_id']);
    }

    #[Test]
    public function it_rejects_unknown_metadata_and_a_missing_device(): void
    {
        $store = $this->createStore();

        $this->expectException(InvalidArgumentException::class);

        $store->create($this->authSession('S', ['secret' => 'x']), $this->token('S'));
    }

    #[Test]
    public function it_rejects_a_subject_that_is_not_a_user_id(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createStore()->create($this->authSession('S', subject: 'admin'), $this->token('S'));
    }

    #[Test]
    public function revocation_marks_the_cached_state(): void
    {
        $store = $this->createStore();
        $checker = new CachedSessionStateChecker(new SessionStateCache($this->cache, 60), FrozenClock::at('2026-12-01T12:00:00Z'));
        $store->create($this->authSession('S'), $this->token('S'));
        $store->create($this->authSession('T'), $this->token('T'));

        self::assertTrue($checker->isSessionActive($this->sessionId('S')));
        self::assertTrue($checker->isSessionActive($this->sessionId('T')));

        $store->revokeSession($this->sessionId('S'), 'logout', new DateTimeImmutable('2026-12-01T12:00:00Z'));
        $store->revokeAllForSubject('1', 'logout_all', new DateTimeImmutable('2026-12-01T12:00:00Z'));

        self::assertSame('0', $this->cache->get('auth:session_state:'.$this->sessionId('S')));
        self::assertSame('0', $this->cache->get('auth:session_state:'.$this->sessionId('T')));
        self::assertFalse($checker->isSessionActive($this->sessionId('S')));
        self::assertFalse($checker->isSessionActive($this->sessionId('T')));
    }

    #[Test]
    public function the_state_checker_falls_back_to_the_database_when_the_cache_fails(): void
    {
        $store = $this->createStore();
        $store->create($this->authSession('S'), $this->token('S'));
        $store->create($this->authSession('T'), $this->token('T'));
        $store->revokeSession($this->sessionId('T'), 'logout', new DateTimeImmutable('2026-12-01T12:00:00Z'));
        $broken = new Repository(new class extends ArrayStore
        {
            public function get($key): mixed
            {
                throw new RuntimeException('Redis is down.');
            }

            public function put(
                $key,
                $value,
                $seconds,
            ): bool {
                throw new RuntimeException('Redis is down.');
            }
        });
        $checker = new CachedSessionStateChecker(new SessionStateCache($broken, 60), FrozenClock::at('2026-12-01T12:00:00Z'));

        self::assertTrue($checker->isSessionActive($this->sessionId('S')));
        self::assertFalse($checker->isSessionActive($this->sessionId('T')));
        self::assertFalse(
            new CachedSessionStateChecker(new SessionStateCache($broken, 60), FrozenClock::at('2026-12-01T13:00:00Z'))
                ->isSessionActive($this->sessionId('S')),
        );
    }

    #[Test]
    public function it_finds_a_session_of_the_device_inside_the_window(): void
    {
        $store = $this->createStore();
        $store->create($this->authSession('S'), $this->token('S'));

        self::assertTrue($store->hasSessionSince(1, self::DEVICE_ID, new DateTimeImmutable('2026-11-01T00:00:00Z')));
        self::assertFalse($store->hasSessionSince(1, self::DEVICE_ID, new DateTimeImmutable('2026-12-02T00:00:00Z')));
        self::assertFalse($store->hasSessionSince(2, self::DEVICE_ID, new DateTimeImmutable('2026-11-01T00:00:00Z')));
    }

    #[Test]
    public function deleting_a_user_deletes_the_sessions_and_tokens(): void
    {
        $store = $this->createStore();
        $store->create($this->authSession('S'), $this->token('S'));

        DB::table('users')->where('id', 1)->delete();

        self::assertSame(0, AuthSession::query()->count());
        self::assertSame(0, DB::table('auth_refresh_tokens')->count());
    }

    #[Test]
    public function rotation_waits_for_a_concurrent_rotation_of_the_same_token(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            self::markTestSkipped('Row locks require PostgreSQL.');
        }

        $store = $this->createStore();
        $store->create($this->authSession('S'), $this->token('S'));
        $peerName = 'auth_rotation_peer_'.bin2hex(random_bytes(8));
        $peer = DB::connectUsing($peerName, DB::connection()->getConfig());
        $peer->beginTransaction();
        $peer->select('SELECT id FROM auth_refresh_tokens WHERE token_hash = ? FOR UPDATE', [hash('sha256', 'S1')]);

        try {
            DB::statement("SET lock_timeout = '200ms'");
            $store->rotate(hash('sha256', 'S1'), $this->token('S', 'S2'), new DateTimeImmutable('2026-12-01T12:00:00Z'));
            self::fail('Rotation must wait for the row lock.');
        } catch (QueryException) {
            $peer->rollBack();
        } finally {
            DB::purge($peerName);
        }

        DB::statement('SET lock_timeout = 0');
        $result = $store->rotate(hash('sha256', 'S1'), $this->token('S', 'S2'), new DateTimeImmutable('2026-12-01T12:00:00Z'));

        self::assertSame(RotationStatus::Rotated, $result->status);
    }


    protected function setUp(): void
    {
        parent::setUp();

        $this->createAuthSchema();
        $this->cache = new Repository(new ArrayStore);

        $hash = password_hash('secret', PASSWORD_BCRYPT, ['cost' => 4]);

        foreach (['first', 'second'] as $nickname) {
            $this->app->make(UserRepository::class)->save(User::register(
                nickname: Nickname::createFromString($nickname),
                email: Email::createFromString($nickname.'@example.com'),
                password: PasswordHash::createFromHash($hash),
                secretPhraseHash: SecretPhraseHash::createFromHash($hash),
                birthday: Birthday::createFromDateTime(new DateTimeImmutable('1994-03-12')),
                birthdayPolicy: new BirthdayPolicy,
            ));
        }
    }

    protected function createStore(): SessionStoreInterface&PostgresSessionStore
    {
        return new PostgresSessionStore(new SessionStateCache($this->cache, 60));
    }

    protected function sessionMetadata(): array
    {
        return ['device_id' => self::DEVICE_ID, 'platform' => 'ios'];
    }


    private function authSession(
        string $letter,
        array  $metadata = [],
        string $subject = '1',
    ): Session {
        $now = new DateTimeImmutable('2026-12-01T12:00:00Z');

        return new Session(
            id: $this->sessionId($letter),
            subject: $subject,
            createdAt: $now,
            lastUsedAt: $now,
            expiresAt: $now->modify('+1 hour'),
            absoluteExpiresAt: $now->modify('+1 day'),
            metadata: [...$this->sessionMetadata(), ...$metadata],
        );
    }

    private function token(string $letter, ?string $secret = null): RefreshTokenRecord
    {
        $secret ??= $letter.'1';
        $now = new DateTimeImmutable('2026-12-01T12:00:00Z');

        return new RefreshTokenRecord(
            id: str_pad('T'.$secret, 26, '0', STR_PAD_LEFT),
            sessionId: $this->sessionId($letter),
            tokenHash: hash('sha256', $secret),
            issuedAt: $now,
            expiresAt: $now->modify('+1 hour'),
        );
    }

    private function sessionId(string $letter): string
    {
        return str_pad('X'.$letter, 26, '0', STR_PAD_LEFT);
    }
}
