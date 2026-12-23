<?php

declare(strict_types=1);

namespace Tests\Feature\Interfaces\Console;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\Enums\RevokeReason;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\Auth\AuthApiTestCase;

final class PruneAuthSessionsCommandTest extends AuthApiTestCase
{
    #[Test]
    public function it_deletes_only_sessions_finished_longer_ago_than_the_new_device_window(): void
    {
        $user = $this->createUser();
        $oldRevoked = $this->issueTokens($user);
        $recentRevoked = $this->issueTokens($user);
        $active = $this->issueTokens($user);
        $this->advanceTime('+1 day');
        $this->revoke($oldRevoked->sessionId);
        $this->advanceTime('+180 days');
        $this->revoke($recentRevoked->sessionId);
        $this->advanceTime('+1 day');

        $this->artisan('auth:prune-sessions')->expectsOutput('Deleted sessions: 1.')->assertSuccessful();

        self::assertEqualsCanonicalizing(
            [$recentRevoked->sessionId, $active->sessionId],
            AuthSession::query()->pluck(AuthSession::FIELD_ID)->all(),
        );
        self::assertSame(0, DB::table('auth_refresh_tokens')->where('session_id', $oldRevoked->sessionId)->count());
    }

    #[Test]
    public function it_deletes_sessions_past_the_absolute_lifetime(): void
    {
        $this->issueTokens($this->createUser());

        $this->advanceTime('+89 days');
        $this->artisan('auth:prune-sessions')->expectsOutput('Deleted sessions: 0.');

        $this->advanceTime('+2 days');
        $this->artisan('auth:prune-sessions')->expectsOutput('Deleted sessions: 0.');

        $this->advanceTime('+180 days');
        $this->artisan('auth:prune-sessions')->expectsOutput('Deleted sessions: 1.');
    }

    #[Test]
    public function it_keeps_a_revoked_session_until_the_new_device_window_has_fully_passed(): void
    {
        $tokens = $this->issueTokens($this->createUser());
        $this->revoke($tokens->sessionId);

        $this->advanceTime('+180 days');
        $this->artisan('auth:prune-sessions')->expectsOutput('Deleted sessions: 0.')->assertSuccessful();

        $this->advanceTime('+1 second');
        $this->artisan('auth:prune-sessions')->expectsOutput('Deleted sessions: 1.')->assertSuccessful();
    }

    #[Test]
    public function it_keeps_the_refresh_tokens_of_the_remaining_sessions(): void
    {
        $user = $this->createUser();
        $revoked = $this->issueTokens($user);
        $sameUser = $this->issueTokens($user);
        $otherUser = $this->issueTokens($this->createUser(nickname: 'second', email: 'second@example.com'));
        $this->revoke($revoked->sessionId);
        $this->advanceTime('+181 days');

        $this->artisan('auth:prune-sessions')->expectsOutput('Deleted sessions: 1.')->assertSuccessful();

        self::assertEqualsCanonicalizing(
            [$sameUser->sessionId, $otherUser->sessionId],
            DB::table('auth_refresh_tokens')->pluck('session_id')->all(),
        );
    }

    #[Test]
    public function it_is_scheduled_daily_on_one_server(): void
    {
        $this->app->make(Kernel::class)->all();

        $events = array_values(array_filter(
            $this->app->make(Schedule::class)->events(),
            static fn (Event $event): bool => str_contains((string) $event->command, 'auth:prune-sessions'),
        ));

        self::assertCount(1, $events);
        self::assertSame('30 4 * * *', $events[0]->expression);
        self::assertSame('UTC', $events[0]->timezone);
        self::assertTrue($events[0]->onOneServer);
    }


    private function revoke(string $sessionId): void
    {
        $this->app->make(TokenIssuerContract::class)->revokeSession($sessionId, RevokeReason::LOGOUT);
    }
}
