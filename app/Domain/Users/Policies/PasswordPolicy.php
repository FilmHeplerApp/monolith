<?php

declare(strict_types=1);

namespace App\Domain\Users\Policies;

use App\Domain\Users\Exceptions\InvalidUserValueException;
use SensitiveParameter;

final readonly class PasswordPolicy
{
    public const int MIN_LENGTH = 7;
    public const int MAX_BYTES = 72;
    public const array FORBIDDEN_CHARACTERS = ['$', '£', '@', '#'];


    public function assertAllowed(
        #[SensitiveParameter]
        string $plainPassword,
    ): void {
        if (preg_match('//u', $plainPassword) !== 1 || preg_match('/\p{Cc}/u', $plainPassword) === 1) {
            throw InvalidUserValueException::passwordInvalidCharacter();
        }

        if (preg_match('/\A[\s\p{Z}]|[\s\p{Z}]\z/u', $plainPassword) === 1) {
            throw InvalidUserValueException::passwordInvalidCharacter();
        }

        foreach (self::FORBIDDEN_CHARACTERS as $character) {
            if (str_contains($plainPassword, $character)) {
                throw InvalidUserValueException::passwordForbiddenCharacter($character);
            }
        }

        if (mb_strlen($plainPassword) < self::MIN_LENGTH) {
            throw InvalidUserValueException::passwordTooShort(self::MIN_LENGTH);
        }

        if (strlen($plainPassword) > self::MAX_BYTES) {
            throw InvalidUserValueException::passwordTooLong(self::MAX_BYTES);
        }
    }
}
