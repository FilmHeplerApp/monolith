<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Restrictions;

use App\Application\Restrictions\Contracts\RestrictionRuleRepositoryContract;
use App\Application\Restrictions\DTOs\RestrictionRuleData;
use App\Application\Restrictions\DTOs\RestrictionRuleState;
use App\Infrastructure\Restrictions\CachedRestrictionRuleStateRepository;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class CachedRestrictionRuleStateRepositoryTest extends TestCase
{
    private const int TTL_SECONDS = 300;


    #[Test]
    public function repeated_reads_use_the_cache(): void
    {
        $states = $this->states(expectedReads: 1);

        self::assertEquals([new RestrictionRuleState('age_rating', true, 1)], $states->all());
        self::assertEquals([new RestrictionRuleState('age_rating', true, 1)], $states->all());
    }

    #[Test]
    public function forgetting_makes_the_next_read_fresh(): void
    {
        $states = $this->states(expectedReads: 2);
        $states->all();

        $states->forget();

        self::assertEquals([new RestrictionRuleState('age_rating', true, 2)], $states->all());
    }

    #[Test]
    public function the_states_are_read_again_only_after_the_ttl(): void
    {
        $this->freezeSecond();
        $states = $this->states(expectedReads: 2);
        $states->all();

        $this->travel(self::TTL_SECONDS - 1)->seconds();
        self::assertEquals([new RestrictionRuleState('age_rating', true, 1)], $states->all());

        $this->travel(1)->seconds();
        self::assertEquals([new RestrictionRuleState('age_rating', true, 2)], $states->all());
    }


    private function states(int $expectedReads): CachedRestrictionRuleStateRepository
    {
        $reads = 0;
        $rules = $this->createMock(RestrictionRuleRepositoryContract::class);
        $rules->expects(self::exactly($expectedReads))->method('all')->willReturnCallback(
            static function () use (&$reads): array {
                return [new RestrictionRuleData('age_rating', 'Age', null, true, ++$reads)];
            },
        );

        return new CachedRestrictionRuleStateRepository(new Repository(new ArrayStore), $rules, self::TTL_SECONDS);
    }
}
