<?php

declare(strict_types=1);

namespace App\Application\Catalog\DTOs;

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
use App\Domain\Catalog\ValueObjects\Title\TitleUuid;

final readonly class TitleData
{
    public function __construct(
        public TitleUuid         $uuid,
        public TitleCanonicalKey $canonicalKey,
        public LocalizedText     $title,
        public ?LocalizedText    $description,
        public ?string           $shortPlotRu,
        public ?Duration         $duration,
        public ?ReleaseYear      $releaseYear,
        public TitleContentType  $type,
        public TitleStatus       $status,
        public ?string           $posterKey,
        public ?string           $posterThumbKey,
        public ?string           $bannerKey,
        public ?string           $posterSourceHash,
        public ?string           $bannerSourceHash,
        public bool              $isIncomplete = false,
        public TitleUpdatedBy    $updatedBy = TitleUpdatedBy::PROCESS,
        public ?TitleFormat      $format = null,
        public ?int              $episodes = null,
        public ?AgeRating        $ageRating = null,
        public bool              $isSexuallyExplicit = false,
        public ?ProviderData     $providerData = null,
    ) {}
}
