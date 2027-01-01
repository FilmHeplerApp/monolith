<?php

declare(strict_types=1);

namespace Tests\Feature\Restrictions;

use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use App\Infrastructure\Persistence\Eloquent\Models\Restrictions\RestrictionRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesCatalogSchema;
use Tests\Support\CreatesRestrictionsSchema;
use Tests\Support\CreatesSharedSchema;
use Tests\Support\UsesIsolatedPostgresSchema;
use Tests\TestCase;

#[Group('pgsql')]
final class RestrictionTablesTest extends TestCase
{
    use CreatesCatalogSchema;
    use CreatesRestrictionsSchema;
    use CreatesSharedSchema;
    use UsesIsolatedPostgresSchema;


    #[Test]
    public function existing_titles_are_visible_and_have_no_admin_age(): void
    {
        $title = Title::query()->find(Title::factory()->create()->id);

        self::assertFalse($title->is_blocked);
        self::assertNull($title->admin_age_rating);
    }

    #[Test]
    public function every_configured_rule_has_an_active_row(): void
    {
        self::assertSame(
            ['blocked_title' => 10, 'explicit_content' => 20, 'age_rating' => 30],
            RestrictionRule::query()->where(RestrictionRule::FIELD_IS_ACTIVE, true)->orderBy(RestrictionRule::FIELD_PRIORITY)
                ->pluck(RestrictionRule::FIELD_PRIORITY, RestrictionRule::FIELD_CODE)->all(),
        );
        self::assertSame(['blocked_title', 'explicit_content', 'age_rating'], array_keys(config('restrictions.rules')));
    }

    #[Test]
    public function renaming_the_explicit_content_column_keeps_its_values(): void
    {
        $migration = require database_path('migrations/2026_12_30_000003_rename_is_adult_to_is_sexually_explicit_in_titles.php');
        $explicitId = Title::factory()->create([Title::FIELD_IS_SEXUALLY_EXPLICIT => true])->id;
        $ordinaryId = Title::factory()->create()->id;

        $migration->down();
        self::assertSame([$explicitId], DB::table('titles')->where('is_adult', true)->pluck('id')->all());

        $migration->up();
        self::assertFalse(Schema::hasColumn('titles', 'is_adult'));
        self::assertTrue(Title::query()->find($explicitId)->is_sexually_explicit);
        self::assertFalse(Title::query()->find($ordinaryId)->is_sexually_explicit);
    }

    #[Test]
    public function the_migrations_can_be_rolled_back(): void
    {
        foreach ([
            '2026_12_30_000004_create_restriction_rules_table.php',
            '2026_12_30_000002_add_restriction_columns_to_titles.php',
        ] as $name) {
            (require database_path('migrations/'.$name))->down();
        }

        self::assertFalse(Schema::hasTable('restriction_rules'));
        self::assertFalse(Schema::hasColumn('titles', 'is_blocked'));
        self::assertFalse(Schema::hasColumn('titles', 'admin_age_rating'));
        self::assertTrue(Schema::hasColumn('titles', 'age_rating'));
    }


    protected function setUp(): void
    {
        parent::setUp();

        $this->createSharedSchema();
        $this->createCatalogSchema();
        $this->createRestrictionsSchema();
    }
}
