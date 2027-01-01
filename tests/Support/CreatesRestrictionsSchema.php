<?php

declare(strict_types=1);

namespace Tests\Support;

trait CreatesRestrictionsSchema
{
    private function createRestrictionsSchema(): void
    {
        (require database_path('migrations/2026_12_30_000004_create_restriction_rules_table.php'))->up();
    }
}
