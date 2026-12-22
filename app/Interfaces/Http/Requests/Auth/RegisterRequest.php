<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Auth;

use App\Application\Auth\DTOs\RegisterUserCommand;
use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Policies\NicknamePolicy;
use App\Domain\Users\Policies\PasswordPolicy;
use App\Domain\Users\ValueObjects\User\Email;
use App\Domain\Users\ValueObjects\User\Nickname;
use App\Interfaces\Http\Requests\Concerns\ValidatesDevice;
use App\Interfaces\Http\Requests\Concerns\ValidatesWithDomain;
use App\Interfaces\Http\Support\RequestLocale;
use DateTimeImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class RegisterRequest extends FormRequest
{
    use ValidatesDevice;
    use ValidatesWithDomain;


    public function rules(): array
    {
        return [
            'nickname' => [
                'required',
                'string',
                $this->domainRule(static fn (string $value) => new NicknamePolicy()->assertAllowed(Nickname::createFromString($value))),
            ],
            'email' => [
                'required',
                'string',
                $this->domainRule(static fn (string $value) => Email::createFromString($value)),
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                $this->domainRule(static fn (string $value) => new PasswordPolicy()->assertAllowed($value)),
            ],
            'birthday' => ['required', 'string', 'date_format:Y-m-d'],
            ...$this->deviceRules(),
        ];
    }

    public function command(): RegisterUserCommand
    {
        return new RegisterUserCommand(
            nickname: (string) $this->validated('nickname'),
            email: (string) $this->validated('email'),
            password: (string) $this->validated('password'),
            birthday: new DateTimeImmutable((string) $this->validated('birthday')),
            device: $this->device(),
            language: Language::tryFrom((string) $this->attributes->get(RequestLocale::ATTRIBUTE)) ?? Language::RU,
        );
    }
}
