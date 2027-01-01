<?php

declare(strict_types=1);

namespace App\Domain\Import\DTOs;

use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\Enums\Title\TitleContentType;
use App\Domain\Catalog\Enums\Title\TitleFormat;
use App\Domain\Catalog\Enums\Title\TitleStatus;
use App\Domain\Catalog\ValueObjects\Shared\LocalizedText;
use DateTimeImmutable;

final readonly class TitleCandidate
{
    public function __construct(
        public string             $source,
        public string             $externalId,
        public ?LocalizedText     $title,
        public ?LocalizedText     $description,
        public TitleContentType   $type,
        public TitleStatus        $status,
        public ?int               $releaseYear,
        public ?float             $providerScore,
        public ?int               $providerScoreCount,
        public ?int               $durationMinutes,
        public ?string            $posterUrl,
        public ?string            $bannerUrl,
        /** @var list<CandidateAttribute> */
        public array              $attributes = [],
        public ?TitleFormat       $format = null,
        public ?int               $episodes = null,
        public ?AgeRating         $ageRating = null,
        public bool               $isSexuallyExplicit = false,
        public ?DateTimeImmutable $providerUpdatedAt = null,
    ) {}
}
