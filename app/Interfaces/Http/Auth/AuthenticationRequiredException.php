<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Auth;

use LogicException;

final class AuthenticationRequiredException extends LogicException
{
    public function __construct()
    {
        parent::__construct('Route must be protected by the auth.jwt middleware.');
    }
}
