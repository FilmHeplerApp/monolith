<?php

namespace App\Infrastructure\Persistence\Eloquent\Models\Catalog;

use App\Domain\Catalog\Enums\Title\AgeRating;
use App\Domain\Catalog\Enums\Title\TitleContentType;
use App\Domain\Catalog\Enums\Title\TitleFormat;
use App\Domain\Catalog\Enums\Title\TitleStatus;
use App\Domain\Catalog\Enums\Title\TitleUpdatedBy;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $uuid
 * @property string $canonical_key
 * @property string $title_ru
 * @property string|null $title_en
 * @property string|null $description_ru
 * @property string|null $description_en
 * @property string|null $short_plot_ru
 * @property int|null $duration
 * @property int|null $release_year
 * @property string $type
 * @property string $status
 * @property TitleFormat|null $format
 * @property int|null $episodes
 * @property AgeRating|null $age_rating
 * @property bool $is_sexually_explicit
 * @property bool $is_blocked
 * @property AgeRating|null $admin_age_rating
 * @property array<string, array{score: float|null, number_of_ratings: int|null, updated_at: string|null}> $provider_data
 * @property string|null $poster_key
 * @property string|null $poster_thumb_key
 * @property string|null $banner_key
 * @property string|null $poster_source_hash
 * @property string|null $banner_source_hash
 * @property array|null $genres_ru
 * @property array|null $genres_en
 * @property array|null $mood
 * @property array|null $tags
 * @property float $rating_avg
 * @property int $rating_count
 * @property array|null $embedding
 * @property bool $is_incomplete
 * @property string $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, TitleAttribute> $attributes
 */
class Title extends Model
{
    use HasFactory;


    public const string TABLE_NAME = 'titles';
    public const string FIELD_ID = 'id';
    public const string FIELD_UUID = 'uuid';
    public const string FIELD_CANONICAL_KEY = 'canonical_key';
    public const string FIELD_TITLE_RU = 'title_ru';
    public const string FIELD_TITLE_EN = 'title_en';
    public const string FIELD_DESCRIPTION_RU = 'description_ru';
    public const string FIELD_DESCRIPTION_EN = 'description_en';
    public const string FIELD_SHORT_PLOT_RU = 'short_plot_ru';
    public const string FIELD_DURATION = 'duration';
    public const string FIELD_RELEASE_YEAR = 'release_year';
    public const string FIELD_TYPE = 'type';
    public const string FIELD_STATUS = 'status';
    public const string FIELD_FORMAT = 'format';
    public const string FIELD_EPISODES = 'episodes';
    public const string FIELD_AGE_RATING = 'age_rating';
    public const string FIELD_IS_SEXUALLY_EXPLICIT = 'is_sexually_explicit';
    public const string FIELD_IS_BLOCKED = 'is_blocked';
    public const string FIELD_ADMIN_AGE_RATING = 'admin_age_rating';
    public const string FIELD_PROVIDER_DATA = 'provider_data';
    public const string FIELD_POSTER_KEY = 'poster_key';
    public const string FIELD_POSTER_THUMB_KEY = 'poster_thumb_key';
    public const string FIELD_BANNER_KEY = 'banner_key';
    public const string FIELD_POSTER_SOURCE_HASH = 'poster_source_hash';
    public const string FIELD_BANNER_SOURCE_HASH = 'banner_source_hash';
    public const string FIELD_RATING_AVG = 'rating_avg';
    public const string FIELD_RATING_COUNT = 'rating_count';
    public const string FIELD_EMBEDDING = 'embedding';
    public const string FIELD_IS_INCOMPLETE = 'is_incomplete';
    public const string FIELD_UPDATED_BY = 'updated_by';
    public const string FIELD_LAST_SYNCED_AT = 'last_synced_at';
    public const string FIELD_CREATED_AT = 'created_at';
    public const string FIELD_UPDATED_AT = 'updated_at';
    public const string FIELD_DELETED_AT = 'deleted_at';

    protected $fillable = [
        self::FIELD_ID,
        self::FIELD_UUID,
        self::FIELD_CANONICAL_KEY,
        self::FIELD_TITLE_RU,
        self::FIELD_TITLE_EN,
        self::FIELD_DESCRIPTION_RU,
        self::FIELD_DESCRIPTION_EN,
        self::FIELD_SHORT_PLOT_RU,
        self::FIELD_DURATION,
        self::FIELD_RELEASE_YEAR,
        self::FIELD_TYPE,
        self::FIELD_STATUS,
        self::FIELD_FORMAT,
        self::FIELD_EPISODES,
        self::FIELD_AGE_RATING,
        self::FIELD_IS_SEXUALLY_EXPLICIT,
        self::FIELD_IS_BLOCKED,
        self::FIELD_ADMIN_AGE_RATING,
        self::FIELD_PROVIDER_DATA,
        self::FIELD_POSTER_KEY,
        self::FIELD_POSTER_THUMB_KEY,
        self::FIELD_BANNER_KEY,
        self::FIELD_POSTER_SOURCE_HASH,
        self::FIELD_BANNER_SOURCE_HASH,
        self::FIELD_RATING_AVG,
        self::FIELD_RATING_COUNT,
        self::FIELD_EMBEDDING,
        self::FIELD_IS_INCOMPLETE,
        self::FIELD_UPDATED_BY,
        self::FIELD_LAST_SYNCED_AT,
        self::FIELD_CREATED_AT,
        self::FIELD_UPDATED_AT,
        self::FIELD_DELETED_AT,
    ];

    public function attributes(): HasMany
    {
        return $this->hasMany(TitleAttribute::class);
    }


    protected function casts(): array
    {
        return [
            self::FIELD_TYPE => TitleContentType::class,
            self::FIELD_STATUS => TitleStatus::class,
            self::FIELD_FORMAT => TitleFormat::class,
            self::FIELD_EPISODES => 'integer',
            self::FIELD_AGE_RATING => AgeRating::class,
            self::FIELD_IS_SEXUALLY_EXPLICIT => 'boolean',
            self::FIELD_IS_BLOCKED => 'boolean',
            self::FIELD_ADMIN_AGE_RATING => AgeRating::class,
            self::FIELD_PROVIDER_DATA => 'array',
            self::FIELD_EMBEDDING => 'array',
            self::FIELD_RATING_AVG => 'float',
            self::FIELD_RELEASE_YEAR => 'integer',
            self::FIELD_IS_INCOMPLETE => 'boolean',
            self::FIELD_UPDATED_BY => TitleUpdatedBy::class,
            self::FIELD_LAST_SYNCED_AT => 'immutable_datetime',
        ];
    }
}
