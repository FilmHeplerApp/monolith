<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Auth;

use App\Interfaces\Http\Requests\Concerns\ValidatesDevice;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    use ValidatesDevice;


    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:1024'],
            ...$this->deviceRules(),
        ];
    }
}
