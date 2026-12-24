<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Profile;

use App\Domain\Users\Policies\PasswordPolicy;
use App\Interfaces\Http\Requests\Concerns\ValidatesWithDomain;
use Illuminate\Foundation\Http\FormRequest;

final class ChangeMyPasswordRequest extends FormRequest
{
    use ValidatesWithDomain;


    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:1024'],
            'password' => [
                'required',
                'string',
                'confirmed',
                $this->domainRule(static fn (string $value) => new PasswordPolicy()->assertAllowed($value)),
            ],
        ];
    }
}
