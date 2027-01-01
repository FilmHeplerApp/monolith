<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Exceptions;

use RuntimeException;

final class RestrictionConfirmationRequiredException extends RuntimeException
{
    public function __construct(string $code)
    {
        parent::__construct(sprintf('Disabling the restriction rule "%s" must be confirmed.', $code));
    }
}
