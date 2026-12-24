<?php

declare(strict_types=1);

namespace App\Application\Profile\Exceptions;

use App\Application\Profile\DTOs\AvatarLimits;
use RuntimeException;

final class InvalidAvatarDimensionsException extends RuntimeException
{
    public function __construct(
        public readonly int          $width,
        public readonly int          $height,
        public readonly AvatarLimits $limits,
    ) {
        parent::__construct(sprintf('Avatar dimensions %dx%d are not allowed.', $width, $height));
    }
}
