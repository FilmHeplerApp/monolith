<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models\Restrictions;

use Illuminate\Database\Eloquent\Model;

final class RestrictionRule extends Model
{
    public const string TABLE_NAME = 'restriction_rules';
    public const string FIELD_CODE = 'code';
    public const string FIELD_NAME = 'name';
    public const string FIELD_DESCRIPTION = 'description';
    public const string FIELD_IS_ACTIVE = 'is_active';
    public const string FIELD_PRIORITY = 'priority';
    public const string FIELD_UPDATED_AT = 'updated_at';
    public const string FIELD_UPDATED_BY_USER_ID = 'updated_by_user_id';


    public $incrementing = false;
    public $timestamps = false;


    protected $table = self::TABLE_NAME;
    protected $primaryKey = self::FIELD_CODE;
    protected $keyType = 'string';
    protected $fillable = [
        self::FIELD_CODE,
        self::FIELD_NAME,
        self::FIELD_DESCRIPTION,
        self::FIELD_IS_ACTIVE,
        self::FIELD_PRIORITY,
        self::FIELD_UPDATED_AT,
        self::FIELD_UPDATED_BY_USER_ID,
    ];


    protected function casts(): array
    {
        return [
            self::FIELD_IS_ACTIVE => 'boolean',
            self::FIELD_PRIORITY => 'integer',
            self::FIELD_UPDATED_AT => 'immutable_datetime',
        ];
    }
}
