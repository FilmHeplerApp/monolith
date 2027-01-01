<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Exceptions;

use App\Application\Restrictions\Enums\TitleRestrictionAction;
use RuntimeException;

final class RestrictionNotActiveException extends RuntimeException
{
    public function __construct(TitleRestrictionAction $action)
    {
        parent::__construct(sprintf('The title has no active restriction for the action "%s".', $action->value));
    }
}
