<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Auth;

use App\Application\Auth\DTOs\AuthenticatedUser;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

final class CurrentUser
{
    /**
     * @throws AuthenticationException
     */
    public static function from(Request $request): AuthenticatedUser
    {
        $user = $request->attributes->get(AuthenticatedUser::class);

        if (!$user instanceof AuthenticatedUser) {
            throw new AuthenticationException;
        }

        return $user;
    }

    public static function find(Request $request): ?AuthenticatedUser
    {
        $user = $request->attributes->get(AuthenticatedUser::class);

        return $user instanceof AuthenticatedUser ? $user : null;
    }
}
