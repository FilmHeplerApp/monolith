<?php

declare(strict_types=1);

namespace App\Application\Restrictions\UseCases;

use App\Application\Restrictions\Contracts\TitleRestrictionRepositoryContract;
use App\Application\Restrictions\Enums\TitleRestrictionAction;
use App\Application\Shared\Contracts\AdminAuditLogContract;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Application\Shared\DTOs\AdminActor;
use App\Application\Shared\Enums\AdminAuditTargetType;
use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\ValueObjects\Title\TitleUuid;

final readonly class SetTitleAgeRestrictionHandler
{
    public function __construct(
        private TitleRestrictionRepositoryContract $titles,
        private AdminAuditLogContract              $audit,
        private TransactionRunnerContract          $transactions,
    ) {}

    public function handle(
        TitleUuid  $uuid,
        AgeRating  $minAge,
        string     $reason,
        AdminActor $actor,
    ): void {
        $this->transactions->run(function () use ($uuid, $minAge, $reason, $actor): void {
            $title = $this->titles->lockTitle($uuid);
            $this->titles->setAdminAgeRating($title->id, $minAge);

            $this->audit->record($actor->auditEntry(TitleRestrictionAction::AGE_RESTRICTED->value, AdminAuditTargetType::Title, $title->uuid, [
                'before' => ['admin_age_rating' => $title->adminAgeRating?->value],
                'after' => ['admin_age_rating' => $minAge->value],
                'reason' => $reason,
            ]));
        });
    }
}
