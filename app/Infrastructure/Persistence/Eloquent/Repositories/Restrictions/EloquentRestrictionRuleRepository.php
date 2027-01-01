<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories\Restrictions;

use App\Application\Restrictions\Contracts\RestrictionRuleRepositoryContract;
use App\Application\Restrictions\DTOs\RestrictionRuleData;
use App\Application\Restrictions\Exceptions\RestrictionRuleNotFoundException;
use App\Infrastructure\Persistence\Eloquent\Models\Restrictions\RestrictionRule;
use DateTimeImmutable;

final class EloquentRestrictionRuleRepository implements RestrictionRuleRepositoryContract
{
    /**
     * @return list<RestrictionRuleData>
     */
    public function all(): array
    {
        return RestrictionRule::query()
            ->orderBy(RestrictionRule::FIELD_PRIORITY)
            ->orderBy(RestrictionRule::FIELD_CODE)
            ->get()
            ->map(self::toData(...))
            ->values()
            ->all();
    }

    public function lock(string $code): RestrictionRuleData
    {
        $rule = RestrictionRule::query()->lockForUpdate()->find($code)
            ?? throw new RestrictionRuleNotFoundException($code);

        return self::toData($rule);
    }

    public function update(
        string            $code,
        bool              $isActive,
        int               $priority,
        int               $actorUserId,
        DateTimeImmutable $at,
    ): void {
        RestrictionRule::query()->whereKey($code)->update([
            RestrictionRule::FIELD_IS_ACTIVE => $isActive,
            RestrictionRule::FIELD_PRIORITY => $priority,
            RestrictionRule::FIELD_UPDATED_BY_USER_ID => $actorUserId,
            RestrictionRule::FIELD_UPDATED_AT => $at,
        ]);
    }


    private static function toData(RestrictionRule $rule): RestrictionRuleData
    {
        return new RestrictionRuleData(
            code: $rule->code,
            name: $rule->name,
            description: $rule->description,
            isActive: $rule->is_active,
            priority: $rule->priority,
        );
    }
}
