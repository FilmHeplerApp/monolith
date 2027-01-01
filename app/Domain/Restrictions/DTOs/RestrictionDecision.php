<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\DTOs;

use App\Domain\Restrictions\Enums\DenialReason;

final readonly class RestrictionDecision
{
    public static function allow(): self
    {
        return new self(null, []);
    }

    public static function deny(DenialReason $reason, array $details = []): self
    {
        return new self($reason, $details);
    }

    public function isAllowed(): bool
    {
        return $this->reason === null;
    }


    private function __construct(
        public ?DenialReason $reason,
        public array         $details,
    ) {}
}
