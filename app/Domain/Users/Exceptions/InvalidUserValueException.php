<?php

declare(strict_types=1);

namespace App\Domain\Users\Exceptions;

use InvalidArgumentException;

final class InvalidUserValueException extends InvalidArgumentException
{
    public const string FIELD_PASSWORD = 'password';
    public const string FIELD_NICKNAME = 'nickname';
    public const string FIELD_BIRTHDAY = 'birthday';
    public const string FIELD_TIMEZONE = 'timezone';


    public static function blankEmail(): self
    {
        return new self('Email must not be empty.');
    }

    public static function invalidEmail(string $value): self
    {
        return new self(sprintf('Email "%s" is invalid.', $value));
    }

    public static function emailTooLong(int $maxLength): self
    {
        return new self(sprintf('Email must not be longer than %d characters.', $maxLength));
    }

    public static function blankNickname(): self
    {
        return new self('Nickname must not be empty.');
    }

    public static function nicknameTooLong(int $maxLength): self
    {
        return new self(sprintf('Nickname must not be longer than %d characters.', $maxLength));
    }

    public static function blankPasswordHash(): self
    {
        return new self('Password hash must not be empty.');
    }

    public static function invalidPasswordHash(): self
    {
        return new self('Password must be stored as a hash produced by password_hash().');
    }

    public static function blankSecretPhraseHash(): self
    {
        return new self('Secret phrase hash must not be empty.');
    }

    public static function invalidBirthday(): self
    {
        return new self('Birthday must be a valid date.');
    }

    public static function birthdayInFuture(): self
    {
        return new self('Birthday must not be in the future.', self::FIELD_BIRTHDAY);
    }

    public static function birthdayTooEarly(int $minYear): self
    {
        return new self(sprintf('Birthday must not be earlier than %d.', $minYear), self::FIELD_BIRTHDAY);
    }

    public static function invalidTimezone(string $value): self
    {
        return new self(sprintf('Timezone "%s" is invalid.', $value));
    }

    public static function outdatedTimezone(string $value): self
    {
        return new self(sprintf('Timezone "%s" is not a current IANA identifier.', $value), self::FIELD_TIMEZONE);
    }

    public static function nonExistentUser(): self
    {
        return new self('User must be persisted before this operation.');
    }

    public static function passwordTooShort(int $minLength): self
    {
        return new self(sprintf('Password must contain at least %d characters.', $minLength), self::FIELD_PASSWORD);
    }

    public static function passwordTooLong(int $maxBytes): self
    {
        return new self(sprintf('Password must not be longer than %d bytes.', $maxBytes), self::FIELD_PASSWORD);
    }

    public static function passwordForbiddenCharacter(string $character): self
    {
        return new self(sprintf('Password must not contain "%s".', $character), self::FIELD_PASSWORD);
    }

    public static function passwordInvalidCharacter(): self
    {
        return new self('Password must not contain control characters or leading and trailing whitespace.', self::FIELD_PASSWORD);
    }

    public static function passwordUnchanged(): self
    {
        return new self('New password must differ from the current one.', self::FIELD_PASSWORD);
    }

    public static function nicknameTooShort(int $minLength): self
    {
        return new self(sprintf('Nickname must contain at least %d characters.', $minLength), self::FIELD_NICKNAME);
    }

    public static function nicknameInvalidCharacter(): self
    {
        return new self('Nickname may contain only letters, digits, "_", "." and "-".', self::FIELD_NICKNAME);
    }

    public static function nicknameOnlyDigits(): self
    {
        return new self('Nickname must not consist of digits only.', self::FIELD_NICKNAME);
    }

    public static function userTooYoung(int $minimumAge): self
    {
        return new self(sprintf('User must be at least %d years old.', $minimumAge), self::FIELD_BIRTHDAY);
    }


    private function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
