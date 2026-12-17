<?php

use App\Interfaces\Http\Middleware\AuthenticateWithJwt;
use App\Interfaces\Http\Middleware\RequireRole;
use App\Interfaces\Http\Middleware\TouchLastActiveAt;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Interfaces/Console/Commands',
    ])
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('media:publish-image-ingestions')
            ->everyMinute()
            ->withoutOverlapping(10)
            ->onOneServer();
        $schedule->command('auth:prune-sessions')
            ->dailyAt('04:30')
            ->timezone('UTC')
            ->onOneServer();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->group('user', [
            AuthenticateWithJwt::ALIAS,
            TouchLastActiveAt::class,
        ]);
        $middleware->group('admin', [
            AuthenticateWithJwt::ALIAS,
            RequireRole::ALIAS.':admin,moderator',
        ]);
        $middleware->alias([
            AuthenticateWithJwt::ALIAS => AuthenticateWithJwt::class,
            RequireRole::ALIAS => RequireRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
