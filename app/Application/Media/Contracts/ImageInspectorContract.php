<?php

declare(strict_types=1);

namespace App\Application\Media\Contracts;

use App\Application\Media\DTOs\ImageDimensions;

interface ImageInspectorContract
{
    public function dimensions(string $contents): ImageDimensions;
}
