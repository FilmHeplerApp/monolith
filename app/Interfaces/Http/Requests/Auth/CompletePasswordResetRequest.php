<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Auth;

use App\Domain\Users\Services\PasswordPolicy;
use App\Interfaces\Http\Requests\Concerns\ValidatesWithDomain;
use Illuminate\Foundation\Http\FormRequest;

final class CompletePasswordResetRequest extends FormRequest
{
    use ValidatesWithDomain;


    public function rules(): array
    {
        return [
            'reset_token' => ['required', 'string', 'max:128'],
            'password' => [
                'required',
                'string',
                'confirmed',
                $this->domainRule(static fn (string $value) => new PasswordPolicy()->assertAllowed($value)),
            ],
        ];
    }
}
