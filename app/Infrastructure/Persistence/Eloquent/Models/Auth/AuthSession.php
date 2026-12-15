<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models\Auth;

use Illuminate\Database\Eloquent\Model;

final class AuthSession extends Model
{
    public const string TABLE_NAME = 'auth_sessions';
    public const string FIELD_ID = 'id';
    public const string FIELD_USER_ID = 'user_id';
    public const string FIELD_DEVICE_ID = 'device_id';
    public const string FIELD_DEVICE_NAME = 'device_name';
    public const string FIELD_PLATFORM = 'platform';
    public const string FIELD_APP_VERSION = 'app_version';
    public const string FIELD_IP_ADDRESS = 'ip_address';
    public const string FIELD_USER_AGENT = 'user_agent';
    public const string FIELD_CREATED_AT = 'created_at';
    public const string FIELD_LAST_USED_AT = 'last_used_at';
    public const string FIELD_EXPIRES_AT = 'expires_at';
    public const string FIELD_ABSOLUTE_EXPIRES_AT = 'absolute_expires_at';
    public const string FIELD_REVOKED_AT = 'revoked_at';
    public const string FIELD_REVOKE_REASON = 'revoke_reason';
    public const int DEVICE_NAME_MAX_LENGTH = 100;
    public const int PLATFORM_MAX_LENGTH = 16;
    public const int APP_VERSION_MAX_LENGTH = 32;
    public const int IP_ADDRESS_MAX_LENGTH = 45;
    public const int USER_AGENT_MAX_LENGTH = 255;
    public const int REVOKE_REASON_MAX_LENGTH = 32;
    public const array METADATA_FIELDS = [
        self::FIELD_DEVICE_ID,
        self::FIELD_DEVICE_NAME,
        self::FIELD_PLATFORM,
        self::FIELD_APP_VERSION,
        self::FIELD_IP_ADDRESS,
        self::FIELD_USER_AGENT,
    ];


    public $incrementing = false;
    public $timestamps = false;


    protected $table = self::TABLE_NAME;
    protected $keyType = 'string';
}
