<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final readonly class AssignRequestId
{
    public const string HEADER = 'X-Request-Id';
    public const string ATTRIBUTE = 'request_id';


    private const string PATTERN = '/\A[A-Za-z0-9\-]{8,64}\z/';


    public static function idOf(Request $request): string
    {
        $id = $request->attributes->get(self::ATTRIBUTE);

        if (is_string($id)) {
            return $id;
        }

        $id = self::resolve($request);
        $request->attributes->set(self::ATTRIBUTE, $id);

        return $id;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $id = self::idOf($request);
        Log::withContext([self::ATTRIBUTE => $id]);

        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }


    private static function resolve(Request $request): string
    {
        $candidate = $request->headers->get(self::HEADER);

        if (is_string($candidate) && preg_match(self::PATTERN, $candidate) === 1) {
            return $candidate;
        }

        return (string) Str::ulid();
    }
}
