<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Support;

use Illuminate\Http\Request;

final class AuthenticatedUserId
{
    public static function of(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        if (is_int($id)) {
            return $id;
        }

        return is_string($id) && ctype_digit($id) ? (int) $id : null;
    }
}
