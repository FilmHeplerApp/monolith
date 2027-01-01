<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories\Restrictions;

use App\Application\Catalog\Exceptions\TitleNotFoundException;
use App\Application\Restrictions\Contracts\TitleRestrictionRepositoryContract;
use App\Application\Restrictions\DTOs\RestrictedTitle;
use App\Application\Restrictions\DTOs\TitleRestrictionHistoryEntry;
use App\Application\Restrictions\Enums\TitleRestrictionAction;
use App\Application\Shared\Enums\AdminAuditTargetType;
use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\ValueObjects\Title\TitleUuid;
use App\Domain\Restrictions\Title\DTOs\TitleSubject;
use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use App\Infrastructure\Persistence\Eloquent\Models\Shared\AdminAuditLog;

final class EloquentTitleRestrictionRepository implements TitleRestrictionRepositoryContract
{
    private const array SUBJECT_COLUMNS = [
        Title::FIELD_ID,
        Title::FIELD_IS_BLOCKED,
        Title::FIELD_IS_SEXUALLY_EXPLICIT,
        Title::FIELD_AGE_RATING,
        Title::FIELD_ADMIN_AGE_RATING,
    ];
    private const array LOCKED_COLUMNS = [
        Title::FIELD_ID,
        Title::FIELD_UUID,
        Title::FIELD_IS_BLOCKED,
        Title::FIELD_ADMIN_AGE_RATING,
    ];
    private const array HISTORY_COLUMNS = [
        AdminAuditLog::FIELD_ID,
        AdminAuditLog::FIELD_ACTION,
        AdminAuditLog::FIELD_PAYLOAD,
        AdminAuditLog::FIELD_ACTOR_USER_ID,
        AdminAuditLog::FIELD_CREATED_AT,
    ];


    public function findSubject(int $titleId): ?TitleSubject
    {
        $title = Title::query()->find($titleId, self::SUBJECT_COLUMNS);

        return $title === null ? null : new TitleSubject(
            isBlocked: $title->is_blocked,
            ageRating: ($title->admin_age_rating ?? $title->age_rating)?->value,
            isSexuallyExplicit: $title->is_sexually_explicit,
        );
    }

    public function lockTitle(TitleUuid $uuid): RestrictedTitle
    {
        $title = Title::query()
            ->where(Title::FIELD_UUID, $uuid->getValue())
            ->lockForUpdate()
            ->first(self::LOCKED_COLUMNS) ?? throw TitleNotFoundException::forUuid($uuid->getValue());

        return new RestrictedTitle(
            id: $title->id,
            uuid: $title->uuid,
            isBlocked: $title->is_blocked,
            adminAgeRating: $title->admin_age_rating,
        );
    }

    public function setBlocked(int $titleId, bool $isBlocked): void
    {
        Title::query()->whereKey($titleId)->update([Title::FIELD_IS_BLOCKED => $isBlocked]);
    }

    public function setAdminAgeRating(int $titleId, ?AgeRating $ageRating): void
    {
        Title::query()->whereKey($titleId)->update([Title::FIELD_ADMIN_AGE_RATING => $ageRating?->value]);
    }

    public function history(TitleUuid $uuid): array
    {
        if (Title::query()->where(Title::FIELD_UUID, $uuid->getValue())->doesntExist()) {
            throw TitleNotFoundException::forUuid($uuid->getValue());
        }

        return AdminAuditLog::query()
            ->where(AdminAuditLog::FIELD_TARGET_TYPE, AdminAuditTargetType::Title->value)
            ->where(AdminAuditLog::FIELD_TARGET_ID, $uuid->getValue())
            ->whereIn(AdminAuditLog::FIELD_ACTION, array_column(TitleRestrictionAction::cases(), 'value'))
            ->orderByDesc(AdminAuditLog::FIELD_CREATED_AT)
            ->orderByDesc(AdminAuditLog::FIELD_ID)
            ->get(self::HISTORY_COLUMNS)
            ->map(self::toHistoryEntry(...))
            ->values()
            ->all();
    }


    private static function toHistoryEntry(AdminAuditLog $entry): TitleRestrictionHistoryEntry
    {
        $minAge = $entry->payload['after'][Title::FIELD_ADMIN_AGE_RATING] ?? null;

        return new TitleRestrictionHistoryEntry(
            id: $entry->id,
            action: TitleRestrictionAction::from($entry->action),
            minAge: $minAge === null ? null : AgeRating::from($minAge),
            reason: $entry->payload['reason'],
            actorUserId: $entry->actor_user_id,
            createdAt: $entry->created_at,
        );
    }
}
