<?php

declare(strict_types=1);

namespace App\Application\Auth\Events;

use DateTimeImmutable;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class UserLoggedInFromNewDevice
{
    use Dispatchable;


    public function __construct(
        public int               $userId,
        public string            $sessionId,
        public ?string           $deviceName,
        public string            $platform,
        public DateTimeImmutable $occurredAt,
    ) {}
}
