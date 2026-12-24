<?php

declare(strict_types=1);

namespace App\Infrastructure\Media\Storage;

use App\Application\Media\Contracts\ImageUrlGeneratorContract;
use App\Infrastructure\Media\Config\ImageConfig;
use Illuminate\Support\Facades\Storage;

final readonly class DiskImageUrlGenerator implements ImageUrlGeneratorContract
{
    public function url(?string $objectKey): ?string
    {
        if ($objectKey === null || $objectKey === '') {
            return null;
        }

        return Storage::disk(ImageConfig::disk())->url($objectKey);
    }
}
