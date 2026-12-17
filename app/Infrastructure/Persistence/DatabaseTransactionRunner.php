<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Shared\Contracts\TransactionRunnerContract;
use Closure;
use Illuminate\Support\Facades\DB;

final readonly class DatabaseTransactionRunner implements TransactionRunnerContract
{
    public function run(Closure $work): mixed
    {
        return DB::transaction($work, attempts: 1);
    }

    public function afterCommit(Closure $callback): void
    {
        DB::afterCommit($callback);
    }
}
