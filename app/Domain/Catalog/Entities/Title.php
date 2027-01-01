<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities;

use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\Enums\Title\TitleContentType;
use App\Domain\Catalog\Enums\Title\TitleFormat;
use App\Domain\Catalog\Enums\Title\TitleStatus;
use App\Domain\Catalog\Enums\Title\TitleUpdatedBy;
use App\Domain\Catalog\ValueObjects\Shared\LocalizedText;
use App\Domain\Catalog\ValueObjects\Title\Duration;
use App\Domain\Catalog\ValueObjects\Title\ProviderData;
use App\Domain\Catalog\ValueObjects\Title\ReleaseYear;
use App\Domain\Catalog\ValueObjects\Title\TitleCanonicalKey;
use App\Domain\Catalog\ValueObjects\Title\TitleRating;
use App\Domain\Catalog\ValueObjects\Title\TitleUuid;
use App\Domain\Shared\ValueObjects\Embedding;
use DateTimeImmutable;

final readonly class Title
{
    /**
     * @param  list<TitleAttribute>  $attributes
     * @param  list<ProviderData>  $providerData
     */
    public function __construct(
        public ?int               $id,
        public TitleUuid          $uuid,
        public TitleCanonicalKey  $canonicalKey,
        public LocalizedText      $title,
        public ?LocalizedText     $description,
        public ?string            $shortPlotRu,
        public ?Duration          $duration,
        public ?ReleaseYear       $releaseYear,
        public TitleContentType   $type,
        public TitleStatus        $status,
        public ?string            $posterKey,
        public ?string            $posterThumbKey,
        public ?string            $bannerKey,
        public ?string            $posterSourceHash,
        public ?string            $bannerSourceHash,
        public TitleRating        $rating,
        public ?Embedding         $embedding,
        public bool               $isIncomplete,
        public TitleUpdatedBy     $updatedBy,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
        public array              $attributes = [],
        public ?TitleFormat       $format = null,
        public ?int               $episodes = null,
        public ?AgeRating         $ageRating = null,
        public bool               $isSexuallyExplicit = false,
        public array              $providerData = [],
    ) {}
}
