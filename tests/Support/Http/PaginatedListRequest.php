<?php

declare(strict_types=1);

namespace Tests\Support\Http;

use App\Interfaces\Http\Requests\Concerns\ValidatesPagination;
use Illuminate\Foundation\Http\FormRequest;

final class PaginatedListRequest extends FormRequest
{
    use ValidatesPagination;


    public function rules(): array
    {
        return [
            ...$this->paginationRules(),
            'sort' => ['sometimes', 'string', 'in:name_asc,name_desc'],
            'email' => ['sometimes', 'email'],
        ];
    }
}
