<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Middleware;

use App\Interfaces\Http\Auth\CurrentUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final readonly class RequireRole
{
    public const string ALIAS = 'role';


    public function handle(
        Request $request,
        Closure $next,
        string  ...$roles,
    ): Response {
        if (!in_array(CurrentUser::from($request)->role->value, $roles, true)) {
            throw new AccessDeniedHttpException;
        }

        return $next($request);
    }
}
