<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Auth;

use App\Application\Auth\Enums\ThrottleScope;
use App\Infrastructure\Auth\CacheLoginThrottle;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FrozenClock;
use Tests\TestCase;

final class CacheLoginThrottleTest extends TestCase
{
    private Repository $cache;
    private FrozenClock $clock;
    private CacheLoginThrottle $throttle;


    #[Test]
    public function it_counts_attempts_and_locks_on_the_last_allowed_one(): void
    {
        foreach (range(1, 4) as $attempt) {
            $state = $this->throttle->registerAttempt(ThrottleScope::LOGIN, 'anton');

            self::assertSame($attempt, $state->attempts);
            self::assertNull($state->lockedUntil);
        }

        $last = $this->throttle->registerAttempt(ThrottleScope::LOGIN, 'anton');

        self::assertSame(5, $last->attempts);
        self::assertFalse($last->rejected);
        self::assertSame('2026-11-19T13:00:00+00:00', $last->lockedUntil?->format(DATE_ATOM));
        self::assertEquals($last->lockedUntil, $this->throttle->lockedUntil(ThrottleScope::LOGIN, 'anton'));
    }

    #[Test]
    public function it_rejects_attempts_beyond_the_limit_with_the_first_lock_time(): void
    {
        $this->registerAttempts(5);
        $this->advance('+10 minutes');

        $rejected = $this->throttle->registerAttempt(ThrottleScope::LOGIN, 'anton');

        self::assertTrue($rejected->rejected);
        self::assertSame('2026-11-19T13:00:00+00:00', $rejected->lockedUntil?->format(DATE_ATOM));
    }

    #[Test]
    public function an_attempt_beyond_the_limit_is_rejected_before_the_lock_is_written(): void
    {
        $this->registerAttempts(5);
        $this->cache->forget('auth:login_lock:'.hash('sha256', 'anton'));

        $sixth = $this->throttle->registerAttempt(ThrottleScope::LOGIN, 'anton');
        $seventh = $this->throttle->registerAttempt(ThrottleScope::LOGIN, 'anton');

        self::assertTrue($sixth->rejected);
        self::assertSame(6, $sixth->attempts);
        self::assertSame('2026-11-19T13:00:00+00:00', $sixth->lockedUntil?->format(DATE_ATOM));
        self::assertTrue($seventh->rejected);
        self::assertSame(7, $seventh->attempts);
        self::assertEquals($sixth->lockedUntil, $this->throttle->lockedUntil(ThrottleScope::LOGIN, 'anton'));
    }

    #[Test]
    public function a_counter_recreated_after_it_expired_gets_a_lifetime_again(): void
    {
        $throttle = new CacheLoginThrottle(
            new Repository(new class extends ArrayStore
            {
                public function add(string $key, mixed $value, int $seconds): bool
                {
                    return true;
                }
            }),
            $this->clock,
            maxAttempts: 5,
            lockSeconds: 3600,
        );
        $throttle->registerAttempt(ThrottleScope::LOGIN, 'anton');
        $this->advance('+61 minutes');

        self::assertSame(1, $throttle->registerAttempt(ThrottleScope::LOGIN, 'anton')->attempts);
    }

    #[Test]
    public function clearing_removes_both_the_counter_and_the_lock(): void
    {
        $this->registerAttempts(5);

        $this->throttle->clear(ThrottleScope::LOGIN, 'anton');

        self::assertNull($this->throttle->lockedUntil(ThrottleScope::LOGIN, 'anton'));
        self::assertSame(1, $this->throttle->registerAttempt(ThrottleScope::LOGIN, 'anton')->attempts);
    }

    #[Test]
    public function counting_starts_again_after_the_lock_expires(): void
    {
        $this->registerAttempts(5);
        $this->advance('+61 minutes');

        self::assertSame(1, $this->throttle->registerAttempt(ThrottleScope::LOGIN, 'anton')->attempts);
    }

    #[Test]
    public function scopes_and_logins_have_separate_counters(): void
    {
        $this->registerAttempts(5);

        self::assertSame(1, $this->throttle->registerAttempt(ThrottleScope::PASSWORD_RESET, 'anton')->attempts);
        self::assertSame(1, $this->throttle->registerAttempt(ThrottleScope::LOGIN, 'other')->attempts);
    }


    protected function setUp(): void
    {
        parent::setUp();

        $this->clock = FrozenClock::at('2026-11-19T12:00:00Z');
        $this->travelTo($this->clock->now());
        $this->cache = new Repository(new ArrayStore);
        $this->throttle = new CacheLoginThrottle($this->cache, $this->clock, maxAttempts: 5, lockSeconds: 3600);
    }


    private function registerAttempts(int $count): void
    {
        foreach (range(1, $count) as $ignored) {
            $this->throttle->registerAttempt(ThrottleScope::LOGIN, 'anton');
        }
    }

    private function advance(string $modifier): void
    {
        $this->clock->advance($modifier);
        $this->travelTo($this->clock->now());
    }
}
