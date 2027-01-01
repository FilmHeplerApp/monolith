<?php

declare(strict_types=1);

namespace App\Domain\Restrictions\Title\Rules;

use App\Domain\Restrictions\DTOs\RestrictionDecision;
use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Restrictions\Enums\DenialReason;
use App\Domain\Restrictions\Title\DTOs\TitleSubject;
use App\Domain\Restrictions\Title\DTOs\TitleVisibilityCriteria;
use App\Domain\Users\Enums\User\UserRole;

final readonly class BlockedTitleRule extends TitleRule
{
    public const string CODE = 'blocked_title';


    public function code(): string
    {
        return self::CODE;
    }

    public function contributeCriteria(Viewer $viewer, TitleVisibilityCriteria $criteria): TitleVisibilityCriteria
    {
        return self::seesBlockedTitles($viewer) ? $criteria : $criteria->withExcludeBlocked();
    }


    protected function evaluateTitle(Viewer $viewer, TitleSubject $title): RestrictionDecision
    {
        return !$title->isBlocked || self::seesBlockedTitles($viewer)
            ? RestrictionDecision::allow()
            : RestrictionDecision::deny(DenialReason::TITLE_BLOCKED);
    }


    private static function seesBlockedTitles(Viewer $viewer): bool
    {
        return match ($viewer->role) {
            UserRole::ADMIN, UserRole::MODERATOR => true,
            UserRole::USER => false,
        };
    }
}
