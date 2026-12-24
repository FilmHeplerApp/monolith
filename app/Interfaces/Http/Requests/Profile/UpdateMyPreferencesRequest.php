<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Profile;

use App\Application\Profile\DTOs\UpdatePreferencesCommand;
use App\Domain\Users\Enums\UserPreference\InterfaceType;
use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Enums\UserPreference\Theme;
use App\Domain\Users\ValueObjects\UserPreference\Timezone;
use App\Interfaces\Http\Auth\CurrentUser;
use App\Interfaces\Http\Requests\Concerns\ValidatesWithDomain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMyPreferencesRequest extends FormRequest
{
    use ValidatesWithDomain;


    private const array FIELDS = ['timezone', 'theme', 'language', 'interface_type'];


    public function rules(): array
    {
        return [
            'timezone' => [
                self::requiredWithoutOthers('timezone'),
                'string',
                $this->domainRule(static fn (string $value) => Timezone::createFromString($value)),
            ],
            'theme' => [self::requiredWithoutOthers('theme'), 'string', Rule::enum(Theme::class)],
            'language' => [self::requiredWithoutOthers('language'), 'string', Rule::enum(Language::class)],
            'interface_type' => [self::requiredWithoutOthers('interface_type'), 'string', Rule::enum(InterfaceType::class)],
        ];
    }

    public function command(): UpdatePreferencesCommand
    {
        $validated = $this->validated();

        return new UpdatePreferencesCommand(
            userId: CurrentUser::from($this)->userId,
            timezone: $validated['timezone'] ?? null,
            theme: isset($validated['theme']) ? Theme::from($validated['theme']) : null,
            language: isset($validated['language']) ? Language::from($validated['language']) : null,
            interfaceType: isset($validated['interface_type']) ? InterfaceType::from($validated['interface_type']) : null,
        );
    }


    private static function requiredWithoutOthers(string $field): string
    {
        return 'required_without_all:'.implode(',', array_diff(self::FIELDS, [$field]));
    }
}
