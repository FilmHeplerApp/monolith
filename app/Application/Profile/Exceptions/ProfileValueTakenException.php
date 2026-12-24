<?php

declare(strict_types=1);

namespace App\Application\Profile\Exceptions;

use App\Domain\Users\Exceptions\UserAlreadyExistsException;
use RuntimeException;

final class ProfileValueTakenException extends RuntimeException
{
    private readonly string $field;


    public static function fromUserException(UserAlreadyExistsException $exception): self
    {
        return new self($exception);
    }

    public function isEmail(): bool
    {
        return $this->field === UserAlreadyExistsException::FIELD_EMAIL;
    }


    private function __construct(UserAlreadyExistsException $exception)
    {
        parent::__construct($exception->getMessage(), previous: $exception);

        $this->field = $exception->field;
    }
}
