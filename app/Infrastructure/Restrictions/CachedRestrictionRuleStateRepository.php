<?php

declare(strict_types=1);

namespace App\Infrastructure\Restrictions;

use App\Application\Restrictions\Contracts\RestrictionRuleRepositoryContract;
use App\Application\Restrictions\Contracts\RestrictionRuleStateRepositoryContract;
use App\Application\Restrictions\DTOs\RestrictionRuleData;
use App\Application\Restrictions\DTOs\RestrictionRuleState;
use Illuminate\Contracts\Cache\Repository;

final readonly class CachedRestrictionRuleStateRepository implements RestrictionRuleStateRepositoryContract
{
    public const string CACHE_KEY = 'restrictions:rules';


    public function __construct(
        private Repository                        $cache,
        private RestrictionRuleRepositoryContract $rules,
        private int                               $ttlSeconds,
    ) {}

    /**
     * @return list<RestrictionRuleState>
     */
    public function all(): array
    {
        $rows = $this->cache->get(self::CACHE_KEY);

        if (!is_array($rows)) {
            $rows = array_map(
                static fn (RestrictionRuleData $rule): array => [$rule->code, $rule->isActive, $rule->priority],
                $this->rules->all(),
            );
            $this->cache->put(self::CACHE_KEY, $rows, $this->ttlSeconds);
        }

        return array_map(static fn (array $row): RestrictionRuleState => new RestrictionRuleState(...$row), $rows);
    }

    public function forget(): void
    {
        $this->cache->forget(self::CACHE_KEY);
    }
}
