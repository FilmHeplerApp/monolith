<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Auth\Services;

use App\Application\Auth\Enums\ThrottleScope;
use App\Application\Auth\Exceptions\AttemptsLockedException;
use App\Application\Auth\Services\ThrottleGuard;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Auth\InMemoryLoginThrottle;
use Tests\Support\FrozenClock;
use Tests\TestCase;

final class ThrottleGuardTest extends TestCase
{
    private FrozenClock $clock;
    private InMemoryLoginThrottle $throttle;
    private ThrottleGuard $guard;


    #[Test]
    public function emails_differing_only_in_case_share_one_counter(): void
    {
        $this->failAttempt('Anton@Example.com');
        $this->failAttempt(' anton@example.com ');

        self::assertSame(2, $this->throttle->attemptsOf(ThrottleScope::LOGIN, 'anton@example.com'));
    }

    #[Test]
    public function nicknames_differing_only_in_case_have_separate_counters(): void
    {
        $this->failAttempt('Anton');
        $this->failAttempt('anton');

        self::assertSame(1, $this->throttle->attemptsOf(ThrottleScope::LOGIN, 'Anton'));
        self::assertSame(1, $this->throttle->attemptsOf(ThrottleScope::LOGIN, 'anton'));
    }

    #[Test]
    public function locking_a_nickname_does_not_lock_its_case_variant(): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->failAttempt('anton');
        }

        $this->guard->assertNotLocked(ThrottleScope::LOGIN, 'Anton');

        $this->expectException(AttemptsLockedException::class);
        $this->guard->assertNotLocked(ThrottleScope::LOGIN, 'anton');
    }

    #[Test]
    public function clearing_an_email_clears_its_case_variants(): void
    {
        $this->failAttempt('ANTON@EXAMPLE.COM');

        $this->guard->clear(ThrottleScope::LOGIN, 'anton@example.com');

        self::assertSame(0, $this->throttle->attemptsOf(ThrottleScope::LOGIN, 'anton@example.com'));
    }

    #[Test]
    public function an_attempt_beyond_the_limit_is_rejected_before_its_result_is_known(): void
    {
        foreach (range(1, 5) as $attempt) {
            self::assertSame($attempt, $this->guard->registerAttempt(ThrottleScope::LOGIN, 'anton')->attempts);
        }

        try {
            $this->guard->registerAttempt(ThrottleScope::LOGIN, 'anton');
            self::fail('The sixth attempt must be rejected.');
        } catch (AttemptsLockedException $exception) {
            self::assertSame(3600, $exception->retryAfterSeconds);
        }
    }

    #[Test]
    public function the_last_allowed_attempt_locks_until_it_succeeds(): void
    {
        foreach (range(1, 4) as $ignored) {
            $this->failAttempt('anton');
        }

        $last = $this->guard->registerAttempt(ThrottleScope::LOGIN, 'anton');

        self::assertSame('2026-11-19T13:00:00+00:00', $last->lockedUntil?->format(DATE_ATOM));
        $this->guard->clear(ThrottleScope::LOGIN, 'anton');
        $this->guard->assertNotLocked(ThrottleScope::LOGIN, 'anton');
        self::assertSame(1, $this->guard->registerAttempt(ThrottleScope::LOGIN, 'anton')->attempts);
    }

    #[Test]
    public function counting_starts_again_after_the_lock_expires(): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->failAttempt('anton');
        }

        $this->clock->advance('+61 minutes');

        self::assertSame(1, $this->guard->registerAttempt(ThrottleScope::LOGIN, 'anton')->attempts);
    }

    #[Test]
    public function the_login_hash_follows_the_same_normalization(): void
    {
        self::assertSame(ThrottleGuard::loginHash('anton@example.com'), ThrottleGuard::loginHash('Anton@Example.com'));
        self::assertNotSame(ThrottleGuard::loginHash('anton'), ThrottleGuard::loginHash('Anton'));
    }


    protected function setUp(): void
    {
        parent::setUp();

        $this->clock = FrozenClock::at('2026-11-19T12:00:00Z');
        $this->throttle = new InMemoryLoginThrottle($this->clock);
        $this->guard = new ThrottleGuard($this->throttle, $this->clock);
    }


    private function failAttempt(string $login): void
    {
        $attempt = $this->guard->registerAttempt(ThrottleScope::LOGIN, $login);
        $this->guard->registerFailure(ThrottleScope::LOGIN, $login, null, $attempt);
    }
}
