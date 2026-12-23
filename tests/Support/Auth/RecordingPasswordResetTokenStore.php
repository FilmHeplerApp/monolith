<?php

declare(strict_types=1);

namespace Tests\Support\Auth;

use App\Application\Auth\Contracts\PasswordResetTokenStoreContract;
use App\Application\Auth\DTOs\PasswordResetToken;
use LogicException;
use Tests\Support\FrozenClock;

final class RecordingPasswordResetTokenStore implements PasswordResetTokenStoreContract
{
    public const string TOKEN = 'reset-token';


    public array $issuedFor = [];


    public function __construct(private readonly FrozenClock $clock) {}


    public function issue(int $userId): PasswordResetToken
    {
        $this->issuedFor[] = $userId;

        return new PasswordResetToken(self::TOKEN, $this->clock->now()->modify('+10 minutes'));
    }

    public function consume(string $token): ?int
    {
        throw new LogicException('Not used by these tests.');
    }
}
