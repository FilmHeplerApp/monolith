<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Profile;

use App\Domain\Users\ValueObjects\User\Email;
use App\Interfaces\Http\Requests\Concerns\ValidatesWithDomain;
use Illuminate\Foundation\Http\FormRequest;

final class ChangeMyEmailRequest extends FormRequest
{
    use ValidatesWithDomain;


    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                $this->domainRule(static fn (string $value) => Email::createFromString($value)),
            ],
            'current_password' => ['required', 'string', 'max:1024'],
        ];
    }
}
