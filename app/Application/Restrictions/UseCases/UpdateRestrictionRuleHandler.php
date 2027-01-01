<?php

declare(strict_types=1);

namespace App\Application\Restrictions\UseCases;

use App\Application\Restrictions\Contracts\RestrictionRuleRepositoryContract;
use App\Application\Restrictions\Contracts\RestrictionRuleStateRepositoryContract;
use App\Application\Restrictions\DTOs\RestrictionRuleData;
use App\Application\Restrictions\DTOs\RestrictionRuleView;
use App\Application\Restrictions\Exceptions\RestrictionConfirmationRequiredException;
use App\Application\Restrictions\Exceptions\RestrictionRulePriorityNotAllowedException;
use App\Application\Restrictions\Services\RestrictionRuleRegistry;
use App\Application\Shared\Contracts\AdminAuditLogContract;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Application\Shared\DTOs\AdminActor;
use App\Application\Shared\Enums\AdminAuditTargetType;
use App\Domain\Restrictions\Title\Rules\BlockedTitleRule;
use App\Domain\Shared\Contracts\ClockContract;

final readonly class UpdateRestrictionRuleHandler
{
    private const string AUDIT_ACTION = 'restriction_rule.updated';
    private const string AUDIT_TARGET_PREFIX = 'restriction_rules.';


    public function __construct(
        private RestrictionRuleRepositoryContract      $rules,
        private RestrictionRuleStateRepositoryContract $states,
        private RestrictionRuleRegistry                $registry,
        private AdminAuditLogContract                  $audit,
        private TransactionRunnerContract              $transactions,
        private ClockContract                          $clock,
    ) {}

    public function handle(
        string     $code,
        ?bool      $isActive,
        ?int       $priority,
        bool       $isConfirmed,
        AdminActor $actor,
    ): RestrictionRuleView {
        return $this->transactions->run(function () use ($code, $isActive, $priority, $isConfirmed, $actor): RestrictionRuleView {
            $rule = $this->rules->lock($code);
            $newIsActive = $isActive ?? $rule->isActive;
            $newPriority = $priority ?? $rule->priority;

            if ($code === BlockedTitleRule::CODE && $rule->isActive && !$newIsActive && !$isConfirmed) {
                throw new RestrictionConfirmationRequiredException($code);
            }

            if ($newPriority !== $rule->priority) {
                $this->assertPriorityAllowed($code, $newPriority);
            }

            if ($newIsActive !== $rule->isActive || $newPriority !== $rule->priority) {
                $this->update($rule, $newIsActive, $newPriority, $actor);
            }

            return new RestrictionRuleView(
                code: $rule->code,
                name: $rule->name,
                description: $rule->description,
                isActive: $newIsActive,
                priority: $newPriority,
                hasHandler: $this->registry->has($rule->code),
            );
        });
    }


    private function assertPriorityAllowed(string $code, int $priority): void
    {
        if ($code === BlockedTitleRule::CODE || $priority <= $this->rules->lock(BlockedTitleRule::CODE)->priority) {
            throw new RestrictionRulePriorityNotAllowedException($code, $priority);
        }
    }

    private function update(
        RestrictionRuleData $rule,
        bool                $isActive,
        int                 $priority,
        AdminActor          $actor,
    ): void {
        $this->rules->update($rule->code, $isActive, $priority, $actor->userId, $this->clock->now());
        $this->audit->record($actor->auditEntry(
            self::AUDIT_ACTION,
            AdminAuditTargetType::SystemSetting,
            self::AUDIT_TARGET_PREFIX.$rule->code,
            [
                'before' => ['is_active' => $rule->isActive, 'priority' => $rule->priority],
                'after' => ['is_active' => $isActive, 'priority' => $priority],
            ],
        ));
        $this->transactions->afterCommit(fn () => $this->states->forget());
    }
}
