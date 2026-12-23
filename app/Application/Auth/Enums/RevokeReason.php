<?php

declare(strict_types=1);

namespace App\Application\Auth\Enums;

enum RevokeReason: string
{
    case LOGOUT = 'logout';
    case LOGOUT_ALL = 'logout_all';
    case PASSWORD_CHANGED = 'password_changed';
    case ACCOUNT_UNAVAILABLE = 'account_unavailable';
    case ADMIN = 'admin';
}
