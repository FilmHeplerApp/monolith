<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Contracts;

use App\Application\Restrictions\DTOs\RestrictionRuleState;

interface RestrictionRuleStateRepositoryContract
{
    /**
     * @return list<RestrictionRuleState>
     */
    public function all(): array;

    public function forget(): void;
}
