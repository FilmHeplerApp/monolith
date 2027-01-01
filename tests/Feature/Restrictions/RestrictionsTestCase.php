<?php

declare(strict_types=1);

namespace Tests\Feature\Restrictions;

use App\Application\Catalog\Contracts\CatalogBulkWriterContract;
use App\Application\Catalog\DTOs\PreparedCatalogDto;
use App\Application\Catalog\DTOs\TitleData;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Application\Shared\DTOs\AdminActor;
use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\Enums\Title\TitleContentType;
use App\Domain\Catalog\Enums\Title\TitleStatus;
use App\Domain\Catalog\Enums\Title\TitleUpdatedBy;
use App\Domain\Catalog\ValueObjects\Shared\LocalizedText;
use App\Domain\Catalog\ValueObjects\Title\TitleCanonicalKey;
use App\Domain\Catalog\ValueObjects\Title\TitleUuid;
use App\Domain\Users\Enums\User\UserRole;
use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use App\Infrastructure\Persistence\Eloquent\Models\Shared\AdminAuditLog;
use Closure;
use RuntimeException;
use Tests\Feature\Http\Auth\AuthApiTestCase;
use Tests\Support\CreatesCatalogSchema;
use Tests\Support\CreatesRestrictionsSchema;
use Tests\Support\CreatesSharedSchema;

abstract class RestrictionsTestCase extends AuthApiTestCase
{
    use CreatesCatalogSchema;
    use CreatesRestrictionsSchema;
    use CreatesSharedSchema;


    protected const string UNKNOWN_UUID = '018fe2f8-0a2e-7a42-b0a7-6f6f5b0f0f13';
    protected const string IP_ADDRESS = '192.0.2.10';
    protected const string REQUEST_ID = 'request-1';


    protected function setUp(): void
    {
        parent::setUp();

        $this->createSharedSchema();
        $this->createCatalogSchema();
        $this->createRestrictionsSchema();
    }

    protected function createTitle(array $attributes = []): Title
    {
        return Title::factory()->create([Title::FIELD_AGE_RATING => 12, ...$attributes]);
    }

    protected function createActor(): AdminActor
    {
        return new AdminActor((int) $this->createUser(role: UserRole::ADMIN)->id, self::IP_ADDRESS, self::REQUEST_ID);
    }

    protected function uuidOf(Title $title): TitleUuid
    {
        return TitleUuid::createFromString($title->uuid);
    }

    protected function import(Title $title, AgeRating $ageRating): void
    {
        $this->app->make(CatalogBulkWriterContract::class)->write(new PreparedCatalogDto(titles: [new TitleData(
            uuid: TitleUuid::createFromString($title->uuid),
            canonicalKey: TitleCanonicalKey::createFromString($title->canonical_key),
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
            updatedBy: TitleUpdatedBy::PROCESS,
            ageRating: $ageRating,
            isSexuallyExplicit: false,
            providerData: null,
        )]));
    }

    protected function runInRolledBackTransaction(Closure $work): void
    {
        try {
            $this->app->make(TransactionRunnerContract::class)->run(static function () use ($work): never {
                $work();

                throw new RuntimeException('Rolled back.');
            });
        } catch (RuntimeException $exception) {
            self::assertSame('Rolled back.', $exception->getMessage());
        }
    }

    /**
     * @return list<array{string, string, array}>
     */
    protected function auditEntries(): array
    {
        return AdminAuditLog::query()->orderBy(AdminAuditLog::FIELD_ID)->get()
            ->map(static fn (AdminAuditLog $entry): array => [$entry->action, $entry->target_id, $entry->payload])
            ->all();
    }
}
