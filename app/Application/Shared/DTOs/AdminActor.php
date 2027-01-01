<?php

declare(strict_types=1);

namespace App\Application\Shared\DTOs;

use App\Application\Shared\Enums\AdminAuditTargetType;

final readonly class AdminActor
{
    public function __construct(
        public int     $userId,
        public ?string $ipAddress = null,
        public ?string $requestId = null,
    ) {}

    public function auditEntry(
        string               $action,
        AdminAuditTargetType $targetType,
        string               $targetId,
        array                $payload,
    ): AdminAuditEntry {
        return new AdminAuditEntry(
            actorUserId: $this->userId,
            action: $action,
            targetType: $targetType,
            targetId: $targetId,
            payload: $payload,
            ipAddress: $this->ipAddress,
            requestId: $this->requestId,
        );
    }
}
