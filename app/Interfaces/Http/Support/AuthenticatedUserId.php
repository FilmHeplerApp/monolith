<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Support;

use Illuminate\Http\Request;
use Throwable;

final class AuthenticatedUserId
{
    public static function of(Request $request): ?int
    {
        try {
            $id = $request->user()?->getAuthIdentifier();
        } catch (Throwable) {
            return null;
        }

        if (is_int($id)) {
            return $id;
        }

        return is_string($id) && ctype_digit($id) ? (int) $id : null;
    }
}
