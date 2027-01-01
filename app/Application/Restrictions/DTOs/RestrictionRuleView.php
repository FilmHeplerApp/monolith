<?php

declare(strict_types=1);

namespace App\Application\Restrictions\DTOs;

final readonly class RestrictionRuleView
{
    public function __construct(
        public string  $code,
        public string  $name,
        public ?string $description,
        public bool    $isActive,
        public int     $priority,
        public bool    $hasHandler,
    ) {}
}
