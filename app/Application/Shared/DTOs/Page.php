<?php

declare(strict_types=1);

namespace App\Application\Shared\DTOs;

use InvalidArgumentException;

final readonly class Page
{
    public function __construct(
        public array       $items,
        public ?int        $total,
        public PageRequest $request,
    ) {
        if (!array_is_list($items)) {
            throw new InvalidArgumentException('Page items must be a list.');
        }

        if ($total !== null && $total < 0) {
            throw new InvalidArgumentException('Page total must not be negative.');
        }
    }
}
