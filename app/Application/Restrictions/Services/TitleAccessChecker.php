<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Services;

use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Catalog\Exceptions\TitleNotFoundException;
use App\Application\Restrictions\Contracts\RestrictionCheckerContract;
use App\Application\Restrictions\Contracts\TitleAccessCheckerContract;
use App\Application\Restrictions\Contracts\TitleRestrictionRepositoryContract;
use App\Application\Restrictions\Exceptions\TitleAccessDeniedException;
use App\Domain\Restrictions\Enums\DenialReason;
use App\Domain\Restrictions\Title\DTOs\TitleVisibilityCriteria;
use App\Domain\Restrictions\Title\Services\TitleVisibilityCriteriaBuilder;

final readonly class TitleAccessChecker implements TitleAccessCheckerContract
{
    public function __construct(
        private TitleRestrictionRepositoryContract $titles,
        private RestrictionCheckerContract         $restrictions,
        private TitleVisibilityCriteriaBuilder     $criteria,
        private ViewerFactory                      $viewers,
    ) {}

    public function assertCanView(AuthenticatedUser $user, int $titleId): void
    {
        $title = $this->titles->findSubject($titleId) ?? throw TitleNotFoundException::forId($titleId);
        $decision = $this->restrictions->check($this->viewers->forUser($user), $title);

        if ($decision->isAllowed() === null) {
            return;
        }

        throw $decision->reason === DenialReason::TITLE_BLOCKED
            ? TitleNotFoundException::forId($titleId)
            : new TitleAccessDeniedException($decision->reason, $decision->details);
    }

    public function criteriaFor(AuthenticatedUser $user): TitleVisibilityCriteria
    {
        return $this->criteria->build($this->viewers->forUser($user));
    }
}
