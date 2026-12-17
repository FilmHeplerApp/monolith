<?php

declare(strict_types=1);

namespace Tests\Feature\Interfaces\Console;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\Enums\RevokeReason;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\ApiTestCase;

final class PruneAuthSessionsCommandTest extends ApiTestCase
{
    #[Test]
    public function it_deletes_only_sessions_finished_more_than_thirty_days_ago(): void
    {
        $user = $this->createUser();
        $oldRevoked = $this->issueTokens($user);
        $recentRevoked = $this->issueTokens($user);
        $active = $this->issueTokens($user);
        $this->advanceTime('+1 day');
        $this->revoke($oldRevoked->sessionId);
        $this->advanceTime('+30 days');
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

        $this->advanceTime('+30 days');
        $this->artisan('auth:prune-sessions')->expectsOutput('Deleted sessions: 1.');
    }


    private function revoke(string $sessionId): void
    {
        $this->app->make(TokenIssuerContract::class)->revokeSession($sessionId, RevokeReason::LOGOUT);
    }
}
