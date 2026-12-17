<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models\Shared;

use Illuminate\Database\Eloquent\Model;

final class SystemSetting extends Model
{
    public const string TABLE_NAME = 'system_settings';
    public const int KEY_MAX_LENGTH = 128;
    public const string FIELD_KEY = 'key';
    public const string FIELD_VALUE = 'value';
    public const string FIELD_UPDATED_BY_USER_ID = 'updated_by_user_id';
    public const string FIELD_UPDATED_AT = 'updated_at';


    public $incrementing = false;
    public $timestamps = false;


    protected $table = self::TABLE_NAME;
    protected $primaryKey = self::FIELD_KEY;
    protected $keyType = 'string';
    protected $fillable = [
        self::FIELD_KEY,
        self::FIELD_VALUE,
        self::FIELD_UPDATED_BY_USER_ID,
        self::FIELD_UPDATED_AT,
    ];


    protected function casts(): array
    {
        return [
            self::FIELD_VALUE => 'array',
            self::FIELD_UPDATED_AT => 'immutable_datetime',
        ];
    }
}
