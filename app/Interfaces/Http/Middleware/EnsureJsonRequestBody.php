<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class EnsureJsonRequestBody
{
    private const array METHODS_WITHOUT_BODY = ['GET', 'HEAD', 'OPTIONS'];
    private const string MULTIPART = 'multipart/form-data';


    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->acceptsBody($request)) {
            throw new BadRequestHttpException;
        }

        return $next($request);
    }


    private function acceptsBody(Request $request): bool
    {
        if (in_array($request->getMethod(), self::METHODS_WITHOUT_BODY, true)) {
            return true;
        }

        if ($request->isJson()) {
            $content = $request->getContent();

            return $content === '' || json_validate($content);
        }

        if (str_starts_with(strtolower((string) $request->headers->get('Content-Type')), self::MULTIPART)) {
            return true;
        }

        return $request->getContent() === '';
    }
}
