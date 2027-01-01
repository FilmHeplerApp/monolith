<?php

declare(strict_types=1);

namespace Tests\Feature\Restrictions;

use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Restrictions\Title\DTOs\TitleVisibilityCriteria;
use App\Domain\Restrictions\Title\Rules\AgeRatingRule;
use App\Domain\Restrictions\Title\Rules\BlockedTitleRule;
use App\Domain\Restrictions\Title\Rules\ExplicitContentRule;
use App\Domain\Restrictions\Title\Services\TitleVisibilityCriteriaBuilder;
use App\Domain\Users\Enums\User\UserRole;
use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use App\Infrastructure\Persistence\Eloquent\Restrictions\TitleVisibilityQueryApplier;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\CreatesCatalogSchema;
use Tests\Support\UsesIsolatedPostgresSchema;
use Tests\TestCase;

#[Group('pgsql')]
final class TitleVisibilityQueryApplierTest extends TestCase
{
    use CreatesCatalogSchema;
    use UsesIsolatedPostgresSchema;


    private const array TITLES = [
        'admin-lowered' => [Title::FIELD_AGE_RATING => 18, Title::FIELD_ADMIN_AGE_RATING => 6],
        'admin-raised' => [Title::FIELD_AGE_RATING => 6, Title::FIELD_ADMIN_AGE_RATING => 18],
        'blocked' => [Title::FIELD_AGE_RATING => 0, Title::FIELD_IS_BLOCKED => true],
        'explicit' => [Title::FIELD_AGE_RATING => 18, Title::FIELD_IS_SEXUALLY_EXPLICIT => true],
        'rated-12' => [Title::FIELD_AGE_RATING => 12],
        'rated-18' => [Title::FIELD_AGE_RATING => 18],
        'unknown' => [Title::FIELD_AGE_RATING => null],
    ];


    public static function viewers(): iterable
    {
        yield 'child' => [new Viewer(1, 11, UserRole::USER, false), ['admin-lowered', 'unknown']];
        yield 'teenager' => [new Viewer(1, 17, UserRole::USER, false), ['admin-lowered', 'rated-12', 'unknown']];
        yield 'unknown age' => [new Viewer(1, null, UserRole::USER, false), ['admin-lowered', 'rated-12', 'unknown']];
        yield 'grown-up' => [new Viewer(1, 30, UserRole::USER, false), ['admin-lowered', 'admin-raised', 'rated-12', 'rated-18', 'unknown']];
        yield 'grown-up with explicit content' => [new Viewer(1, 30, UserRole::USER, true), ['admin-lowered', 'admin-raised', 'explicit', 'rated-12', 'rated-18', 'unknown']];
        yield 'moderator of 17' => [new Viewer(1, 17, UserRole::MODERATOR, false), ['admin-lowered', 'blocked', 'rated-12', 'unknown']];
        yield 'administrator' => [Viewer::administrator(), array_keys(self::TITLES)];
    }

    #[Test]
    #[DataProvider('viewers')]
    public function it_selects_exactly_the_titles_the_viewer_may_see(Viewer $viewer, array $expected): void
    {
        $criteria = (new TitleVisibilityCriteriaBuilder([new BlockedTitleRule, new ExplicitContentRule, new AgeRatingRule]))->build($viewer);

        self::assertSame($expected, $this->visible($criteria));
    }

    #[Test]
    public function it_can_exclude_titles_without_an_age_rating(): void
    {
        self::assertSame(['admin-lowered', 'admin-raised', 'blocked', 'explicit', 'rated-12', 'rated-18'], $this->visible(
            TitleVisibilityCriteria::permissive()->withExcludeUnknownAgeRating(),
        ));
    }

    #[Test]
    #[TestWith(['rated-12', ['rated-12']])]
    #[TestWith(['rated-18', []])]
    public function it_supports_a_table_alias_and_keeps_other_conditions(string $key, array $expected): void
    {
        $query = DB::table(Title::TABLE_NAME, 't')->where('t.'.Title::FIELD_CANONICAL_KEY, $key);

        (new TitleVisibilityQueryApplier)->apply($query, TitleVisibilityCriteria::permissive()->withMaxAgeRating(12)->withExcludeSexuallyExplicitContent()->withExcludeBlocked(), 't');

        self::assertSame($expected, $query->pluck('t.'.Title::FIELD_CANONICAL_KEY)->all());
    }


    protected function setUp(): void
    {
        parent::setUp();

        $this->createCatalogSchema();

        foreach (self::TITLES as $key => $attributes) {
            Title::factory()->create([Title::FIELD_CANONICAL_KEY => $key, ...$attributes]);
        }
    }


    /**
     * @return list<string>
     */
    private function visible(TitleVisibilityCriteria $criteria): array
    {
        $query = Title::query();
        (new TitleVisibilityQueryApplier)->apply($query, $criteria);

        return $query->pluck(Title::FIELD_CANONICAL_KEY)->sort()->values()->all();
    }
}
