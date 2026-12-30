<?php

declare(strict_types=1);

namespace Tests\Feature\Infrastructure\Providers\Shikimori;

use App\Application\Import\DTOs\ProviderAttribute;
use App\Application\Import\DTOs\ProviderTitleRecord;
use App\Application\Import\Enums\ProviderSource;
use App\Application\Import\Services\ProviderTitleToCandidateMapper;
use App\Domain\Catalog\Enums\Title\TitleFormat;
use App\Domain\Catalog\ValueObjects\Shared\LocalizedText;
use App\Domain\Import\Services\TitleCandidateEvaluator;
use App\Domain\Import\Services\TitleCanonicalKeyFactory;
use App\Infrastructure\Providers\Shikimori\Clients\ShikimoriProviderClient;
use App\Infrastructure\Providers\Shikimori\Exceptions\ShikimoriConfigException;
use App\Infrastructure\Providers\Shikimori\Mappers\ShikimoriTitleMapper;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\NullLogger;
use RuntimeException;
use Tests\Support\ProviderRecords;
use Tests\TestCase;

final class ShikimoriProviderClientTest extends TestCase
{
    #[Test]
    public function it_fetches_a_record_that_the_provider_mapper_can_normalize(): void
    {
        Http::fake(['*' => Http::response(['data' => ['animes' => [$this->animeRow()]]])]);

        $titles = iterator_to_array($this->client()->fetchTitles(limit: 1));

        self::assertCount(1, $titles);
        $title = $titles[0];
        self::assertInstanceOf(ProviderTitleRecord::class, $title);
        self::assertSame($this->animeRow(), $title->payload);
        $title = (new ShikimoriTitleMapper(new NullLogger))->map($title);
        self::assertSame(ProviderSource::Shikimori, $title->source);
        self::assertSame('5114', $title->externalId);
        self::assertSame('Стальной алхимик: Братство', $title->title?->getRu());
        self::assertSame('Fullmetal Alchemist: Brotherhood', $title->title?->getEn());
        self::assertSame('Описание', $title->description?->getRu());
        self::assertNull($title->description?->getEn());
        self::assertSame(2009, $title->year);
        self::assertSame(24, $title->durationMinutes);
        self::assertEqualsWithDelta(9.1, $title->rating, 0.0001);
        self::assertSame(15, $title->ratingCount);
        self::assertSame('anime', $title->type);
        self::assertSame(TitleFormat::TV, $title->format);
        self::assertSame('released', $title->status);
        self::assertSame('https://cdn.local/5114.jpg', $title->posterUrl);
        self::assertNull($title->bannerUrl);
        self::assertEquals(
            [
                new ProviderAttribute('genres', LocalizedText::create('Экшен', 'Action')),
                new ProviderAttribute('studios', LocalizedText::create(null, 'Bones')),
            ],
            $title->attributes,
        );
    }

    #[Test]
    public function it_falls_back_to_the_romanized_name_when_english_title_is_missing(): void
    {
        $row = $this->animeRow();
        $row['english'] = null;
        Http::fake(['*' => Http::response(['data' => ['animes' => [$row]]])]);

        $title = (new ShikimoriTitleMapper(new NullLogger))->map(iterator_to_array($this->client()->fetchTitles(limit: 1))[0]);

        self::assertSame('Hagane no Renkinjutsushi', $title->title?->getEn());
    }

    #[Test]
    public function it_preserves_zero_score(): void
    {
        $row = $this->animeRow();
        $row['score'] = '0.0';
        Http::fake(['*' => Http::response(['data' => ['animes' => [$row]]])]);

        self::assertSame(0.0, (new ShikimoriTitleMapper(new NullLogger))->map(iterator_to_array($this->client()->fetchTitles(limit: 1))[0])->rating);
    }

    #[Test]
    public function it_treats_zero_duration_as_missing(): void
    {
        $row = $this->animeRow();
        $row['duration'] = 0;
        Http::fake(['*' => Http::response(['data' => ['animes' => [$row]]])]);

        self::assertNull((new ShikimoriTitleMapper(new NullLogger))->map(iterator_to_array($this->client()->fetchTitles(limit: 1))[0])->durationMinutes);
    }

    #[Test]
    public function it_paginates_and_respects_limit_and_offset(): void
    {
        config()->set('shikimori.page_size', 2);
        Http::fakeSequence()
            ->push(['data' => ['animes' => [$this->animeRow('1'), $this->animeRow('2')]]])
            ->push(['data' => ['animes' => [$this->animeRow('3'), $this->animeRow('4')]]]);

        $titles = iterator_to_array($this->client()->fetchTitles(limit: 2, offset: 1));

        self::assertSame(['2', '3'], array_map(static fn (ProviderTitleRecord $title): string => $title->externalId, $titles));
        Http::assertSentCount(2);
        Http::assertSent(static function (Request $request): bool {
            return $request['variables']['page'] === 1 && $request['variables']['limit'] === 2;
        });
    }

    #[Test]
    public function it_stops_on_a_partial_page(): void
    {
        Http::fake(['*' => Http::response(['data' => ['animes' => [
            $this->animeRow('1'), $this->animeRow('2'), $this->animeRow('3'),
        ]]])]);

        self::assertCount(3, iterator_to_array($this->client()->fetchTitles(limit: 10)));
    }

    #[Test]
    public function it_finds_a_title_by_external_id(): void
    {
        Http::fake(['*' => Http::response(['data' => ['animes' => [$this->animeRow('9253')]]])]);

        $found = $this->client()->fetchTitleByExternalId('9253');

        self::assertNotNull($found);
        self::assertSame('9253', $found->externalId);
        Http::assertSent(static fn (Request $request): bool => $request['variables']['ids'] === '9253');
    }

    #[Test]
    public function it_returns_null_when_title_not_found(): void
    {
        Http::fake(['*' => Http::response(['data' => ['animes' => []]])]);

        self::assertNull($this->client()->fetchTitleByExternalId('nope'));
    }

    #[Test]
    public function it_rejects_an_invalid_limit_eagerly(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client()->fetchTitles(limit: 0);
    }

    #[Test]
    public function it_rejects_an_invalid_offset_eagerly(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client()->fetchTitles(offset: -1);
    }

    #[Test]
    #[DataProvider('formats')]
    public function it_maps_formats_before_applying_the_shared_business_rules(?string $format, bool $rejected): void
    {
        $row = [...$this->animeRow(), 'kind' => $format, 'score' => '0.0', 'duration' => 0];
        Http::fake(['*' => Http::response(['data' => ['animes' => [$row]]])]);
        $providerTitle = (new ShikimoriTitleMapper(new NullLogger))->map(iterator_to_array($this->client()->fetchTitles(1))[0]);
        $candidate = app(ProviderTitleToCandidateMapper::class)->map($providerTitle);
        self::assertSame('anime', $providerTitle->type);
        self::assertSame($format === null ? null : TitleFormat::tryFrom($format), $candidate->format);
        self::assertSame(0.0, $candidate->providerScore);
        self::assertNull($candidate->durationMinutes);
        self::assertSame($rejected, app(TitleCandidateEvaluator::class)->decide($candidate)->isRejected());
    }

    public static function formats(): array
    {
        $cases = [[null, false], ['future-format', false]];
        foreach (TitleFormat::cases() as $format) {
            $cases[] = [$format->value, in_array($format->value, ['pv', 'cm', 'music'], true)];
        }

        return $cases;
    }

    #[Test]
    public function it_preserves_tv_and_movie_as_distinct_canonical_keys(): void
    {
        $mapper = app(ProviderTitleToCandidateMapper::class);
        $rawMapper = new ShikimoriTitleMapper(new NullLogger);
        $factory = app(TitleCanonicalKeyFactory::class);
        $tv = $mapper->map($rawMapper->map(ProviderRecords::shikimori([...$this->animeRow(), 'kind' => 'tv'])));
        $movie = $mapper->map($rawMapper->map(ProviderRecords::shikimori([...$this->animeRow(), 'kind' => 'movie'])));
        self::assertNotSame($factory->create($tv)->getValue(), $factory->create($movie)->getValue());
    }

    #[Test]
    #[DataProvider('invalidResponses')]
    public function it_rejects_malformed_anime_lists(array $data): void
    {
        Http::fake(['*' => Http::response(['data' => $data])]);
        $this->expectException(RuntimeException::class);
        iterator_to_array($this->client()->fetchTitles());
    }

    public static function invalidResponses(): array
    {
        return [[[]], [['animes' => null]], [['animes' => 'invalid']], [['animes' => ['id' => '1']]], [['animes' => [[]]]], [['animes' => [['id' => '']]]]];
    }

    #[Test]
    public function it_rejects_a_repeated_non_empty_page(): void
    {
        config()->set('shikimori.page_size', 2);
        $page = ['data' => ['animes' => [$this->animeRow('1'), $this->animeRow('2')]]];
        Http::fakeSequence()->push($page)->push($page);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('repeated anime page');
        iterator_to_array($this->client()->fetchTitles(null));
    }

    #[Test]
    public function it_retries_an_empty_page_before_ending_the_catalog(): void
    {
        config()->set('shikimori.page_size', 2);
        Http::fakeSequence()
            ->push(['data' => ['animes' => [$this->animeRow('1'), $this->animeRow('2')]]])
            ->push(['data' => ['animes' => []]])
            ->push(['data' => ['animes' => [$this->animeRow('3')]]]);
        $titles = iterator_to_array($this->client()->fetchTitles(null));
        self::assertSame(['1', '2', '3'], array_column($titles, 'externalId'));
        Http::assertSentCount(3);
    }

    #[Test]
    public function it_fails_when_the_first_page_is_empty_twice(): void
    {
        Http::fakeSequence()
            ->push(['data' => ['animes' => []]])
            ->push(['data' => ['animes' => []]]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('empty first page');

        iterator_to_array($this->client()->fetchTitles(null));
    }

    #[Test]
    public function it_continues_after_a_single_empty_first_page(): void
    {
        Http::fakeSequence()
            ->push(['data' => ['animes' => []]])
            ->push(['data' => ['animes' => [$this->animeRow('1')]]]);

        $titles = iterator_to_array($this->client()->fetchTitles(null));

        self::assertSame(['1'], array_column($titles, 'externalId'));
    }

    #[Test]
    public function it_ends_quietly_on_an_empty_page_after_the_first(): void
    {
        config()->set('shikimori.page_size', 2);
        Http::fakeSequence()
            ->push(['data' => ['animes' => [$this->animeRow('1'), $this->animeRow('2')]]])
            ->push(['data' => ['animes' => []]])
            ->push(['data' => ['animes' => []]]);

        $titles = iterator_to_array($this->client()->fetchTitles(null));

        self::assertSame(['1', '2'], array_column($titles, 'externalId'));
    }

    #[Test]
    public function it_rejects_a_page_size_above_the_api_limit_before_any_request(): void
    {
        config()->set('shikimori.page_size', 51);
        Http::fake();

        try {
            $this->client()->fetchTitles(null);
            self::fail('Expected ShikimoriConfigException.');
        } catch (ShikimoriConfigException $exception) {
            self::assertStringContainsString('must not exceed 50', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    #[Test]
    public function it_accepts_the_maximum_page_size(): void
    {
        config()->set('shikimori.page_size', 50);
        Http::fake(['*' => Http::response(['data' => ['animes' => [$this->animeRow('1')]]])]);

        self::assertCount(1, iterator_to_array($this->client()->fetchTitles(null)));
        Http::assertSent(static fn (Request $request): bool => $request['variables']['limit'] === 50);
    }


    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
    }


    private function client(): ShikimoriProviderClient
    {
        return app(ShikimoriProviderClient::class);
    }


    private function animeRow(string $id = '5114'): array
    {
        return [
            'id' => $id,
            'name' => 'Hagane no Renkinjutsushi',
            'russian' => 'Стальной алхимик: Братство',
            'english' => 'Fullmetal Alchemist: Brotherhood',
            'description' => 'Описание',
            'kind' => 'tv',
            'status' => 'released',
            'score' => '9.1',
            'duration' => 24,
            'airedOn' => ['year' => 2009],
            'releasedOn' => ['year' => null],
            'poster' => ['originalUrl' => 'https://cdn.local/5114.jpg'],
            'genres' => [
                ['id' => '1', 'name' => 'Action', 'russian' => 'Экшен', 'kind' => 'genre'],
            ],
            'studios' => [['id' => '1', 'name' => 'Bones']],
            'scoresStats' => [
                ['score' => 10, 'count' => 10],
                ['score' => 9, 'count' => 5],
            ],
        ];
    }
}
