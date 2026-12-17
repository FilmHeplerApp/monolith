<?php

declare(strict_types=1);

namespace App\Application\Auth\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class UserLoggedOut
{
    use Dispatchable;


    public function __construct(
        public int    $userId,
        public string $sessionId,
    ) {}
}
