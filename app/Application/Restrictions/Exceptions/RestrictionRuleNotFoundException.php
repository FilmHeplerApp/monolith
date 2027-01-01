<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Exceptions;

use RuntimeException;

final class RestrictionRuleNotFoundException extends RuntimeException
{
    public function __construct(string $code)
    {
        parent::__construct(sprintf('Restriction rule "%s" was not found.', $code));
    }
}
