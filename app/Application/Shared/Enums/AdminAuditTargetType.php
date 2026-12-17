<?php

declare(strict_types=1);

namespace App\Application\Shared\Enums;

enum AdminAuditTargetType: string
{
    case User = 'user';
    case Title = 'title';
    case SystemSetting = 'system_setting';
    case Subscription = 'subscription';
    case ImportRun = 'import_run';
}
