<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Auth\Contracts\PasswordResetTokenStoreContract;
use App\Application\Auth\DTOs\PasswordResetToken;
use App\Domain\Shared\Contracts\ClockContract;
use FilmHelper\JwtAuth\Encoding\Base64Url;
use Illuminate\Contracts\Cache\Repository;
use SensitiveParameter;

final readonly class CachePasswordResetTokenStore implements PasswordResetTokenStoreContract
{
    private const int TOKEN_BYTES = 32;


    public function __construct(
        private Repository    $cache,
        private ClockContract $clock,
        private int           $ttlSeconds,
    ) {}


    public function issue(int $userId): PasswordResetToken
    {
        $token = Base64Url::encode(random_bytes(self::TOKEN_BYTES));
        $this->cache->put(self::key($token), $userId, $this->ttlSeconds);

        return new PasswordResetToken(
            token: $token,
            expiresAt: $this->clock->now()->modify(sprintf('+%d seconds', $this->ttlSeconds)),
        );
    }

    public function consume(
        #[SensitiveParameter]
        string $token,
    ): ?int {
        $key = self::key($token);
        $userId = $this->cache->get($key);

        if ($userId === null || !$this->cache->forget($key)) {
            return null;
        }

        return (int) $userId;
    }


    private static function key(
        #[SensitiveParameter]
        string $token,
    ): string {
        return 'auth:password_reset:'.hash('sha256', $token);
    }
}
