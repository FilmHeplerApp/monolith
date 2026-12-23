<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\AccessTokenPayload;
use App\Application\Auth\DTOs\DeviceInfo;
use App\Application\Auth\DTOs\IssuedTokens;
use App\Application\Auth\DTOs\SessionOwner;
use App\Application\Auth\DTOs\SessionView;
use App\Application\Auth\Enums\RevokeReason;
use App\Application\Auth\Exceptions\AuthTokenException;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use Closure;
use FilmHelper\JwtAuth\Exception\RefreshTokenReusedException;
use FilmHelper\JwtAuth\Exception\TokenException;
use FilmHelper\JwtAuth\Session\Session;
use FilmHelper\JwtAuth\Session\SessionStoreInterface;
use FilmHelper\JwtAuth\Token\RefreshToken;
use FilmHelper\JwtAuth\Token\TokenPair;
use FilmHelper\JwtAuth\TokenService;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;

final readonly class JwtTokenIssuer implements TokenIssuerContract
{
    private const string CLAIM_ROLE = 'role';


    public function __construct(
        private TokenService          $tokens,
        private SessionStoreInterface $sessions,
    ) {}


    public function issue(User $user, DeviceInfo $device): IssuedTokens
    {
        $userId = $user->id ?? throw InvalidUserValueException::nonExistentUser();

        return self::toIssuedTokens($this->tokens->issue(
            (string) $userId,
            self::claims($user),
            self::metadata($device),
        ));
    }

    public function refresh(
        #[SensitiveParameter]
        string  $refreshToken,
        Closure $resolveUser,
    ): IssuedTokens {
        try {
            return self::toIssuedTokens($this->tokens->refresh(
                $refreshToken,
                static fn (Session $session): array => self::claims($resolveUser((int) $session->subject, $session->id)),
            ));
        } catch (RefreshTokenReusedException $exception) {
            throw AuthTokenException::reused($this->reusedSessionOwner($refreshToken), $exception);
        } catch (TokenException $exception) {
            throw AuthTokenException::fromReason($exception->reason(), $exception);
        }
    }

    public function validateAccess(
        #[SensitiveParameter]
        string $accessToken,
    ): AccessTokenPayload {
        try {
            $claims = $this->tokens->validateAccessToken($accessToken);
        } catch (TokenException $exception) {
            throw AuthTokenException::fromReason($exception->reason(), $exception);
        }

        if (!UserSubject::isValid($claims->subject)) {
            Log::warning('Signed access token has a subject that is not a user id.', ['session_id' => $claims->sessionId]);

            throw AuthTokenException::fromReason(AuthTokenException::INVALID_SUBJECT);
        }

        return new AccessTokenPayload(
            userId: UserSubject::toUserId($claims->subject),
            sessionId: $claims->sessionId,
            expiresAt: $claims->expiresAt,
        );
    }

    public function revokeSession(string $sessionId, RevokeReason $reason): void
    {
        $this->tokens->revokeSession($sessionId, $reason->value);
    }

    public function revokeSessionByRefreshToken(
        #[SensitiveParameter]
        string       $refreshToken,
        RevokeReason $reason,
    ): SessionOwner {
        try {
            $sessionId = RefreshToken::parse($refreshToken)->sessionId;
            $this->tokens->revokeSessionByRefreshToken($refreshToken, $reason->value);
        } catch (TokenException $exception) {
            throw AuthTokenException::fromReason($exception->reason(), $exception);
        }

        $session = $this->sessions->findSession($sessionId) ?? throw AuthTokenException::fromReason(AuthTokenException::INVALID_REFRESH_TOKEN);

        return new SessionOwner((int) $session->subject, $session->id);
    }

    public function revokeUserSession(
        int          $userId,
        string       $sessionId,
        RevokeReason $reason,
    ): bool {
        return $this->tokens->revokeSessionForSubject((string) $userId, $sessionId, $reason->value);
    }

    public function listActiveSessions(int $userId): array
    {
        return array_map(
            static fn (Session $session): SessionView => new SessionView(
                id: $session->id,
                deviceName: $session->metadata[AuthSession::FIELD_DEVICE_NAME] ?? null,
                platform: $session->metadata[AuthSession::FIELD_PLATFORM] ?? null,
                appVersion: $session->metadata[AuthSession::FIELD_APP_VERSION] ?? null,
                createdAt: $session->createdAt,
                lastUsedAt: $session->lastUsedAt,
            ),
            $this->tokens->listActiveSessions((string) $userId),
        );
    }


    private static function claims(User $user): array
    {
        return [self::CLAIM_ROLE => $user->role->value];
    }

    private static function toIssuedTokens(TokenPair $pair): IssuedTokens
    {
        return new IssuedTokens(
            accessToken: $pair->accessToken,
            accessTokenExpiresAt: $pair->accessTokenExpiresAt,
            refreshToken: $pair->refreshToken,
            refreshTokenExpiresAt: $pair->refreshTokenExpiresAt,
            sessionId: $pair->sessionId,
            tokenType: $pair->tokenType,
        );
    }

    private static function metadata(DeviceInfo $device): array
    {
        return array_filter(
            [
                AuthSession::FIELD_DEVICE_ID => $device->deviceId,
                AuthSession::FIELD_DEVICE_NAME => $device->deviceName,
                AuthSession::FIELD_PLATFORM => $device->platform,
                AuthSession::FIELD_APP_VERSION => $device->appVersion,
                AuthSession::FIELD_IP_ADDRESS => $device->ipAddress,
                AuthSession::FIELD_USER_AGENT => $device->userAgent === null
                    ? null
                    : mb_substr($device->userAgent, 0, AuthSession::USER_AGENT_MAX_LENGTH),
            ],
            static fn (?string $value): bool => $value !== null && $value !== '',
        );
    }

    private function reusedSessionOwner(
        #[SensitiveParameter]
        string $refreshToken,
    ): ?SessionOwner {
        $sessionId = RefreshToken::parse($refreshToken)->sessionId;
        $session = $this->sessions->findSession($sessionId);

        Log::warning('Refresh token reuse detected, the session is revoked.', [
            'user_id' => $session?->subject,
            'session_id' => $sessionId,
        ]);

        if ($session === null || !UserSubject::isValid($session->subject)) {
            return null;
        }

        return new SessionOwner((int) $session->subject, $session->id);
    }
}
