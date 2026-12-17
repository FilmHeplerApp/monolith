<?php

declare(strict_types=1);

namespace App\Application\Shared\DTOs;

use InvalidArgumentException;

final readonly class PageRequest
{
    public const int MIN_LIMIT = 1;
    public const int MAX_LIMIT = 100;
    public const int DEFAULT_LIMIT = 20;
    public const int MIN_OFFSET = 0;


    public function __construct(
        public int $limit,
        public int $offset,
    ) {
        if ($limit < self::MIN_LIMIT || $limit > self::MAX_LIMIT) {
            throw new InvalidArgumentException(sprintf('Page limit must be between %d and %d.', self::MIN_LIMIT, self::MAX_LIMIT));
        }

        if ($offset < self::MIN_OFFSET) {
            throw new InvalidArgumentException('Page offset must not be negative.');
        }
    }
}
