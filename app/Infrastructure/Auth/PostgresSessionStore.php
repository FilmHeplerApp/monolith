<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Auth\Contracts\DeviceHistoryContract;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthRefreshToken;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use DateTimeImmutable;
use FilmHelper\JwtAuth\Session\RefreshTokenRecord;
use FilmHelper\JwtAuth\Session\RotationResult;
use FilmHelper\JwtAuth\Session\Session;
use FilmHelper\JwtAuth\Session\SessionStoreInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use stdClass;

final readonly class PostgresSessionStore implements DeviceHistoryContract, SessionStoreInterface
{
    public function __construct(private SessionStateCache $stateCache) {}


    public function create(Session $session, RefreshTokenRecord $firstToken): void
    {
        DB::transaction(function () use ($session, $firstToken): void {
            $this->sessions()->insert([
                AuthSession::FIELD_ID => $session->id,
                AuthSession::FIELD_USER_ID => self::userId($session->subject),
                ...$this->metadataColumns($session->metadata),
                AuthSession::FIELD_CREATED_AT => DateColumns::toDatabase($session->createdAt),
                AuthSession::FIELD_LAST_USED_AT => DateColumns::toDatabase($session->lastUsedAt),
                AuthSession::FIELD_EXPIRES_AT => DateColumns::toDatabase($session->expiresAt),
                AuthSession::FIELD_ABSOLUTE_EXPIRES_AT => DateColumns::toDatabase($session->absoluteExpiresAt),
                AuthSession::FIELD_REVOKED_AT => $session->revokedAt === null ? null : DateColumns::toDatabase($session->revokedAt),
                AuthSession::FIELD_REVOKE_REASON => $session->revokeReason,
            ]);
            $this->insertToken($firstToken);
        });
    }

    public function findSession(string $sessionId): ?Session
    {
        $row = $this->sessions()->where(AuthSession::FIELD_ID, $sessionId)->first();

        return $row === null ? null : $this->toSession($row);
    }

    public function findRefreshToken(string $tokenHash): ?RefreshTokenRecord
    {
        $row = $this->tokens()->where(AuthRefreshToken::FIELD_TOKEN_HASH, $tokenHash)->first();

        return $row === null ? null : $this->toRecord($row);
    }

    public function rotate(
        string             $oldTokenHash,
        RefreshTokenRecord $newToken,
        DateTimeImmutable  $now,
    ): RotationResult {
        return DB::transaction(function () use ($oldTokenHash, $newToken, $now): RotationResult {
            $tokenRow = $this->tokens()
                ->where(AuthRefreshToken::FIELD_TOKEN_HASH, $oldTokenHash)
                ->lockForUpdate()
                ->first();

            if ($tokenRow === null) {
                return RotationResult::notFound();
            }

            $sessionRow = $this->sessions()
                ->where(AuthSession::FIELD_ID, $tokenRow->{AuthRefreshToken::FIELD_SESSION_ID})
                ->lockForUpdate()
                ->first();

            if ($sessionRow === null) {
                return RotationResult::notFound();
            }

            if ($sessionRow->{AuthSession::FIELD_REVOKED_AT} !== null) {
                return RotationResult::sessionRevoked();
            }

            $record = $this->toRecord($tokenRow);

            if ($record->rotatedAt !== null) {
                return RotationResult::alreadyRotated($record);
            }

            if ($record->expiresAt <= $now) {
                return RotationResult::expired();
            }

            $this->tokens()
                ->where(AuthRefreshToken::FIELD_ID, $record->id)
                ->update([
                    AuthRefreshToken::FIELD_ROTATED_AT => DateColumns::toDatabase($now),
                    AuthRefreshToken::FIELD_REPLACED_BY_ID => $newToken->id,
                ]);
            $this->insertToken($newToken);
            $this->sessions()
                ->where(AuthSession::FIELD_ID, $record->sessionId)
                ->update([
                    AuthSession::FIELD_LAST_USED_AT => DateColumns::toDatabase($now),
                    AuthSession::FIELD_EXPIRES_AT => DateColumns::toDatabase($newToken->expiresAt),
                ]);

            return RotationResult::rotated();
        });
    }

    public function revokeSession(
        string            $sessionId,
        string            $reason,
        DateTimeImmutable $now,
    ): void {
        $this->sessions()
            ->where(AuthSession::FIELD_ID, $sessionId)
            ->whereNull(AuthSession::FIELD_REVOKED_AT)
            ->update($this->revocation($reason, $now));

        DB::afterCommit(fn () => $this->stateCache->markRevoked($sessionId));
    }

    public function revokeAllForSubject(
        string            $subject,
        string            $reason,
        DateTimeImmutable $now,
        ?string           $exceptSessionId = null,
    ): int {
        if (!self::isUserId($subject)) {
            return 0;
        }

        return DB::transaction(function () use ($subject, $reason, $now, $exceptSessionId): int {
            $sessionIds = $this->activeSessions($subject, $now)
                ->when($exceptSessionId !== null, static fn (Builder $query) => $query->where(AuthSession::FIELD_ID, '!=', $exceptSessionId))
                ->lockForUpdate()
                ->pluck(AuthSession::FIELD_ID)
                ->all();

            if ($sessionIds === []) {
                return 0;
            }

            $revoked = $this->sessions()
                ->whereIn(AuthSession::FIELD_ID, $sessionIds)
                ->whereNull(AuthSession::FIELD_REVOKED_AT)
                ->update($this->revocation($reason, $now));

            DB::afterCommit(fn () => $this->stateCache->markRevoked(...$sessionIds));

            return $revoked;
        });
    }

    public function listActiveSessions(string $subject, DateTimeImmutable $now): array
    {
        if (!self::isUserId($subject)) {
            return [];
        }

        return $this->activeSessions($subject, $now)
            ->orderByDesc(AuthSession::FIELD_LAST_USED_AT)
            ->orderByDesc(AuthSession::FIELD_ID)
            ->get()
            ->map(fn (stdClass $row): Session => $this->toSession($row))
            ->values()
            ->all();
    }

    public function hasSessionSince(int $userId, string $deviceId, DateTimeImmutable $since): bool
    {
        return $this->sessions()
            ->where(AuthSession::FIELD_USER_ID, $userId)
            ->where(AuthSession::FIELD_DEVICE_ID, $deviceId)
            ->where(AuthSession::FIELD_CREATED_AT, '>=', DateColumns::toDatabase($since))
            ->exists();
    }


    private static function isUserId(string $subject): bool
    {
        return preg_match('/\A[1-9][0-9]{0,18}\z/', $subject) === 1;
    }

    private static function userId(string $subject): int
    {
        if (!self::isUserId($subject)) {
            throw new InvalidArgumentException('Session subject must be a user id.');
        }

        return (int) $subject;
    }

    private function sessions(): Builder
    {
        return DB::table(AuthSession::TABLE_NAME);
    }

    private function tokens(): Builder
    {
        return DB::table(AuthRefreshToken::TABLE_NAME);
    }

    private function activeSessions(string $subject, DateTimeImmutable $now): Builder
    {
        return $this->sessions()
            ->where(AuthSession::FIELD_USER_ID, self::userId($subject))
            ->whereNull(AuthSession::FIELD_REVOKED_AT)
            ->where(AuthSession::FIELD_EXPIRES_AT, '>', DateColumns::toDatabase($now));
    }

    private function insertToken(RefreshTokenRecord $record): void
    {
        $this->tokens()->insert([
            AuthRefreshToken::FIELD_ID => $record->id,
            AuthRefreshToken::FIELD_SESSION_ID => $record->sessionId,
            AuthRefreshToken::FIELD_TOKEN_HASH => $record->tokenHash,
            AuthRefreshToken::FIELD_ISSUED_AT => DateColumns::toDatabase($record->issuedAt),
            AuthRefreshToken::FIELD_EXPIRES_AT => DateColumns::toDatabase($record->expiresAt),
            AuthRefreshToken::FIELD_ROTATED_AT => $record->rotatedAt === null ? null : DateColumns::toDatabase($record->rotatedAt),
            AuthRefreshToken::FIELD_REPLACED_BY_ID => $record->replacedById,
        ]);
    }

    private function revocation(string $reason, DateTimeImmutable $now): array
    {
        return [
            AuthSession::FIELD_REVOKED_AT => DateColumns::toDatabase($now),
            AuthSession::FIELD_REVOKE_REASON => mb_substr($reason, 0, AuthSession::REVOKE_REASON_MAX_LENGTH),
        ];
    }

    private function metadataColumns(array $metadata): array
    {
        $unknown = array_diff(array_keys($metadata), AuthSession::METADATA_FIELDS);

        if ($unknown !== []) {
            throw new InvalidArgumentException(sprintf('Unknown session metadata: %s.', implode(', ', $unknown)));
        }

        foreach ([AuthSession::FIELD_DEVICE_ID, AuthSession::FIELD_PLATFORM] as $required) {
            if (($metadata[$required] ?? '') === '') {
                throw new InvalidArgumentException(sprintf('Session metadata "%s" is required.', $required));
            }
        }

        $columns = [];

        foreach (AuthSession::METADATA_FIELDS as $field) {
            $columns[$field] = $metadata[$field] ?? null;
        }

        $columns[AuthSession::FIELD_USER_AGENT] = $columns[AuthSession::FIELD_USER_AGENT] === null
            ? null
            : mb_substr($columns[AuthSession::FIELD_USER_AGENT], 0, AuthSession::USER_AGENT_MAX_LENGTH);

        return $columns;
    }

    private function toSession(stdClass $row): Session
    {
        $metadata = [];

        foreach (AuthSession::METADATA_FIELDS as $field) {
            if ($row->{$field} !== null) {
                $metadata[$field] = (string) $row->{$field};
            }
        }

        return new Session(
            id: $row->{AuthSession::FIELD_ID},
            subject: (string) $row->{AuthSession::FIELD_USER_ID},
            createdAt: DateColumns::fromDatabase($row->{AuthSession::FIELD_CREATED_AT}),
            lastUsedAt: DateColumns::fromDatabase($row->{AuthSession::FIELD_LAST_USED_AT}),
            expiresAt: DateColumns::fromDatabase($row->{AuthSession::FIELD_EXPIRES_AT}),
            absoluteExpiresAt: DateColumns::fromDatabase($row->{AuthSession::FIELD_ABSOLUTE_EXPIRES_AT}),
            revokedAt: DateColumns::fromDatabase($row->{AuthSession::FIELD_REVOKED_AT}),
            revokeReason: $row->{AuthSession::FIELD_REVOKE_REASON},
            metadata: $metadata,
        );
    }

    private function toRecord(stdClass $row): RefreshTokenRecord
    {
        return new RefreshTokenRecord(
            id: $row->{AuthRefreshToken::FIELD_ID},
            sessionId: $row->{AuthRefreshToken::FIELD_SESSION_ID},
            tokenHash: $row->{AuthRefreshToken::FIELD_TOKEN_HASH},
            issuedAt: DateColumns::fromDatabase($row->{AuthRefreshToken::FIELD_ISSUED_AT}),
            expiresAt: DateColumns::fromDatabase($row->{AuthRefreshToken::FIELD_EXPIRES_AT}),
            rotatedAt: DateColumns::fromDatabase($row->{AuthRefreshToken::FIELD_ROTATED_AT}),
            replacedById: $row->{AuthRefreshToken::FIELD_REPLACED_BY_ID},
        );
    }
}
