<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Services;

use App\Domain\Restrictions\Contracts\RestrictionRuleContract;
use LogicException;

final readonly class RestrictionRuleRegistry
{
    /**
     * @param  array<string, RestrictionRuleContract>  $rules
     */
    public function __construct(private array $rules)
    {
        foreach ($rules as $code => $rule) {
            if ($rule->code() !== $code) {
                throw new LogicException(sprintf('Restriction rule "%s" is registered as "%s".', $rule->code(), $code));
            }
        }
    }

    /**
     * @return array<string, RestrictionRuleContract>
     */
    public function all(): array
    {
        return $this->rules;
    }

    public function has(string $code): bool
    {
        return array_key_exists($code, $this->rules);
    }
}
