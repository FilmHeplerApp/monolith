<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Title\Services;

use App\Domain\Restrictions\Contracts\RestrictionRuleContract;
use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Restrictions\Title\Contracts\TitleRestrictionRuleContract;
use App\Domain\Restrictions\Title\DTOs\TitleVisibilityCriteria;

final readonly class TitleVisibilityCriteriaBuilder
{
    /**
     * @param  list<RestrictionRuleContract>  $rules
     */
    public function __construct(private array $rules) {}

    public function build(Viewer $viewer): TitleVisibilityCriteria
    {
        $criteria = TitleVisibilityCriteria::permissive();

        foreach ($this->rules as $rule) {
            if ($rule instanceof TitleRestrictionRuleContract) {
                $criteria = $rule->contributeCriteria($viewer, $criteria);
            }
        }

        return $criteria;
    }
}
