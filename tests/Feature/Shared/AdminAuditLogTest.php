<?php

declare(strict_types=1);

namespace Tests\Feature\Shared;

use App\Application\Shared\Contracts\AdminAuditLogContract;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Application\Shared\DTOs\AdminAuditEntry;
use App\Application\Shared\Enums\AdminAuditTargetType;
use App\Domain\Shared\Contracts\ClockContract;
use App\Infrastructure\Persistence\Eloquent\Models\Shared\AdminAuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesSharedSchema;
use Tests\Support\FrozenClock;
use Tests\TestCase;

final class AdminAuditLogTest extends TestCase
{
    use CreatesSharedSchema;


    #[Test]
    public function an_entry_recorded_inside_a_transaction_is_stored(): void
    {
        $actorId = $this->createSharedUser();

        app(TransactionRunnerContract::class)->run(fn () => app(AdminAuditLogContract::class)->record($this->entry($actorId)));

        $row = AdminAuditLog::query()->sole();
        self::assertSame($actorId, $row->actor_user_id);
        self::assertSame('title.blocked', $row->action);
        self::assertSame(AdminAuditTargetType::Title, $row->target_type);
        self::assertSame('018fe2f8-0a2e-7a42-b0a7-6f6f5b0f0f13', $row->target_id);
        self::assertSame(['before' => ['blocked' => false], 'after' => ['blocked' => true], 'reason' => 'spam'], $row->payload);
        self::assertSame('203.0.113.10', $row->ip_address);
        self::assertSame('01JD3M7Q8Y2W5V8R6X1C9B4N0T', $row->request_id);
        self::assertSame('2026-11-19 12:00:00', $row->created_at->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function an_entry_is_rolled_back_with_the_failed_transaction(): void
    {
        try {
            app(TransactionRunnerContract::class)->run(function (): void {
                app(AdminAuditLogContract::class)->record($this->entry(null));

                throw new LogicException('The change failed after the audit entry.');
            });
            self::fail('The transaction must fail.');
        } catch (LogicException) {
        }

        self::assertSame(0, AdminAuditLog::query()->count());
    }

    #[Test]
    public function the_database_rejects_an_unknown_target_type(): void
    {
        $this->expectException(QueryException::class);

        DB::table(AdminAuditLog::TABLE_NAME)->insert([
            AdminAuditLog::FIELD_ACTION => 'title.blocked',
            AdminAuditLog::FIELD_TARGET_TYPE => 'titles',
            AdminAuditLog::FIELD_TARGET_ID => '1',
            AdminAuditLog::FIELD_PAYLOAD => '{}',
            AdminAuditLog::FIELD_CREATED_AT => '2026-11-19 12:00:00',
        ]);
    }

    #[Test]
    public function an_entry_with_too_long_fields_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AdminAuditEntry(null, str_repeat('a', AdminAuditEntry::ACTION_MAX_LENGTH + 1), AdminAuditTargetType::Title, '1', []);
    }


    protected function setUp(): void
    {
        parent::setUp();

        $this->createSharedSchema();
        $this->app->instance(ClockContract::class, FrozenClock::at('2026-11-19T12:00:00Z'));
    }


    private function entry(?int $actorId): AdminAuditEntry
    {
        return new AdminAuditEntry(
            actorUserId: $actorId,
            action: 'title.blocked',
            targetType: AdminAuditTargetType::Title,
            targetId: '018fe2f8-0a2e-7a42-b0a7-6f6f5b0f0f13',
            payload: ['before' => ['blocked' => false], 'after' => ['blocked' => true], 'reason' => 'spam'],
            ipAddress: '203.0.113.10',
            requestId: '01JD3M7Q8Y2W5V8R6X1C9B4N0T',
        );
    }
}
