<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources;

use App\Application\Shared\DTOs\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use InvalidArgumentException;

final class PaginatedCollection extends ResourceCollection
{
    private readonly Page $page;


    public function __construct(Page $page, string $resourceClass)
    {
        if (!is_a($resourceClass, JsonResource::class, true)) {
            throw new InvalidArgumentException('Paginated items must be wrapped by a JSON resource class.');
        }

        $this->page = $page;
        $this->collects = $resourceClass;

        parent::__construct($page->items);
    }

    public function with(Request $request): array
    {
        $meta = [
            'limit' => $this->page->request->limit,
            'offset' => $this->page->request->offset,
        ];

        if ($this->page->total !== null) {
            $meta['total'] = $this->page->total;
        }

        return ['meta' => $meta];
    }
}
