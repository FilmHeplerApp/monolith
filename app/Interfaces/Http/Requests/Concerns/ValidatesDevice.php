<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Concerns;

use App\Application\Auth\DTOs\DeviceInfo;

trait ValidatesDevice
{
    public const array PLATFORMS = ['ios', 'android'];


    public function device(): DeviceInfo
    {
        $device = (array) $this->validated('device');

        return new DeviceInfo(
            deviceId: strtolower((string) $device['device_id']),
            platform: (string) $device['platform'],
            deviceName: isset($device['device_name']) ? (string) $device['device_name'] : null,
            appVersion: isset($device['app_version']) ? (string) $device['app_version'] : null,
            timezone: isset($device['timezone']) ? (string) $device['timezone'] : null,
            ipAddress: $this->ip(),
            userAgent: $this->userAgent(),
        );
    }


    protected function deviceRules(): array
    {
        return [
            'device' => ['required', 'array:device_id,device_name,platform,app_version,timezone'],
            'device.device_id' => ['required', 'string', 'uuid'],
            'device.device_name' => ['nullable', 'string', 'max:100'],
            'device.platform' => ['required', 'string', 'in:'.implode(',', self::PLATFORMS)],
            'device.app_version' => ['nullable', 'string', 'max:32'],
            'device.timezone' => ['nullable', 'string', 'max:64'],
        ];
    }
}
