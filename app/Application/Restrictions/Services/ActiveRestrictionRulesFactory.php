<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Services;

use App\Application\Restrictions\Contracts\RestrictionRuleStateRepositoryContract;
use App\Application\Restrictions\DTOs\ActiveRestrictionRules;
use App\Domain\Restrictions\Contracts\RestrictionRuleContract;
use App\Domain\Restrictions\Title\Rules\BlockedTitleRule;
use Psr\Log\LoggerInterface;

final readonly class ActiveRestrictionRulesFactory
{
    private const int DEFAULT_PRIORITY = 100;
    private const int BLOCKED_TITLE_DEFAULT_PRIORITY = PHP_INT_MIN;


    public function __construct(
        private RestrictionRuleRegistry                $registry,
        private RestrictionRuleStateRepositoryContract $states,
        private LoggerInterface                        $logger,
    ) {}

    public function create(): ActiveRestrictionRules
    {
        $priorities = array_map(
            static fn (RestrictionRuleContract $rule): int => $rule->code() === BlockedTitleRule::CODE
                ? self::BLOCKED_TITLE_DEFAULT_PRIORITY
                : self::DEFAULT_PRIORITY,
            $this->registry->all(),
        );

        foreach ($this->states->all() as $state) {
            if (!$this->registry->has($state->code)) {
                $this->logger->warning('Restriction rule has no handler.', ['code' => $state->code]);

                continue;
            }

            if (!$state->isActive) {
                unset($priorities[$state->code]);

                continue;
            }

            $priorities[$state->code] = $state->priority;
        }

        asort($priorities);

        $rules = $this->registry->all();

        return new ActiveRestrictionRules(array_map(
            static fn (string $code): RestrictionRuleContract => $rules[$code],
            array_keys($priorities),
        ));
    }
}
