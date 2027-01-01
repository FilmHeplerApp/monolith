<?php

declare(strict_types=1);

namespace App\Application\Restrictions\DTOs;

final readonly class RestrictionRuleState
{
    public function __construct(
        public string $code,
        public bool   $isActive,
        public int    $priority,
    ) {}
}
