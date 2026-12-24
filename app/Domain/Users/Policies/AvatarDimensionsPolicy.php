<?php

declare(strict_types=1);

namespace App\Domain\Users\Policies;

use App\Domain\Users\Exceptions\InvalidAvatarDimensionsException;

final readonly class AvatarDimensionsPolicy
{
    public function __construct(
        private int $minSide,
        private int $maxSide,
        private int $maxPixels,
    ) {}


    public function assertAllowed(int $width, int $height): void
    {
        $allowed = min($width, $height) >= $this->minSide
            && max($width, $height) <= $this->maxSide
            && $width * $height <= $this->maxPixels;

        if (!$allowed) {
            throw new InvalidAvatarDimensionsException(
                width: $width,
                height: $height,
                minSide: $this->minSide,
                maxSide: $this->maxSide,
                maxPixels: $this->maxPixels,
            );
        }
    }
}
