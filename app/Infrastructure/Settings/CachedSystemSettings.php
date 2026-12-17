<?php

declare(strict_types=1);

namespace App\Infrastructure\Settings;

use App\Application\Shared\Contracts\SystemSettingsContract;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Domain\Shared\Contracts\ClockContract;
use App\Infrastructure\Persistence\Eloquent\Models\Shared\SystemSetting;
use Illuminate\Contracts\Cache\Repository;
use InvalidArgumentException;

final readonly class CachedSystemSettings implements SystemSettingsContract
{
    public const string CACHE_PREFIX = 'system_settings:';


    private const string CACHED_VALUE = 'value';


    public function __construct(
        private Repository                $cache,
        private TransactionRunnerContract $transactions,
        private ClockContract             $clock,
        private int                       $ttlSeconds,
    ) {}

    public function get(string $key): ?array
    {
        $this->assertKey($key);

        $cached = $this->cache->get(self::CACHE_PREFIX.$key);

        if (self::isCachedValue($cached)) {
            return $cached[self::CACHED_VALUE];
        }

        $value = SystemSetting::query()->find($key)?->value;
        $this->cache->put(self::CACHE_PREFIX.$key, [self::CACHED_VALUE => $value], $this->ttlSeconds);

        return $value;
    }

    public function put(
        string $key,
        array  $value,
        ?int   $actorUserId,
    ): void {
        $this->assertKey($key);

        SystemSetting::query()->upsert(
            [[
                SystemSetting::FIELD_KEY => $key,
                SystemSetting::FIELD_VALUE => json_encode($value, JSON_THROW_ON_ERROR),
                SystemSetting::FIELD_UPDATED_BY_USER_ID => $actorUserId,
                SystemSetting::FIELD_UPDATED_AT => $this->clock->now(),
            ]],
            [SystemSetting::FIELD_KEY],
            [
                SystemSetting::FIELD_VALUE,
                SystemSetting::FIELD_UPDATED_BY_USER_ID,
                SystemSetting::FIELD_UPDATED_AT,
            ],
        );

        $this->transactions->afterCommit(fn (): bool => $this->cache->forget(self::CACHE_PREFIX.$key));
    }


    private function assertKey(string $key): void
    {
        if ($key === '' || mb_strlen($key) > SystemSetting::KEY_MAX_LENGTH) {
            throw new InvalidArgumentException(sprintf('System setting key must contain from 1 to %d characters.', SystemSetting::KEY_MAX_LENGTH));
        }
    }

    private static function isCachedValue(mixed $cached): bool
    {
        if (!is_array($cached) || !array_key_exists(self::CACHED_VALUE, $cached)) {
            return false;
        }

        return $cached[self::CACHED_VALUE] === null || is_array($cached[self::CACHED_VALUE]);
    }
}
