<?php

declare(strict_types=1);

namespace App\Application\Profile\DTOs;

use App\Domain\Users\Entities\User;

final readonly class UserUpdate
{
    public function __construct(
        public User $before,
        public User $after,
    ) {}

    public function isChanged(): bool
    {
        return $this->before !== $this->after;
    }
}
