<?php

declare(strict_types=1);

namespace App\Domain\Users\Exceptions;

use RuntimeException;

final class UserAlreadyExistsException extends RuntimeException
{
    public const string FIELD_EMAIL = 'email';
    public const string FIELD_NICKNAME = 'nickname';


    public static function emailTaken(): self
    {
        return new self('Email is already taken.', self::FIELD_EMAIL);
    }

    public static function nicknameTaken(): self
    {
        return new self('Nickname is already taken.', self::FIELD_NICKNAME);
    }


    private function __construct(string $message, public readonly string $field)
    {
        parent::__construct($message);
    }
}
