<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

use DateTimeImmutable;

final readonly class SessionView
{
    public function __construct(
        public string            $id,
        public ?string           $deviceName,
        public ?string           $platform,
        public ?string           $appVersion,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $lastUsedAt,
        public bool              $isCurrent = false,
    ) {}


    public function markCurrent(string $currentSessionId): self
    {
        return new self(...[...get_object_vars($this), 'isCurrent' => $this->id === $currentSessionId]);
    }
}
