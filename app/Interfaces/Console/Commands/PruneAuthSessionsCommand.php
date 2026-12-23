<?php

declare(strict_types=1);

namespace App\Interfaces\Console\Commands;

use App\Application\Auth\DTOs\AuthSettings;
use App\Domain\Shared\Contracts\ClockContract;
use App\Infrastructure\Auth\DateColumns;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use Illuminate\Console\Command;

final class PruneAuthSessionsCommand extends Command
{
    protected $signature = 'auth:prune-sessions';
    protected $description = 'Delete sessions that ended longer ago than the new device window, together with their refresh tokens';


    public function handle(ClockContract $clock, AuthSettings $settings): int
    {
        $threshold = DateColumns::toDatabase($clock->now()->modify(sprintf('-%d days', $settings->newDeviceWindowDays)));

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
