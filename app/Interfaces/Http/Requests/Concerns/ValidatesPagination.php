<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Concerns;

use App\Application\Shared\DTOs\PageRequest;

trait ValidatesPagination
{
    private const string LIMIT = 'limit';
    private const string OFFSET = 'offset';


    public function pagination(): PageRequest
    {
        $validated = $this->validated();

        return new PageRequest(
            limit: (int) ($validated[self::LIMIT] ?? PageRequest::DEFAULT_LIMIT),
            offset: (int) ($validated[self::OFFSET] ?? PageRequest::MIN_OFFSET),
        );
    }


    protected function paginationRules(): array
    {
        return [
            self::LIMIT => ['sometimes', 'integer', 'min:'.PageRequest::MIN_LIMIT, 'max:'.PageRequest::MAX_LIMIT],
            self::OFFSET => ['sometimes', 'integer', 'min:'.PageRequest::MIN_OFFSET],
        ];
    }
}
