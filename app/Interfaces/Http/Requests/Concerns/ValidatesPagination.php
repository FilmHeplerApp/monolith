<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Concerns;

use App\Application\Shared\DTOs\PageRequest;

trait ValidatesPagination
{
    public function pagination(): PageRequest
    {
        return new PageRequest(
            limit: (int) $this->query('limit', (string) $this->defaultPageLimit()),
            offset: (int) $this->query('offset', '0'),
        );
    }


    protected function paginationRules(): array
    {
        return [
            'limit' => ['sometimes', 'integer', 'min:'.PageRequest::MIN_LIMIT, 'max:'.$this->maxPageLimit()],
            'offset' => ['sometimes', 'integer', 'min:0'],
        ];
    }


    private function defaultPageLimit(): int
    {
        return min((int) config('api.pagination.default_limit'), $this->maxPageLimit());
    }

    private function maxPageLimit(): int
    {
        return min((int) config('api.pagination.max_limit'), PageRequest::MAX_LIMIT);
    }
}
