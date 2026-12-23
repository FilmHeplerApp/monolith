<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class LogoutAllRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'include_current' => ['sometimes', 'in:true,false,1,0'],
        ];
    }

    public function includeCurrent(): bool
    {
        return $this->boolean('include_current');
    }


    protected function prepareForValidation(): void
    {
        $includeCurrent = $this->input('include_current');

        if (is_bool($includeCurrent)) {
            $this->merge(['include_current' => $includeCurrent ? 'true' : 'false']);
        }
    }
}
