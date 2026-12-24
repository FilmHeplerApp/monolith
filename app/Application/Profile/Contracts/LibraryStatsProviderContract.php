<?php

declare(strict_types=1);

namespace App\Application\Profile\Contracts;

use App\Application\Profile\DTOs\LibraryStats;

interface LibraryStatsProviderContract
{
    public function forUser(int $userId): LibraryStats;
}
