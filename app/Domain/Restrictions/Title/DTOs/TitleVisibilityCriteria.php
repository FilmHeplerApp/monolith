<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Title\DTOs;

final readonly class TitleVisibilityCriteria
{
    public static function permissive(): self
    {
        return new self(
            excludeBlocked: false,
            maxAgeRating: null,
            excludeUnknownAgeRating: false,
            excludeSexuallyExplicitContent: false,
        );
    }

    public function withExcludeBlocked(): self
    {
        return new self(true, $this->maxAgeRating, $this->excludeUnknownAgeRating, $this->excludeSexuallyExplicitContent);
    }

    public function withMaxAgeRating(int $maxAgeRating): self
    {
        return new self(
            $this->excludeBlocked,
            $this->maxAgeRating === null ? $maxAgeRating : min($this->maxAgeRating, $maxAgeRating),
            $this->excludeUnknownAgeRating,
            $this->excludeSexuallyExplicitContent,
        );
    }

    public function withExcludeUnknownAgeRating(): self
    {
        return new self($this->excludeBlocked, $this->maxAgeRating, true, $this->excludeSexuallyExplicitContent);
    }

    public function withExcludeSexuallyExplicitContent(): self
    {
        return new self($this->excludeBlocked, $this->maxAgeRating, $this->excludeUnknownAgeRating, true);
    }


    private function __construct(
        public bool $excludeBlocked,
        public ?int $maxAgeRating,
        public bool $excludeUnknownAgeRating,
        public bool $excludeSexuallyExplicitContent,
    ) {}
}
