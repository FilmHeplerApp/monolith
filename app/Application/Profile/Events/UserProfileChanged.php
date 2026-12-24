<?php

declare(strict_types=1);

namespace App\Application\Profile\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class UserProfileChanged
{
    use Dispatchable;


    public function __construct(public int $userId) {}
}
