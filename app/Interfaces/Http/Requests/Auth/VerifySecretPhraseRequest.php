<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class VerifySecretPhraseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:254'],
            'secret_phrase' => ['required', 'string', 'max:512'],
        ];
    }
}
