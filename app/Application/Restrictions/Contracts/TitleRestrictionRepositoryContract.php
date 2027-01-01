<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Contracts;

use App\Application\Catalog\Exceptions\TitleNotFoundException;
use App\Application\Restrictions\DTOs\RestrictedTitle;
use App\Application\Restrictions\DTOs\TitleRestrictionHistoryEntry;
use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\ValueObjects\Title\TitleUuid;
use App\Domain\Restrictions\Title\DTOs\TitleSubject;

interface TitleRestrictionRepositoryContract
{
    public function findSubject(int $titleId): ?TitleSubject;

    /**
     * @throws TitleNotFoundException
     */
    public function lockTitle(TitleUuid $uuid): RestrictedTitle;

    public function setBlocked(int $titleId, bool $isBlocked): void;

    public function setAdminAgeRating(int $titleId, ?AgeRating $ageRating): void;

    /**
     * @return list<TitleRestrictionHistoryEntry>
     *
     * @throws TitleNotFoundException
     */
    public function history(TitleUuid $uuid): array;
}
