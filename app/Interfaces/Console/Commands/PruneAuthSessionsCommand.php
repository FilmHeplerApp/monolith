<?php

declare(strict_types=1);

namespace App\Interfaces\Console\Commands;

use App\Domain\Shared\Contracts\ClockContract;
use App\Infrastructure\Auth\DateColumns;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use Illuminate\Console\Command;

final class PruneAuthSessionsCommand extends Command
{
    private const int RETENTION_DAYS = 30;


    protected $signature = 'auth:prune-sessions';
    protected $description = 'Delete sessions revoked or expired more than 30 days ago together with their refresh tokens';


    public function handle(ClockContract $clock): int
    {
        $threshold = DateColumns::toDatabase($clock->now()->modify(sprintf('-%d days', self::RETENTION_DAYS)));

        $deleted = AuthSession::query()
            ->toBase()
            ->where(static fn ($query) => $query
                ->where(AuthSession::FIELD_REVOKED_AT, '<', $threshold)
                ->orWhere(AuthSession::FIELD_ABSOLUTE_EXPIRES_AT, '<', $threshold))
            ->delete();

        $this->info(sprintf('Deleted sessions: %d.', $deleted));

        return self::SUCCESS;
    }
}
