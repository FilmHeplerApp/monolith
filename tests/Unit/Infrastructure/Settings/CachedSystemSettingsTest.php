<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Settings;

use App\Infrastructure\Persistence\Eloquent\Models\Shared\SystemSetting;
use App\Infrastructure\Settings\CachedSystemSettings;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesSharedSchema;
use Tests\Support\FrozenClock;
use Tests\Support\ImmediateTransactionRunner;
use Tests\TestCase;

final class CachedSystemSettingsTest extends TestCase
{
    use CreatesSharedSchema;


    private const string KEY = 'recommendations.weights';


    private Repository $cache;
    private ImmediateTransactionRunner $transactions;
    private CachedSystemSettings $settings;


    #[Test]
    public function a_cache_miss_reads_the_database_once(): void
    {
        $this->insertRow(['weight' => 1]);
        DB::enableQueryLog();

        self::assertSame(['weight' => 1], $this->settings->get(self::KEY));
        self::assertSame(['weight' => 1], $this->settings->get(self::KEY));

        self::assertCount(1, DB::getQueryLog());
        self::assertSame(['value' => ['weight' => 1]], $this->cache->get(CachedSystemSettings::CACHE_PREFIX.self::KEY));
    }

    #[Test]
    public function a_missing_setting_is_cached_as_absent(): void
    {
        DB::enableQueryLog();

        self::assertNull($this->settings->get(self::KEY));
        self::assertNull($this->settings->get(self::KEY));

        self::assertCount(1, DB::getQueryLog());
    }

    #[Test]
    public function a_malformed_cache_entry_is_treated_as_a_miss(): void
    {
        $this->insertRow(['weight' => 1]);
        $this->cache->put(CachedSystemSettings::CACHE_PREFIX.self::KEY, ['value' => 'broken'], 300);

        self::assertSame(['weight' => 1], $this->settings->get(self::KEY));
        self::assertSame(['value' => ['weight' => 1]], $this->cache->get(CachedSystemSettings::CACHE_PREFIX.self::KEY));
    }

    #[Test]
    public function the_cache_is_dropped_only_after_commit(): void
    {
        $this->settings->get(self::KEY);

        $this->transactions->run(function (): void {
            $this->settings->put(self::KEY, ['weight' => 2], null);

            self::assertTrue($this->cache->has(CachedSystemSettings::CACHE_PREFIX.self::KEY));
            self::assertNull($this->settings->get(self::KEY));
        });

        self::assertFalse($this->cache->has(CachedSystemSettings::CACHE_PREFIX.self::KEY));
        self::assertSame(['weight' => 2], $this->settings->get(self::KEY));
    }

    #[Test]
    public function the_cache_is_kept_when_the_transaction_fails(): void
    {
        $this->settings->get(self::KEY);

        try {
            $this->transactions->run(function (): void {
                $this->settings->put(self::KEY, ['weight' => 2], null);

                throw new LogicException('Rollback.');
            });
        } catch (LogicException) {
        }

        self::assertTrue($this->cache->has(CachedSystemSettings::CACHE_PREFIX.self::KEY));
    }

    #[Test]
    public function a_put_outside_a_transaction_drops_the_cache_at_once(): void
    {
        $this->settings->get(self::KEY);

        $this->settings->put(self::KEY, ['weight' => 3], null);

        self::assertFalse($this->cache->has(CachedSystemSettings::CACHE_PREFIX.self::KEY));
        self::assertSame(['weight' => 3], $this->settings->get(self::KEY));
    }

    #[Test]
    public function an_invalid_key_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->settings->get(str_repeat('k', SystemSetting::KEY_MAX_LENGTH + 1));
    }


    protected function setUp(): void
    {
        parent::setUp();

        $this->createSharedSchema();
        $this->cache = new Repository(new ArrayStore);
        $this->transactions = new ImmediateTransactionRunner;
        $this->settings = new CachedSystemSettings($this->cache, $this->transactions, FrozenClock::at('2026-11-19T12:00:00Z'), 300);
    }


    private function insertRow(array $value): void
    {
        DB::table(SystemSetting::TABLE_NAME)->insert([
            SystemSetting::FIELD_KEY => self::KEY,
            SystemSetting::FIELD_VALUE => json_encode($value),
            SystemSetting::FIELD_UPDATED_AT => '2026-11-19 12:00:00',
        ]);
    }
}
