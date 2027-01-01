<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Contracts;

use App\Application\Restrictions\DTOs\RestrictionRuleData;
use App\Application\Restrictions\Exceptions\RestrictionRuleNotFoundException;
use DateTimeImmutable;

interface RestrictionRuleRepositoryContract
{
    /**
     * @return list<RestrictionRuleData>
     */
    public function all(): array;

    /**
     * @throws RestrictionRuleNotFoundException
     */
    public function lock(string $code): RestrictionRuleData;

    public function update(
        string            $code,
        bool              $isActive,
        int               $priority,
        int               $actorUserId,
        DateTimeImmutable $at,
    ): void;
}
