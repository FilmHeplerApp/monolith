<?php

declare(strict_types=1);

namespace App\Application\Restrictions\DTOs;

use App\Domain\Restrictions\Contracts\RestrictionRuleContract;

final readonly class ActiveRestrictionRules
{
    /**
     * @param  list<RestrictionRuleContract>  $rules
     */
    public function __construct(public array $rules) {}
}
