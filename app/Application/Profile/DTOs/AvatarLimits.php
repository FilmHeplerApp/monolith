<?php

declare(strict_types=1);

namespace App\Application\Profile\DTOs;

final readonly class AvatarLimits
{
    public function __construct(
        public int $minSide,
        public int $maxSide,
        public int $maxPixels,
    ) {}

    public function allows(int $width, int $height): bool
    {
        return min($width, $height) >= $this->minSide
            && max($width, $height) <= $this->maxSide
            && $width * $height <= $this->maxPixels;
    }
}
