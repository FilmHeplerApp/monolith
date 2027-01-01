<?php

declare(strict_types=1);

namespace App\Application\Restrictions\UseCases;

use App\Application\Restrictions\Contracts\RestrictionRuleRepositoryContract;
use App\Application\Restrictions\DTOs\RestrictionRuleData;
use App\Application\Restrictions\DTOs\RestrictionRuleView;
use App\Application\Restrictions\Services\RestrictionRuleRegistry;

final readonly class ListRestrictionRulesHandler
{
    public function __construct(
        private RestrictionRuleRepositoryContract $rules,
        private RestrictionRuleRegistry           $registry,
    ) {}

    /**
     * @return list<RestrictionRuleView>
     */
    public function handle(): array
    {
        return array_map($this->view(...), $this->rules->all());
    }


    private function view(RestrictionRuleData $rule): RestrictionRuleView
    {
        return new RestrictionRuleView(
            code: $rule->code,
            name: $rule->name,
            description: $rule->description,
            isActive: $rule->isActive,
            priority: $rule->priority,
            hasHandler: $this->registry->has($rule->code),
        );
    }
}
