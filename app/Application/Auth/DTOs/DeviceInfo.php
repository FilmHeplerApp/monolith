<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

final readonly class DeviceInfo
{
    public function __construct(
        public string  $deviceId,
        public string  $platform,
        public ?string $deviceName = null,
        public ?string $appVersion = null,
        public ?string $timezone = null,
        public ?string $ipAddress = null,
        public ?string $userAgent = null,
    ) {}
}
