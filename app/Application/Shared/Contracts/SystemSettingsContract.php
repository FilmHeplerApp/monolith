<?php

declare(strict_types=1);

namespace App\Application\Shared\Contracts;

interface SystemSettingsContract
{
    public function get(string $key): ?array;

    public function put(
        string $key,
        array  $value,
        ?int   $actorUserId,
    ): void;
}
