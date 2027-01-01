<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Exceptions;

use App\Domain\Restrictions\Enums\DenialReason;
use RuntimeException;

final class TitleAccessDeniedException extends RuntimeException
{
    public function __construct(
        public readonly DenialReason $reason,
        public readonly array        $details,
    ) {
        parent::__construct(sprintf('Access to the title is denied: %s.', $reason->value));
    }
}
