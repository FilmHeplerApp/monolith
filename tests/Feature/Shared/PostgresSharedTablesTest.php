<?php

declare(strict_types=1);

namespace Tests\Feature\Shared;

use App\Application\Shared\Contracts\AdminAuditLogContract;
use App\Application\Shared\Contracts\SystemSettingsContract;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Application\Shared\DTOs\AdminAuditEntry;
use App\Application\Shared\Enums\AdminAuditTargetType;
use App\Domain\Shared\Contracts\ClockContract;
use App\Infrastructure\Persistence\Eloquent\Models\Shared\AdminAuditLog;
use App\Infrastructure\Persistence\Eloquent\Models\Shared\SystemSetting;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesSharedSchema;
use Tests\Support\FrozenClock;
use Tests\Support\UsesIsolatedPostgresSchema;
use Tests\TestCase;

#[Group('pgsql')]
final class PostgresSharedTablesTest extends TestCase
{
    use CreatesSharedSchema;
    use UsesIsolatedPostgresSchema;


    #[Test]
    public function json_values_are_stored_in_jsonb_columns(): void
    {
        self::assertSame('jsonb', $this->columnType(SystemSetting::TABLE_NAME, SystemSetting::FIELD_VALUE));
        self::assertSame('jsonb', $this->columnType(AdminAuditLog::TABLE_NAME, AdminAuditLog::FIELD_PAYLOAD));
    }

    #[Test]
    public function a_setting_is_written_and_read_on_postgresql(): void
    {
        $actorId = $this->createSharedUser();
        $settings = app(SystemSettingsContract::class);

        $settings->put('recommendations.weights', ['genre' => 0.4, 'nested' => ['flag' => true]], $actorId);
        $settings->put('recommendations.weights', ['genre' => 0.5], $actorId);

        self::assertSame(['genre' => 0.5], $settings->get('recommendations.weights'));
        self::assertSame(
            '0.5',
            (string) DB::table(SystemSetting::TABLE_NAME)->selectRaw("value->>'genre' as genre")->value('genre'),
        );
    }

    #[Test]
    public function audit_indexes_are_ordered_by_newest_first(): void
    {
        foreach (['admin_audit_logs_target_index', 'admin_audit_logs_actor_index'] as $index) {
            $definition = (string) DB::selectOne(
                'select indexdef from pg_indexes where schemaname = current_schema() and indexname = ?',
                [$index],
            )?->indexdef;

            self::assertStringContainsString('created_at DESC, id DESC', $definition);
        }
    }

    #[Test]
    public function the_target_type_is_limited_by_a_check_constraint(): void
    {
        $constraint = (string) DB::selectOne(
            "select pg_get_constraintdef(oid) as definition from pg_constraint where conname = 'admin_audit_logs_target_type_check'",
        )?->definition;

        foreach (AdminAuditTargetType::cases() as $type) {
            self::assertStringContainsString("'".$type->value."'", $constraint);
        }
    }

    #[Test]
    public function an_audit_entry_is_rolled_back_with_the_transaction_on_postgresql(): void
    {
        try {
            app(TransactionRunnerContract::class)->run(function (): void {
                app(AdminAuditLogContract::class)->record(new AdminAuditEntry(null, 'user.role_changed', AdminAuditTargetType::User, '7', ['after' => ['role' => 'admin']]));

                throw new LogicException('Rollback.');
            });
        } catch (LogicException) {
        }

        self::assertSame(0, AdminAuditLog::query()->count());
    }


    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            self::markTestSkipped('This test requires PostgreSQL.');
        }

        $this->createSharedSchema();
        $this->app->instance(ClockContract::class, FrozenClock::at('2026-11-19T12:00:00Z'));
    }


    private function columnType(string $table, string $column): string
    {
        return (string) DB::selectOne(
            'select data_type from information_schema.columns where table_schema = current_schema() and table_name = ? and column_name = ?',
            [$table, $column],
        )?->data_type;
    }
}
