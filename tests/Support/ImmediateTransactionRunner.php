<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Shared\Contracts\TransactionRunnerContract;
use Closure;
use Throwable;

final class ImmediateTransactionRunner implements TransactionRunnerContract
{
    private array $pending = [];
    private int $level = 0;


    public function run(Closure $work): mixed
    {
        $this->level++;

        try {
            $result = $work();
        } catch (Throwable $exception) {
            $this->level--;
            $this->pending = $this->level === 0 ? [] : $this->pending;

            throw $exception;
        }

        $this->level--;

        if ($this->level === 0) {
            $callbacks = $this->pending;
            $this->pending = [];
            array_map(static fn (Closure $callback): mixed => $callback(), $callbacks);
        }

        return $result;
    }

    public function afterCommit(Closure $callback): void
    {
        if ($this->level === 0) {
            $callback();

            return;
        }

        $this->pending[] = $callback;
    }
}
