<?php

declare(strict_types=1);

namespace App\Application\Auth\Exceptions;

use App\Application\Auth\DTOs\SessionOwner;
use RuntimeException;
use Throwable;

final class AuthTokenException extends RuntimeException
{
    public const string TOKEN_MISSING = 'token_missing';
    public const string EXPIRED = 'expired';
    public const string SESSION_REVOKED = 'session_revoked';
    public const string SESSION_EXPIRED = 'session_expired';
    public const string INVALID_REFRESH_TOKEN = 'invalid_refresh_token';
    public const string REFRESH_TOKEN_EXPIRED = 'refresh_token_expired';
    public const string REFRESH_TOKEN_ALREADY_ROTATED = 'refresh_token_already_rotated';
    public const string REFRESH_TOKEN_REUSED = 'refresh_token_reused';
    public const string INVALID_SUBJECT = 'invalid_subject';


    public static function fromReason(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, $previous);
    }

    public static function missing(): self
    {
        return new self(self::TOKEN_MISSING);
    }

    public static function sessionRevoked(): self
    {
        return new self(self::SESSION_REVOKED);
    }

    public static function reused(?SessionOwner $owner, ?Throwable $previous = null): self
    {
        return new self(self::REFRESH_TOKEN_REUSED, $previous, $owner);
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public function revokedSession(): ?SessionOwner
    {
        return $this->revokedSession;
    }


    private function __construct(
        private readonly string        $reason,
        ?Throwable                     $previous = null,
        private readonly ?SessionOwner $revokedSession = null,
    ) {
        parent::__construct(sprintf('Token rejected: %s.', $reason), previous: $previous);
    }
}
