<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Enums;

enum DenialReason: string
{
    case TITLE_BLOCKED = 'title_blocked';
    case AGE_RESTRICTED = 'age_restricted';
    case EXPLICIT_CONTENT_HIDDEN = 'explicit_content_hidden';
}
