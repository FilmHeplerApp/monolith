<?php

declare(strict_types=1);

namespace App\Application\Shared\Contracts;

use App\Application\Shared\DTOs\AdminAuditEntry;

interface AdminAuditLogContract
{
    public function record(AdminAuditEntry $entry): void;
}
