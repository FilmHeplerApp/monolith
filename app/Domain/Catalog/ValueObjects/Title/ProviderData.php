<?php

declare(strict_types=1);

namespace App\Domain\Catalog\ValueObjects\Title;

use App\Domain\Catalog\Exceptions\InvalidCatalogValueException;
use DateTimeImmutable;

final readonly class ProviderData
{
    public const float MIN_SCORE = 0.0;
    public const float MAX_SCORE = 10.0;


    public static function create(
        string             $source,
        ?float             $score,
        ?int               $numberOfRatings,
        ?DateTimeImmutable $updatedAt,
    ): self {
        if (trim($source) === '') {
            throw InvalidCatalogValueException::emptyProviderSource();
        }

        if ($score !== null && !($score >= self::MIN_SCORE && $score <= self::MAX_SCORE)) {
            throw InvalidCatalogValueException::ratingOutOfRange($score);
        }

        if ($numberOfRatings !== null && $numberOfRatings < 0) {
            throw InvalidCatalogValueException::negativeRatingCount($numberOfRatings);
        }

        return new self($source, $score, $numberOfRatings, $updatedAt);
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getScore(): ?float
    {
        return $this->score;
    }

    public function getNumberOfRatings(): ?int
    {
        return $this->numberOfRatings;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }


    private function __construct(
        private string             $source,
        private ?float             $score,
        private ?int               $numberOfRatings,
        private ?DateTimeImmutable $updatedAt,
    ) {}
}
