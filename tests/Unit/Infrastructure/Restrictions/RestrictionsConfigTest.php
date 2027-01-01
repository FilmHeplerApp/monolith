<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Restrictions;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RestrictionsConfigTest extends TestCase
{
    private const string TTL_VARIABLE = 'RESTRICTION_RULES_CACHE_TTL';


    #[Test]
    public function the_rule_states_are_cached_for_five_minutes_by_default(): void
    {
        self::assertSame(300, $this->configWithoutTtlVariable()['rule_states_cache_ttl']);
    }


    private function configWithoutTtlVariable(): array
    {
        $value = getenv(self::TTL_VARIABLE);
        $env = $_ENV;
        $server = $_SERVER;
        putenv(self::TTL_VARIABLE);
        unset($_ENV[self::TTL_VARIABLE], $_SERVER[self::TTL_VARIABLE]);

        try {
            return require config_path('restrictions.php');
        } finally {
            $_ENV = $env;
            $_SERVER = $server;

            if ($value !== false) {
                putenv(self::TTL_VARIABLE.'='.$value);
            }
        }
    }
}
