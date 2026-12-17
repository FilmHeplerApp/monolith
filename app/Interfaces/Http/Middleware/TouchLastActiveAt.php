<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Middleware;

use App\Domain\Shared\Contracts\ClockContract;
use App\Domain\Users\Repositories\UserRepository;
use App\Interfaces\Http\Auth\CurrentUser;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final readonly class TouchLastActiveAt
{
    public function __construct(
        private Repository     $cache,
        private UserRepository $users,
        private ClockContract  $clock,
    ) {}


    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $user = CurrentUser::find($request);

        if ($user === null) {
            return;
        }

        try {
            if ($this->cache->add('auth:last_active_touch:'.$user->userId, 1, (int) config('auth.last_active_touch_seconds'))) {
                $this->users->touchLastActiveAt($user->userId, $this->clock->now());
            }
        } catch (Throwable $exception) {
            Log::warning('Failed to update user activity.', [
                'user_id' => $user->userId,
                'exception' => $exception::class,
            ]);
        }
    }
}
