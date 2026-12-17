<?php

declare(strict_types=1);

namespace App\Domain\Users\Services;

use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\ValueObjects\User\Nickname;

final readonly class NicknamePolicy
{
    public const int MIN_LENGTH = 3;


    public function assertAllowed(Nickname $nickname): void
    {
        $value = $nickname->getValue();

        if (mb_strlen($value) < self::MIN_LENGTH) {
            throw InvalidUserValueException::nicknameTooShort(self::MIN_LENGTH);
        }

        if (preg_match('/\A[\p{L}\p{N}_.\-]+\z/u', $value) !== 1) {
            throw InvalidUserValueException::nicknameInvalidCharacter();
        }

        if (preg_match('/\A\p{N}+\z/u', $value) === 1) {
            throw InvalidUserValueException::nicknameOnlyDigits();
        }
    }
}
