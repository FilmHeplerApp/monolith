<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Exceptions;

use RuntimeException;

final class RestrictionRulePriorityNotAllowedException extends RuntimeException
{
    public function __construct(string $code, int $priority)
    {
        parent::__construct(sprintf('Restriction rule "%s" cannot have priority %d: blocked titles must be checked first.', $code, $priority));
    }
}
