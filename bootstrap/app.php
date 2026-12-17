<?php

use App\Interfaces\Http\Errors\ApiErrorReporting;
use App\Interfaces\Http\Errors\ApiErrorResponder;
use App\Interfaces\Http\Middleware\AssignRequestId;
use App\Interfaces\Http\Middleware\EnsureJsonRequestBody;
use App\Interfaces\Http\Middleware\ForceJsonResponse;
use App\Interfaces\Http\Middleware\SetLocaleFromRequest;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withCommands([
        __DIR__.'/../app/Interfaces/Console/Commands',
    ])
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('media:publish-image-ingestions')
            ->everyMinute()
            ->withoutOverlapping(10)
            ->onOneServer();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->group('api', [
            AssignRequestId::class,
            ForceJsonResponse::class,
            SetLocaleFromRequest::class,
            'throttle:api',
            EnsureJsonRequestBody::class,
            SubstituteBindings::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
        $exceptions->render(
            fn (Throwable $exception, Request $request) => $request->is('api/*')
                ? app(ApiErrorResponder::class)->respond($exception, $request)
                : null,
        );
        $exceptions->dontReportWhen(
            fn (Throwable $exception): bool => ApiErrorReporting::isClientError($exception),
        );
        $exceptions->context(
            fn (): array => ApiErrorReporting::context(),
        );
    })->create();
