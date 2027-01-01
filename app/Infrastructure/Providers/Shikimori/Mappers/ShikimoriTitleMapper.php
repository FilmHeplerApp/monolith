<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers\Shikimori\Mappers;

use App\Application\Import\Contracts\ProviderTitleMapperContract;
use App\Application\Import\DTOs\ProviderAttribute;
use App\Application\Import\DTOs\ProviderTitle;
use App\Application\Import\DTOs\ProviderTitleRecord;
use App\Application\Import\Enums\ProviderSource;
use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\Enums\Title\TitleContentType;
use App\Domain\Catalog\Enums\Title\TitleFormat;
use App\Domain\Catalog\ValueObjects\Shared\LocalizedText;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;

final class ShikimoriTitleMapper implements ProviderTitleMapperContract
{
    private const string EXPLICIT_RATING = 'rx';
    private const string UNRATED = 'none';
    private const array AGE_RATINGS = [
        'g' => AgeRating::ZERO,
        'pg' => AgeRating::SIX,
        'pg_13' => AgeRating::TWELVE,
        'r' => AgeRating::SIXTEEN,
        'r_plus' => AgeRating::EIGHTEEN,
        self::EXPLICIT_RATING => AgeRating::EIGHTEEN,
    ];


    private array $reportedRatings = [];


    public function __construct(private readonly LoggerInterface $logger) {}

    public function source(): ProviderSource
    {
        return ProviderSource::Shikimori;
    }

    public function map(ProviderTitleRecord $record): ProviderTitle
    {
        if ($record->source !== $this->source()) {
            throw new InvalidArgumentException('Shikimori mapper requires a Shikimori record.');
        }
        $row = $record->payload;
        $status = strtolower($this->cleanString($row['status'] ?? null) ?? '');
        $kind = $this->cleanString($row['kind'] ?? null);
        $rating = strtolower($this->cleanString($row['rating'] ?? null) ?? self::UNRATED);

        return new ProviderTitle(
            source: ProviderSource::Shikimori,
            externalId: $record->externalId,
            title: LocalizedText::create(
                $this->cleanString($row['russian'] ?? null),
                $this->cleanString($row['english'] ?? null) ?? $this->cleanString($row['name'] ?? null),
            ),
            description: LocalizedText::create(
                $this->cleanString($row['description'] ?? null),
                null,
            ),
            year: $this->nullableInt(data_get($row, 'airedOn.year')) ?? $this->nullableInt(data_get($row, 'releasedOn.year')),
            durationMinutes: $this->nullablePositiveInt($row['duration'] ?? null),
            rating: $this->nullableFloat($row['score'] ?? null),
            posterUrl: $this->cleanString(data_get($row, 'poster.originalUrl')),
            bannerUrl: null,
            type: TitleContentType::ANIME->value,
            status: $status === 'anons' ? 'announced' : $status,
            format: $kind === null ? null : TitleFormat::tryFrom(strtolower($kind)),
            ratingCount: $this->ratingCount($row['scoresStats'] ?? []),
            attributes: [
                ...$this->mapTaxonomy($row['genres'] ?? []),
                ...$this->mapStudios($row['studios'] ?? []),
            ],
            episodes: $this->mapEpisodes($row['episodes'] ?? null),
            ageRating: $this->mapAgeRating($rating),
            isSexuallyExplicit: $rating === self::EXPLICIT_RATING,
            providerUpdatedAt: $this->mapUpdatedAt($row['updatedAt'] ?? null),
        );
    }


    private function mapEpisodes(mixed $value): ?int
    {
        return is_int($value) && $value > 0 ? $value : null;
    }

    private function mapAgeRating(string $rating): ?AgeRating
    {
        $ageRating = self::AGE_RATINGS[$rating] ?? null;

        if ($ageRating === null && $rating !== self::UNRATED && !isset($this->reportedRatings[$rating])) {
            $this->reportedRatings[$rating] = true;
            $this->logger->notice('Unknown Shikimori age rating.', ['rating' => $rating]);
        }

        return $ageRating;
    }

    private function mapUpdatedAt(mixed $value): ?DateTimeImmutable
    {
        $value = $this->cleanString($value);

        if ($value === null) {
            return null;
        }

        $updatedAt = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $value);

        if ($updatedAt === false || DateTimeImmutable::getLastErrors() !== false) {
            return null;
        }

        return $updatedAt->setTimezone(new DateTimeZone('UTC'));
    }

    private function mapTaxonomy(mixed $items): array
    {
        $attributes = [];

        foreach ($this->objectsOf($items) as $item) {
            $attributes[] = new ProviderAttribute(
                code: match (strtolower($this->cleanString($item['kind'] ?? null) ?? 'genre')) {
                    'genre' => 'genres',
                    'demographic' => 'target_audience',
                    default => 'tags',
                },
                value: LocalizedText::create(
                    $this->cleanString($item['russian'] ?? null),
                    $this->cleanString($item['name'] ?? null),
                ),
            );
        }

        return $attributes;
    }

    private function mapStudios(mixed $studios): array
    {
        $attributes = [];

        foreach ($this->objectsOf($studios) as $studio) {
            $attributes[] = new ProviderAttribute(
                code: 'studios',
                value: LocalizedText::create(null, $this->cleanString($studio['name'] ?? null)),
            );
        }

        return $attributes;
    }

    private function ratingCount(mixed $stats): ?int
    {
        $counts = array_filter(
            array_map(fn (array $stat): ?int => $this->nullableInt($stat['count'] ?? null), $this->objectsOf($stats)),
            static fn (?int $count): bool => $count !== null,
        );

        $sum = array_sum($counts);

        return $counts === [] || !is_int($sum) ? null : $sum;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function objectsOf(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            return [];
        }

        return array_values(array_filter(
            $value,
            static fn (mixed $item): bool => is_array($item) && $item !== [] && !array_is_list($item),
        ));
    }

    private function cleanString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function nullableInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        $number = $this->nullableFloat($value);

        return $number === null || $number < PHP_INT_MIN || $number >= PHP_INT_MAX ? null : (int) $number;
    }

    private function nullablePositiveInt(mixed $value): ?int
    {
        $value = $this->nullableInt($value);

        return $value !== null && $value > 0 ? $value : null;
    }

    private function nullableFloat(mixed $value): ?float
    {
        $number = match (true) {
            is_int($value), is_float($value) => (float) $value,
            is_string($value) && is_numeric(trim($value)) => (float) trim($value),
            default => null,
        };

        return $number !== null && is_finite($number) ? $number : null;
    }
}
