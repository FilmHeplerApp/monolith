<?php

namespace Database\Factories;

use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\Enums\Title\TitleContentType;
use App\Domain\Catalog\Enums\Title\TitleFormat;
use App\Domain\Catalog\Enums\Title\TitleStatus;
use App\Domain\Catalog\Enums\Title\TitleUpdatedBy;
use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use Database\Factories\Fixtures\EmbeddingFixture;
use Database\Factories\Fixtures\TitleFixture;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;

#[UseModel(Title::class)]
class TitleFactory extends Factory
{
    private const string EN_LOCALE = 'en_US';
    private const int MIN_RELEASE_YEAR = 1950;
    private const int MAX_RELEASE_YEAR = 2026;


    public function definition(): array
    {
        return [
            Title::FIELD_UUID => fake()->uuid(),
            Title::FIELD_CANONICAL_KEY => fake()->unique()->bothify('canonical-????-####'),
            Title::FIELD_TITLE_RU => $this->generateRuTitle(),
            Title::FIELD_TITLE_EN => fake(self::EN_LOCALE)->title,
            Title::FIELD_DESCRIPTION_RU => fake()->randomElement(TitleFixture::RU_DESCRIPTIONS),
            Title::FIELD_DESCRIPTION_EN => fake(self::EN_LOCALE)->paragraphs(3, true),
            Title::FIELD_SHORT_PLOT_RU => fake()->randomElement(TitleFixture::RU_SHORT_PLOTS),
            Title::FIELD_DURATION => fake()->numberBetween(20, 180),
            Title::FIELD_RELEASE_YEAR => fake()->numberBetween(self::MIN_RELEASE_YEAR, self::MAX_RELEASE_YEAR),
            Title::FIELD_TYPE => fake()->randomElement(TitleContentType::cases()),
            Title::FIELD_STATUS => fake()->randomElement(TitleStatus::cases()),
            Title::FIELD_FORMAT => fake()->randomElement(TitleFormat::cases()),
            Title::FIELD_EPISODES => fake()->numberBetween(1, 100),
            Title::FIELD_AGE_RATING => fake()->randomElement(AgeRating::cases()),
            Title::FIELD_IS_SEXUALLY_EXPLICIT => false,
            Title::FIELD_PROVIDER_DATA => [
                'shikimori' => [
                    'score' => fake()->randomFloat(2, 0, 10),
                    'number_of_ratings' => fake()->numberBetween(0, 200000),
                    'updated_at' => '2026-10-01T09:00:00Z',
                ],
            ],
            Title::FIELD_POSTER_KEY => null,
            Title::FIELD_POSTER_THUMB_KEY => null,
            Title::FIELD_BANNER_KEY => null,
            Title::FIELD_POSTER_SOURCE_HASH => null,
            Title::FIELD_BANNER_SOURCE_HASH => null,
            Title::FIELD_RATING_AVG => fake()->randomFloat(2, 0, 9),
            Title::FIELD_RATING_COUNT => fake()->numberBetween(0, 50000),
            Title::FIELD_EMBEDDING => EmbeddingFixture::vector(),
            Title::FIELD_IS_INCOMPLETE => false,
            Title::FIELD_UPDATED_BY => fake()->randomElement(TitleUpdatedBy::cases()),
        ];
    }

    private function generateRuTitle(): string
    {
        return sprintf(
            '%s %s #%d',
            fake()->randomElement(TitleFixture::RU_ADJECTIVES),
            fake()->randomElement(TitleFixture::RU_NOUNS),
            fake()->unique()->numberBetween(1, 999999),
        );
    }
}
