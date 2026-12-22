<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class RefreshTokenRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'refresh_token' => ['required', 'string', 'max:512'],
        ];
    }

    public function refreshToken(): string
    {
        return (string) $this->validated('refresh_token');
    }
}
