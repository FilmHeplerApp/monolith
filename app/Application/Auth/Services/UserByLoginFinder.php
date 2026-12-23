<?php

declare(strict_types=1);

namespace App\Application\Auth\Services;

use App\Domain\Users\Entities\User;
use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\ValueObjects\User\Email;
use App\Domain\Users\ValueObjects\User\Nickname;

final readonly class UserByLoginFinder
{
    private const string CONTROL_CHARACTER = '/\p{Cc}/u';


    public function __construct(private UserRepository $users) {}


    public function find(string $login): ?User
    {
        if (preg_match(self::CONTROL_CHARACTER, $login) !== 0) {
            return null;
        }

        try {
            return str_contains($login, '@')
                ? $this->users->findByEmail(Email::createFromString($login))
                : $this->users->findByNickname(Nickname::createFromString($login));
        } catch (InvalidUserValueException) {
            return null;
        }
    }
}
