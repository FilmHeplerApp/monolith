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
    private InMemoryLoginThrottle $throttle;
    private ThrottleGuard $guard;


    #[Test]
    public function emails_differing_only_in_case_share_one_counter(): void
    {
        $this->guard->registerFailure(ThrottleScope::LOGIN, 'Anton@Example.com', null);
        $this->guard->registerFailure(ThrottleScope::LOGIN, ' anton@example.com ', null);

        self::assertSame(2, $this->throttle->failuresOf(ThrottleScope::LOGIN, 'anton@example.com'));
    }

    #[Test]
    public function nicknames_differing_only_in_case_have_separate_counters(): void
    {
        $this->guard->registerFailure(ThrottleScope::LOGIN, 'Anton', null);
        $this->guard->registerFailure(ThrottleScope::LOGIN, 'anton', null);

        self::assertSame(1, $this->throttle->failuresOf(ThrottleScope::LOGIN, 'Anton'));
        self::assertSame(1, $this->throttle->failuresOf(ThrottleScope::LOGIN, 'anton'));
    }

    #[Test]
    public function locking_a_nickname_does_not_lock_its_case_variant(): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->guard->registerFailure(ThrottleScope::LOGIN, 'anton', null);
        }

        $this->guard->assertNotLocked(ThrottleScope::LOGIN, 'Anton');

        $this->expectException(AttemptsLockedException::class);
        $this->guard->assertNotLocked(ThrottleScope::LOGIN, 'anton');
    }

    #[Test]
    public function clearing_an_email_clears_its_case_variants(): void
    {
        $this->guard->registerFailure(ThrottleScope::LOGIN, 'ANTON@EXAMPLE.COM', null);

        $this->guard->clear(ThrottleScope::LOGIN, 'anton@example.com');

        self::assertSame(0, $this->throttle->failuresOf(ThrottleScope::LOGIN, 'anton@example.com'));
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

        $clock = FrozenClock::at('2026-11-19T12:00:00Z');
        $this->throttle = new InMemoryLoginThrottle($clock);
        $this->guard = new ThrottleGuard($this->throttle, $clock);
    }
}
