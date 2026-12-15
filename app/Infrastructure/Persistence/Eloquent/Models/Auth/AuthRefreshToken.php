<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models\Auth;

use Illuminate\Database\Eloquent\Model;

final class AuthRefreshToken extends Model
{
    public const string TABLE_NAME = 'auth_refresh_tokens';
    public const string FIELD_ID = 'id';
    public const string FIELD_SESSION_ID = 'session_id';
    public const string FIELD_TOKEN_HASH = 'token_hash';
    public const string FIELD_ISSUED_AT = 'issued_at';
    public const string FIELD_EXPIRES_AT = 'expires_at';
    public const string FIELD_ROTATED_AT = 'rotated_at';
    public const string FIELD_REPLACED_BY_ID = 'replaced_by_id';


    public $incrementing = false;
    public $timestamps = false;


    protected $table = self::TABLE_NAME;
    protected $keyType = 'string';
}
