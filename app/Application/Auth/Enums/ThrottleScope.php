<?php

declare(strict_types=1);

namespace App\Application\Auth\Enums;

enum ThrottleScope: string
{
    case LOGIN = 'login';
    case PASSWORD_RESET = 'reset';
}
