<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Title\Contracts;

use App\Domain\Restrictions\Contracts\RestrictionRuleContract;
use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Restrictions\Title\DTOs\TitleVisibilityCriteria;

interface TitleRestrictionRuleContract extends RestrictionRuleContract
{
    public function contributeCriteria(Viewer $viewer, TitleVisibilityCriteria $criteria): TitleVisibilityCriteria;
}
