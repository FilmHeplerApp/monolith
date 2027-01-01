<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Bulk\Catalog;

use App\Application\Catalog\DTOs\TitleData;
use App\Domain\Catalog\Enums\Title\TitleUpdatedBy;
use App\Domain\Catalog\ValueObjects\Title\ProviderData;
use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\DB;
use JsonException;

class TitleBulkWriter
{
    private const int CHUNK_SIZE = 1000;
    private const string UTC_FORMAT = 'Y-m-d\TH:i:s\Z';


    /** @param list<TitleData> $titleData */
    public function write(array $titleData): void
    {
        if ($titleData === []) {
            return;
        }

        $now = now();

        foreach (array_chunk($titleData, self::CHUNK_SIZE) as $dtoChunk) {
            DB::table(Title::TABLE_NAME)->upsert(
                $this->unpackTitleData($dtoChunk, $now),
                [Title::FIELD_CANONICAL_KEY],
                [
                    Title::FIELD_TITLE_RU,
                    Title::FIELD_TITLE_EN,
                    Title::FIELD_DESCRIPTION_RU => $this->preserveAdminValue(Title::FIELD_DESCRIPTION_RU),
                    Title::FIELD_DESCRIPTION_EN => $this->preserveAdminValue(Title::FIELD_DESCRIPTION_EN),
                    Title::FIELD_SHORT_PLOT_RU => $this->preserveOnImport(Title::FIELD_SHORT_PLOT_RU),
                    Title::FIELD_DURATION,
                    Title::FIELD_RELEASE_YEAR,
                    Title::FIELD_TYPE,
                    Title::FIELD_STATUS,
                    Title::FIELD_FORMAT,
                    Title::FIELD_EPISODES,
                    Title::FIELD_AGE_RATING => $this->preserveAgeRestriction(Title::FIELD_AGE_RATING),
                    Title::FIELD_IS_SEXUALLY_EXPLICIT => $this->preserveAgeRestriction(Title::FIELD_IS_SEXUALLY_EXPLICIT),
                    Title::FIELD_PROVIDER_DATA => $this->mergeProviderData(),
                    Title::FIELD_IS_INCOMPLETE => $this->preserveAdminValue(Title::FIELD_IS_INCOMPLETE),
                    Title::FIELD_UPDATED_BY => $this->preserveAdminValue(Title::FIELD_UPDATED_BY),
                    Title::FIELD_LAST_SYNCED_AT => $this->syncTimestamp(),
                    Title::FIELD_UPDATED_AT,
                ],
            );
        }
    }

    /**
     * @param  list<string>  $canonicalKeys
     * @return array<string, array{id: int, contentTypeCode: string}>
     */
    public function getStoredTitlesByCanonicalKeys(array $canonicalKeys): array
    {
        if ($canonicalKeys === []) {
            return [];
        }

        $storedTitlesByCanonicalKey = [];

        foreach (array_chunk(array_values(array_unique($canonicalKeys)), self::CHUNK_SIZE) as $chunk) {
            $rows = DB::table(Title::TABLE_NAME)
                ->whereIn(Title::FIELD_CANONICAL_KEY, $chunk)
                ->get([
                    Title::FIELD_ID,
                    Title::FIELD_CANONICAL_KEY,
                    Title::FIELD_TYPE,
                ]);

            foreach ($rows as $row) {
                $storedTitlesByCanonicalKey[(string) $row->{Title::FIELD_CANONICAL_KEY}] = [
                    'id' => (int) $row->{Title::FIELD_ID},
                    'contentTypeCode' => (string) $row->{Title::FIELD_TYPE},
                ];
            }
        }

        return $storedTitlesByCanonicalKey;
    }


    /**
     * @param list<TitleData> $dtoChunk
     * @return list<array<string, mixed>>
     * @throws JsonException
     */
    private function unpackTitleData(array $dtoChunk, DateTimeInterface $now): array
    {
        $rows = [];

        foreach ($dtoChunk as $titleData) {
            $rows[] = [
                Title::FIELD_UUID => $titleData->uuid->getValue(),
                Title::FIELD_CANONICAL_KEY => $titleData->canonicalKey->getValue(),
                Title::FIELD_TITLE_RU => $titleData->title->getRu(),
                Title::FIELD_TITLE_EN => $titleData->title->getEn(),
                Title::FIELD_DESCRIPTION_RU => $titleData->description?->getRu(),
                Title::FIELD_DESCRIPTION_EN => $titleData->description?->getEn(),
                Title::FIELD_SHORT_PLOT_RU => $titleData->shortPlotRu,
                Title::FIELD_DURATION => $titleData->duration?->getMinutes(),
                Title::FIELD_RELEASE_YEAR => $titleData->releaseYear?->getYear(),
                Title::FIELD_TYPE => $titleData->type->value,
                Title::FIELD_STATUS => $titleData->status->value,
                Title::FIELD_FORMAT => $titleData->format?->value,
                Title::FIELD_EPISODES => $titleData->episodes,
                Title::FIELD_AGE_RATING => $titleData->ageRating?->value,
                Title::FIELD_IS_SEXUALLY_EXPLICIT => $titleData->isSexuallyExplicit,
                Title::FIELD_PROVIDER_DATA => $this->providerDataJson($titleData->providerData),
                Title::FIELD_POSTER_KEY => $titleData->posterKey,
                Title::FIELD_POSTER_THUMB_KEY => $titleData->posterThumbKey,
                Title::FIELD_BANNER_KEY => $titleData->bannerKey,
                Title::FIELD_POSTER_SOURCE_HASH => $titleData->posterSourceHash,
                Title::FIELD_BANNER_SOURCE_HASH => $titleData->bannerSourceHash,
                Title::FIELD_IS_INCOMPLETE => $titleData->isIncomplete,
                Title::FIELD_UPDATED_BY => $titleData->updatedBy->value,
                Title::FIELD_LAST_SYNCED_AT => $titleData->updatedBy === TitleUpdatedBy::PROCESS ? $now : null,
                Title::FIELD_CREATED_AT => $now,
                Title::FIELD_UPDATED_AT => $now,
            ];
        }

        return $rows;
    }

    /**
     * @throws JsonException
     */
    private function providerDataJson(?ProviderData $providerData): string
    {
        $data = $providerData === null ? [] : [
            $providerData->getSource() => [
                'score' => $providerData->getScore(),
                'number_of_ratings' => $providerData->getNumberOfRatings(),
                'updated_at' => $providerData->getUpdatedAt()?->setTimezone(new DateTimeZone('UTC'))->format(self::UTC_FORMAT),
            ],
        ];

        return json_encode((object) $data, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
    }

    private function mergeProviderData(): Expression
    {
        $grammar = DB::connection()->getQueryGrammar();
        $stored = $grammar->wrap(Title::TABLE_NAME.'.'.Title::FIELD_PROVIDER_DATA);
        $incoming = $grammar->wrap('excluded.'.Title::FIELD_PROVIDER_DATA);

        return DB::raw(DB::connection()->getDriverName() === 'pgsql'
            ? "$stored || $incoming"
            : "json_patch($stored, $incoming)");
    }

    private function preserveAdminValue(string $column): Expression
    {
        $grammar = DB::connection()->getQueryGrammar();
        $stored = $grammar->wrap(Title::TABLE_NAME.'.'.$column);
        $incoming = $grammar->wrap('excluded.'.$column);
        $storedAuthor = $grammar->wrap(Title::TABLE_NAME.'.'.Title::FIELD_UPDATED_BY);
        $incomingAuthor = $grammar->wrap('excluded.'.Title::FIELD_UPDATED_BY);
        $admin = TitleUpdatedBy::ADMIN->value;
        $process = TitleUpdatedBy::PROCESS->value;

        return DB::raw("CASE WHEN $storedAuthor = '$admin' AND $incomingAuthor = '$process' THEN $stored ELSE $incoming END");
    }

    private function preserveAgeRestriction(string $column): Expression
    {
        $grammar = DB::connection()->getQueryGrammar();
        $stored = $grammar->wrap(Title::TABLE_NAME.'.'.$column);
        $incoming = $grammar->wrap('excluded.'.$column);
        $incomingAgeRating = $grammar->wrap('excluded.'.Title::FIELD_AGE_RATING);
        $storedAuthor = $grammar->wrap(Title::TABLE_NAME.'.'.Title::FIELD_UPDATED_BY);
        $incomingAuthor = $grammar->wrap('excluded.'.Title::FIELD_UPDATED_BY);
        $admin = TitleUpdatedBy::ADMIN->value;
        $process = TitleUpdatedBy::PROCESS->value;

        return DB::raw("CASE WHEN $incomingAuthor = '$process' AND ($storedAuthor = '$admin' OR $incomingAgeRating IS NULL) THEN $stored ELSE $incoming END");
    }

    private function preserveOnImport(string $column): Expression
    {
        $grammar = DB::connection()->getQueryGrammar();
        $stored = $grammar->wrap(Title::TABLE_NAME.'.'.$column);
        $incoming = $grammar->wrap('excluded.'.$column);
        $incomingAuthor = $grammar->wrap('excluded.'.Title::FIELD_UPDATED_BY);
        $process = TitleUpdatedBy::PROCESS->value;

        return DB::raw("CASE WHEN $incomingAuthor = '$process' THEN $stored ELSE $incoming END");
    }

    private function syncTimestamp(): Expression
    {
        $grammar = DB::connection()->getQueryGrammar();
        $stored = $grammar->wrap(Title::TABLE_NAME.'.'.Title::FIELD_LAST_SYNCED_AT);
        $incoming = $grammar->wrap('excluded.'.Title::FIELD_LAST_SYNCED_AT);
        $incomingAuthor = $grammar->wrap('excluded.'.Title::FIELD_UPDATED_BY);
        $process = TitleUpdatedBy::PROCESS->value;

        return DB::raw("CASE WHEN $incomingAuthor = '$process' THEN $incoming ELSE $stored END");
    }
}
