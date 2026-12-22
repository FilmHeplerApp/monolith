<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use InvalidArgumentException;

final class UserSubject
{
    private const string PATTERN = '/\A[1-9][0-9]{0,18}\z/';


    public static function isValid(string $subject): bool
    {
        return preg_match(self::PATTERN, $subject) === 1
            && filter_var($subject, FILTER_VALIDATE_INT) !== false;
    }

    public static function toUserId(string $subject): int
    {
        if (!self::isValid($subject)) {
            throw new InvalidArgumentException('Session subject must be a user id.');
        }

        return (int) $subject;
    }
}
