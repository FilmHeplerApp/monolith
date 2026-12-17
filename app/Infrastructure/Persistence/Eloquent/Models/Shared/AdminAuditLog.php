<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models\Shared;

use App\Application\Shared\Enums\AdminAuditTargetType;
use Illuminate\Database\Eloquent\Model;

final class AdminAuditLog extends Model
{
    public const string TABLE_NAME = 'admin_audit_logs';
    public const string FIELD_ID = 'id';
    public const string FIELD_ACTOR_USER_ID = 'actor_user_id';
    public const string FIELD_ACTION = 'action';
    public const string FIELD_TARGET_TYPE = 'target_type';
    public const string FIELD_TARGET_ID = 'target_id';
    public const string FIELD_PAYLOAD = 'payload';
    public const string FIELD_IP_ADDRESS = 'ip_address';
    public const string FIELD_REQUEST_ID = 'request_id';
    public const string FIELD_CREATED_AT = 'created_at';


    public $timestamps = false;


    protected $table = self::TABLE_NAME;
    protected $fillable = [
        self::FIELD_ACTOR_USER_ID,
        self::FIELD_ACTION,
        self::FIELD_TARGET_TYPE,
        self::FIELD_TARGET_ID,
        self::FIELD_PAYLOAD,
        self::FIELD_IP_ADDRESS,
        self::FIELD_REQUEST_ID,
        self::FIELD_CREATED_AT,
    ];


    protected function casts(): array
    {
        return [
            self::FIELD_TARGET_TYPE => AdminAuditTargetType::class,
            self::FIELD_PAYLOAD => 'array',
            self::FIELD_CREATED_AT => 'immutable_datetime',
        ];
    }
}
