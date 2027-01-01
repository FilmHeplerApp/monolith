<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers\Mock;

use App\Application\Import\Contracts\ProviderClientContract;
use App\Application\Import\DTOs\ProviderAttribute;
use App\Application\Import\DTOs\ProviderTitleRecord;
use App\Application\Import\Enums\ProviderSource;
use App\Application\Import\Exceptions\ProviderException;
use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\ValueObjects\Shared\LocalizedText;
use DateTimeImmutable;
use Generator;
use InvalidArgumentException;

final class MockProviderClient implements ProviderClientContract
{
    private array $titles;
    private ?ProviderException $failure = null;
    private int $failAfter = 0;


    public function __construct(?array $titles = null)
    {
        $this->titles = $titles ?? self::defaultFixtures();
    }

    public function source(): ProviderSource
    {
        return ProviderSource::Mock;
    }

    public function fetchTitles(?int $limit = 50, int $offset = 0): Generator
    {
        if ($limit !== null && $limit < 1) {
            throw new InvalidArgumentException("Fetch limit must be >= 1 or null, got {$limit}.");
        }

        if ($offset < 0) {
            throw new InvalidArgumentException("Fetch offset must be >= 0, got {$offset}.");
        }

        return $this->iterateTitles($limit, $offset);
    }

    public function fetchTitleByExternalId(string $externalId): ?ProviderTitleRecord
    {
        if ($this->failure !== null && $this->failAfter === 0) {
            throw $this->failure;
        }

        return array_find(
            $this->titles,
            static fn (ProviderTitleRecord $title): bool => $title->externalId === $externalId,
        );
    }

    public function failWith(ProviderException $exception, int $afterItems = 0): void
    {
        $available = count($this->titles);

        if ($afterItems < 0) {
            throw new InvalidArgumentException("Failure offset must be >= 0, got {$afterItems}.");
        }

        if ($afterItems >= $available) {
            throw new InvalidArgumentException(
                "Failure configured after {$afterItems} item(s), but the mock holds only {$available}; it would never be reached."
            );
        }

        $this->failure = $exception;
        $this->failAfter = $afterItems;
    }


    private function iterateTitles(?int $limit, int $offset): Generator
    {
        $yielded = 0;

        foreach (array_slice($this->titles, $offset) as $title) {
            if ($limit !== null && $yielded >= $limit) {
                return;
            }

            if ($this->failure !== null && $yielded >= $this->failAfter) {
                throw $this->failure;
            }

            yield $title;
            $yielded++;
        }
    }

    private static function attributes(string $code, string ...$names): array
    {
        return array_map(
            static fn (string $name): ProviderAttribute => new ProviderAttribute($code, LocalizedText::create(null, $name)),
            $names,
        );
    }

    private static function defaultFixtures(): array
    {
        return [
            ...self::completeFixtures(),
            self::fixtureWithDuplicatedExternalId(),
            ...self::incompleteFixtures(),
            ...self::invalidFixtures(),
        ];
    }

    private static function completeFixtures(): array
    {
        return [
            self::fixture(
                externalId: '5114',
                titleRu: 'Стальной алхимик: Братство',
                titleEn: 'Fullmetal Alchemist: Brotherhood',
                descriptionRu: 'Два брата ищут философский камень, чтобы вернуть тела.',
                descriptionEn: 'Two brothers search for the Philosopher Stone to restore their bodies.',
                genres: ['action', 'adventure', 'drama'],
                studios: ['Bones'],
                year: 2009,
                rating: 9.1,
                ratingCount: 100000,
                posterUrl: 'https://mock.local/posters/5114.jpg',
                episodes: 64,
                ageRating: AgeRating::SIXTEEN,
                updatedAt: new DateTimeImmutable('2026-10-01T09:00:00Z'),
            ),
            self::fixture(
                externalId: '1',
                titleRu: 'Ковбой Бибоп',
                titleEn: 'Cowboy Bebop',
                descriptionRu: 'Команда охотников за головами бороздит Солнечную систему.',
                genres: ['action', 'sci-fi'],
                studios: ['Sunrise'],
                year: 1998,
                rating: 8.8,
                ratingCount: 75000,
                posterUrl: 'https://mock.local/posters/1.jpg',
                episodes: 26,
                ageRating: AgeRating::EIGHTEEN,
                updatedAt: new DateTimeImmutable('2026-10-01T09:00:00Z'),
            ),
            self::fixture(
                externalId: '9253',
                titleRu: 'Врата Штейна',
                titleEn: 'Steins;Gate',
                descriptionRu: 'Группа друзей случайно изобретает способ отправлять сообщения в прошлое.',
                genres: ['sci-fi', 'thriller'],
                studios: ['White Fox'],
                year: 2011,
                rating: 9.0,
                ratingCount: 90000,
                posterUrl: 'https://mock.local/posters/9253.jpg',
                episodes: 24,
                ageRating: AgeRating::TWELVE,
                updatedAt: new DateTimeImmutable('2026-10-01T09:00:00Z'),
            ),
            self::fixture(
                externalId: '52991',
                titleRu: 'Магическая битва',
                titleEn: 'Jujutsu Kaisen',
                descriptionRu: 'Старшеклассник глотает проклятый артефакт и попадает в школу магов.',
                genres: ['action', 'fantasy'],
                studios: ['MAPPA'],
                year: 2023,
                rating: 8.6,
                ratingCount: null,
                posterUrl: 'https://mock.local/posters/52991.jpg',
                status: 'ongoing',
            ),
        ];
    }

    private static function incompleteFixtures(): array
    {
        return [
            self::fixture(
                externalId: '48926',
                titleRu: null,
                titleEn: 'Bocchi the Rock!',
                descriptionRu: null,
                genres: ['music', 'comedy'],
                studios: ['CloverWorks'],
                year: 2022,
                durationMinutes: null,
                rating: null,
                ratingCount: null,
                posterUrl: 'https://mock.local/posters/48926.jpg',
            ),
            self::fixture(
                externalId: '30123',
                titleRu: 'Забытое старое кино',
                titleEn: null,
                descriptionRu: null,
                genres: [],
                year: 1975,
                durationMinutes: null,
                rating: null,
                ratingCount: null,
            ),
            self::fixture(
                externalId: '58567',
                titleRu: null,
                titleEn: 'Untitled Announced Project',
                descriptionRu: null,
                genres: [],
                year: null,
                durationMinutes: null,
                rating: null,
                ratingCount: null,
                status: 'announced',
                ageRating: AgeRating::EIGHTEEN,
                isSexuallyExplicit: true,
            ),
            self::fixture(
                externalId: '999999',
                titleRu: null,
                titleEn: null,
                descriptionRu: null,
                genres: [],
                year: null,
                durationMinutes: null,
                rating: null,
                ratingCount: null,
            ),
        ];
    }

    private static function invalidFixtures(): array
    {
        return [
            self::fixtureWithUnknownType(),
            self::fixtureWithUnknownStatus(),
            self::fixtureWithMissingTitle(),
            self::fixtureWithOutOfRangeRating(),
            self::fixtureWithNonPositiveDuration(),
            self::fixtureWithHtmlDescription(),
        ];
    }

    private static function fixtureWithUnknownType(): ProviderTitleRecord
    {
        return self::fixture(externalId: '900001', type: 'unknown');
    }

    private static function fixtureWithUnknownStatus(): ProviderTitleRecord
    {
        return self::fixture(externalId: '900002', status: 'unknown');
    }

    private static function fixtureWithMissingTitle(): ProviderTitleRecord
    {
        return self::fixture(externalId: '900006', titleRu: null, titleEn: null);
    }

    private static function fixtureWithOutOfRangeRating(): ProviderTitleRecord
    {
        return self::fixture(externalId: '900003', rating: 11.0);
    }

    private static function fixtureWithNonPositiveDuration(): ProviderTitleRecord
    {
        return self::fixture(externalId: '900004', durationMinutes: 0);
    }

    private static function fixtureWithHtmlDescription(): ProviderTitleRecord
    {
        return self::fixture(
            externalId: '900005',
            descriptionRu: '<p>Описание со <strong>встроенным HTML</strong>.</p>',
        );
    }

    private static function fixtureWithDuplicatedExternalId(): ProviderTitleRecord
    {
        return self::fixture(
            externalId: '5114',
            titleRu: 'Дубликат Стального алхимика',
            titleEn: 'Fullmetal Alchemist Duplicate',
        );
    }

    private static function fixture(
        string             $externalId,
        ?string            $titleRu = 'Тестовый тайтл',
        ?string            $titleEn = 'Test title',
        ?string            $descriptionRu = 'Тестовое описание.',
        ?string            $descriptionEn = null,
        array              $genres = ['test'],
        array              $studios = [],
        ?int               $year = 2024,
        ?int               $durationMinutes = 24,
        ?float             $rating = 7.5,
        ?int               $ratingCount = 100,
        ?string            $posterUrl = null,
        ?string            $bannerUrl = null,
        string             $type = 'anime',
        string             $status = 'released',
        ?int               $episodes = null,
        ?AgeRating         $ageRating = null,
        bool               $isSexuallyExplicit = false,
        ?DateTimeImmutable $updatedAt = null,
    ): ProviderTitleRecord {
        return new ProviderTitleRecord(
            source: ProviderSource::Mock,
            externalId: $externalId,
            payload: [
                'title' => LocalizedText::create($titleRu, $titleEn),
                'description' => LocalizedText::create($descriptionRu, $descriptionEn),
                'year' => $year,
                'durationMinutes' => $durationMinutes,
                'rating' => $rating,
                'posterUrl' => $posterUrl,
                'bannerUrl' => $bannerUrl,
                'type' => $type,
                'status' => $status,
                'ratingCount' => $ratingCount,
                'episodes' => $episodes,
                'ageRating' => $ageRating,
                'isSexuallyExplicit' => $isSexuallyExplicit,
                'providerUpdatedAt' => $updatedAt,
                'attributes' => [
                    ...self::attributes('genres', ...$genres),
                    ...self::attributes('studios', ...$studios),
                ],
            ],
        );
    }
}
