<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Middleware;

use App\Interfaces\Http\Support\RequestLocale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class SetLocaleFromRequest
{
    public function __construct(private RequestLocale $locale) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->locale->apply($request);

        return $next($request);
    }
}
