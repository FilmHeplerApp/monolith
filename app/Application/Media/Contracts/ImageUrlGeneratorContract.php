<?php

declare(strict_types=1);

namespace App\Application\Media\Contracts;

interface ImageUrlGeneratorContract
{
    public function url(?string $objectKey): ?string;
}
