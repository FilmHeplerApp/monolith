<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Application\Catalog\Contracts\CatalogBulkWriterContract;
use App\Application\Catalog\DTOs\PreparedCatalogDto;
use App\Application\Catalog\DTOs\TitleData;
use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\Enums\Title\TitleContentType;
use App\Domain\Catalog\Enums\Title\TitleStatus;
use App\Domain\Catalog\Enums\Title\TitleUpdatedBy;
use App\Domain\Catalog\ValueObjects\Shared\LocalizedText;
use App\Domain\Catalog\ValueObjects\Title\ProviderData;
use App\Domain\Catalog\ValueObjects\Title\TitleCanonicalKey;
use App\Domain\Catalog\ValueObjects\Title\TitleUuid;
use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesCatalogSchema;
use Tests\Support\UsesIsolatedPostgresSchema;
use Tests\TestCase;

#[Group('pgsql')]
final class PostgresTitleCatalogFieldsTest extends TestCase
{
    use CreatesCatalogSchema;
    use UsesIsolatedPostgresSchema;


    private const string TITLE_UUID = '018fe2f8-0a2e-7a42-b0a7-6f6f5b0f0f13';


    #[Test]
    public function provider_data_is_a_required_jsonb_column_with_an_empty_object_by_default(): void
    {
        $column = DB::selectOne(
            'select data_type, is_nullable, column_default from information_schema.columns where table_schema = current_schema() and table_name = ? and column_name = ?',
            [Title::TABLE_NAME, Title::FIELD_PROVIDER_DATA],
        );

        self::assertSame(['jsonb', 'NO', "'{}'::jsonb"], [$column->data_type, $column->is_nullable, $column->column_default]);
    }

    #[Test]
    public function another_provider_does_not_erase_the_stored_provider_data(): void
    {
        $this->writeTitle(providerData: ProviderData::create('shikimori', 8.0, 100, null));

        $this->writeTitle(providerData: ProviderData::create('tmdb', 7.1, 50, null));

        self::assertEquals([
            'shikimori' => ['score' => 8.0, 'number_of_ratings' => 100, 'updated_at' => null],
            'tmdb' => ['score' => 7.1, 'number_of_ratings' => 50, 'updated_at' => null],
        ], $this->title()->provider_data);
    }

    #[Test]
    public function a_repeated_import_replaces_the_provider_object_and_keeps_an_unknown_score_as_null(): void
    {
        $this->writeTitle(providerData: ProviderData::create('shikimori', 8.0, 100, null));
        DB::statement("update titles set provider_data = jsonb_set(provider_data, '{shikimori,obsolete}', 'true')");

        $this->writeTitle(providerData: ProviderData::create('shikimori', null, 101, null));

        $stored = $this->title()->provider_data;
        self::assertSame(['shikimori'], array_keys($stored));
        self::assertEqualsCanonicalizing(['score', 'number_of_ratings', 'updated_at'], array_keys($stored['shikimori']));
        self::assertNull($stored['shikimori']['score']);
        self::assertSame(101, $stored['shikimori']['number_of_ratings']);
    }

    #[Test]
    public function an_import_does_not_change_the_platform_rating(): void
    {
        $this->writeTitle(providerData: ProviderData::create('shikimori', 8.0, 100, null));
        DB::table(Title::TABLE_NAME)->update([Title::FIELD_RATING_AVG => 7.5, Title::FIELD_RATING_COUNT => 3]);

        $this->writeTitle(providerData: ProviderData::create('shikimori', 9.25, 120, null));

        $title = $this->title();
        self::assertSame(120, $title->provider_data['shikimori']['number_of_ratings']);
        self::assertSame(7.5, $title->rating_avg);
        self::assertSame(3, (int) $title->rating_count);
    }

    #[Test]
    public function only_a_known_age_rating_or_an_admin_changes_the_age_restriction(): void
    {
        $this->writeTitle(ageRating: AgeRating::EIGHTEEN, isSexuallyExplicit: true);

        $this->writeTitle(providerData: ProviderData::create('tmdb', 7.1, 50, null));
        $this->assertAgeRestriction(AgeRating::EIGHTEEN, true);

        $this->writeTitle(ageRating: AgeRating::SIXTEEN);
        $this->assertAgeRestriction(AgeRating::SIXTEEN, false);

        $this->writeTitle(updatedBy: TitleUpdatedBy::ADMIN);
        $this->assertAgeRestriction(null, false);

        $this->writeTitle(ageRating: AgeRating::EIGHTEEN, isSexuallyExplicit: true);
        $this->assertAgeRestriction(null, false);
    }


    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            self::markTestSkipped('This test requires PostgreSQL.');
        }

        $this->createCatalogSchema();
    }


    private function writeTitle(
        ?AgeRating     $ageRating = null,
        bool           $isSexuallyExplicit = false,
        ?ProviderData  $providerData = null,
        TitleUpdatedBy $updatedBy = TitleUpdatedBy::PROCESS,
    ): void {
        app(CatalogBulkWriterContract::class)->write(new PreparedCatalogDto(titles: [new TitleData(
            uuid: TitleUuid::createFromString(self::TITLE_UUID),
            canonicalKey: TitleCanonicalKey::createFromString('naruto|anime'),
            title: LocalizedText::create('Наруто', 'Naruto'),
            description: null,
            shortPlotRu: null,
            duration: null,
            releaseYear: null,
            type: TitleContentType::ANIME,
            status: TitleStatus::RELEASED,
            posterKey: null,
            posterThumbKey: null,
            bannerKey: null,
            posterSourceHash: null,
            bannerSourceHash: null,
            updatedBy: $updatedBy,
            ageRating: $ageRating,
            isSexuallyExplicit: $isSexuallyExplicit,
            providerData: $providerData,
        )]));
    }

    private function title(): Title
    {
        return Title::query()->sole();
    }

    private function assertAgeRestriction(?AgeRating $ageRating, bool $isSexuallyExplicit): void
    {
        $title = $this->title();

        self::assertSame($ageRating, $title->age_rating);
        self::assertSame($isSexuallyExplicit, $title->is_sexually_explicit);
    }
}
