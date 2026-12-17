<?php

declare(strict_types=1);

namespace App\Application\Shared\Contracts;

use Closure;

interface TransactionRunnerContract
{
    public function run(Closure $work): mixed;

    public function afterCommit(Closure $callback): void;
}
