<?php

declare(strict_types=1);

namespace App\Application\Media\DTOs;

final readonly class ImageDimensions
{
    public function __construct(
        public int $width,
        public int $height,
    ) {}
}
