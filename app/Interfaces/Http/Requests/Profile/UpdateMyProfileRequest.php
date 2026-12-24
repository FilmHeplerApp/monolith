<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Profile;

use App\Domain\Users\ValueObjects\User\Nickname;
use App\Interfaces\Http\Requests\Concerns\ValidatesWithDomain;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateMyProfileRequest extends FormRequest
{
    use ValidatesWithDomain;


    public function rules(): array
    {
        return [
            'nickname' => [
                'required',
                'string',
                $this->domainRule(static fn (string $value) => Nickname::createFromString($value)),
            ],
        ];
    }

    public function nickname(): string
    {
        return $this->validated('nickname');
    }
}
