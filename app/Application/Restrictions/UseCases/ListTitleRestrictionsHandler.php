<?php

declare(strict_types=1);

namespace App\Application\Restrictions\UseCases;

use App\Application\Restrictions\Contracts\TitleRestrictionRepositoryContract;
use App\Application\Restrictions\DTOs\TitleRestrictionHistoryEntry;
use App\Domain\Catalog\ValueObjects\Title\TitleUuid;

final readonly class ListTitleRestrictionsHandler
{
    public function __construct(private TitleRestrictionRepositoryContract $titles) {}

    /**
     * @return list<TitleRestrictionHistoryEntry>
     */
    public function handle(TitleUuid $uuid): array
    {
        return $this->titles->history($uuid);
    }
}
