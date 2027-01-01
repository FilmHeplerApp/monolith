<?php

declare(strict_types=1);

namespace App\Application\Restrictions\DTOs;

use App\Application\Restrictions\Enums\TitleRestrictionAction;
use App\Domain\Catalog\Enums\Title\AgeRating;
use DateTimeImmutable;

final readonly class TitleRestrictionHistoryEntry
{
    public function __construct(
        public int                    $id,
        public TitleRestrictionAction $action,
        public ?AgeRating             $minAge,
        public string                 $reason,
        public ?int                   $actorUserId,
        public DateTimeImmutable      $createdAt,
    ) {}
}
