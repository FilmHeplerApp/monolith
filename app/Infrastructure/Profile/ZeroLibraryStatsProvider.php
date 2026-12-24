<?php

declare(strict_types=1);

namespace App\Infrastructure\Profile;

use App\Application\Profile\Contracts\LibraryStatsProviderContract;
use App\Application\Profile\DTOs\LibraryStats;

final readonly class ZeroLibraryStatsProvider implements LibraryStatsProviderContract
{
    public function forUser(int $userId): LibraryStats
    {
        return new LibraryStats(
            watched: 0,
            planned: 0,
            notInterested: 0,
            averageRating: null,
            totalWatchMinutes: 0,
        );
    }
}
