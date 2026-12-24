<?php

declare(strict_types=1);

namespace App\Infrastructure\Media\Inspection;

use App\Application\Media\Contracts\ImageInspectorContract;
use App\Application\Media\DTOs\ImageDimensions;
use App\Application\Media\Exceptions\UnsupportedImageException;

final readonly class HeaderImageInspector implements ImageInspectorContract
{
    public function dimensions(string $contents): ImageDimensions
    {
        $size = @getimagesizefromstring($contents);

        if ($size === false) {
            throw UnsupportedImageException::unreadableDimensions();
        }

        return new ImageDimensions($size[0], $size[1]);
    }
}
