<?php

declare(strict_types=1);

namespace App\Application\Profile\DTOs;

final readonly class LibraryStats
{
    public function __construct(
        public int    $watched,
        public int    $planned,
        public int    $notInterested,
        public ?float $averageRating,
        public int    $totalWatchMinutes,
    ) {}
}
