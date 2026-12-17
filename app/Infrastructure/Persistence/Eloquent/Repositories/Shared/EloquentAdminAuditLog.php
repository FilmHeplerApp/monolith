<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories\Shared;

use App\Application\Shared\Contracts\AdminAuditLogContract;
use App\Application\Shared\DTOs\AdminAuditEntry;
use App\Domain\Shared\Contracts\ClockContract;
use App\Infrastructure\Persistence\Eloquent\Models\Shared\AdminAuditLog;

final readonly class EloquentAdminAuditLog implements AdminAuditLogContract
{
    public function __construct(private ClockContract $clock) {}

    public function record(AdminAuditEntry $entry): void
    {
        AdminAuditLog::query()->create([
            AdminAuditLog::FIELD_ACTOR_USER_ID => $entry->actorUserId,
            AdminAuditLog::FIELD_ACTION => $entry->action,
            AdminAuditLog::FIELD_TARGET_TYPE => $entry->targetType->value,
            AdminAuditLog::FIELD_TARGET_ID => $entry->targetId,
            AdminAuditLog::FIELD_PAYLOAD => $entry->payload,
            AdminAuditLog::FIELD_IP_ADDRESS => $entry->ipAddress,
            AdminAuditLog::FIELD_REQUEST_ID => $entry->requestId,
            AdminAuditLog::FIELD_CREATED_AT => $this->clock->now(),
        ]);
    }
}
