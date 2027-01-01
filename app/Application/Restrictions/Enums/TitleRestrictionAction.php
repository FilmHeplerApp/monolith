<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Enums;

enum TitleRestrictionAction: string
{
    case BLOCKED = 'title.blocked';
    case UNBLOCKED = 'title.unblocked';
    case AGE_RESTRICTED = 'title.age_restricted';
    case AGE_RESTRICTION_REMOVED = 'title.age_restriction_removed';
}
