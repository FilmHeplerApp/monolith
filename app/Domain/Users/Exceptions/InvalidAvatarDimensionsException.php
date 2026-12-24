<?php

declare(strict_types=1);

namespace App\Domain\Users\Exceptions;

use InvalidArgumentException;

final class InvalidAvatarDimensionsException extends InvalidArgumentException
{
    public function __construct(
        public readonly int $width,
        public readonly int $height,
        public readonly int $minSide,
        public readonly int $maxSide,
        public readonly int $maxPixels,
    ) {
        parent::__construct(sprintf('Avatar dimensions %dx%d are not allowed.', $width, $height));
    }
}
