<?php

declare(strict_types=1);

namespace App\Application\Restrictions\UseCases;

use App\Application\Restrictions\Contracts\TitleRestrictionRepositoryContract;
use App\Application\Restrictions\Enums\TitleRestrictionAction;
use App\Application\Restrictions\Exceptions\RestrictionNotActiveException;
use App\Application\Shared\Contracts\AdminAuditLogContract;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Application\Shared\DTOs\AdminActor;
use App\Application\Shared\Enums\AdminAuditTargetType;
use App\Domain\Catalog\ValueObjects\Title\TitleUuid;

final readonly class UnblockTitleHandler
{
    public function __construct(
        private TitleRestrictionRepositoryContract $titles,
        private AdminAuditLogContract              $audit,
        private TransactionRunnerContract          $transactions,
    ) {}

    public function handle(
        TitleUuid  $uuid,
        string     $reason,
        AdminActor $actor,
    ): void {
        $this->transactions->run(function () use ($uuid, $reason, $actor): void {
            $title = $this->titles->lockTitle($uuid);

            if (!$title->isBlocked) {
                throw new RestrictionNotActiveException(TitleRestrictionAction::UNBLOCKED);
            }

            $this->titles->setBlocked($title->id, false);
            $this->audit->record($actor->auditEntry(TitleRestrictionAction::UNBLOCKED->value, AdminAuditTargetType::Title, $title->uuid, [
                'before' => ['is_blocked' => $title->isBlocked],
                'after' => ['is_blocked' => false],
                'reason' => $reason,
            ]));
        });
    }
}
