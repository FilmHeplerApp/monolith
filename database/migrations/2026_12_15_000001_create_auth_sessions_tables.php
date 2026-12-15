<?php

use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthRefreshToken;
use App\Infrastructure\Persistence\Eloquent\Models\Auth\AuthSession;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const int ULID_LENGTH = 26;
    private const int TOKEN_HASH_LENGTH = 64;


    public function up(): void
    {
        Schema::create(AuthSession::TABLE_NAME, function (Blueprint $table): void {
            $table->char(AuthSession::FIELD_ID, self::ULID_LENGTH)->primary();
            $table->foreignId(AuthSession::FIELD_USER_ID)
                ->constrained(User::TABLE_NAME)
                ->cascadeOnDelete();
            $table->uuid(AuthSession::FIELD_DEVICE_ID);
            $table->string(AuthSession::FIELD_DEVICE_NAME, AuthSession::DEVICE_NAME_MAX_LENGTH)->nullable();
            $table->string(AuthSession::FIELD_PLATFORM, AuthSession::PLATFORM_MAX_LENGTH);
            $table->string(AuthSession::FIELD_APP_VERSION, AuthSession::APP_VERSION_MAX_LENGTH)->nullable();
            $table->string(AuthSession::FIELD_IP_ADDRESS, AuthSession::IP_ADDRESS_MAX_LENGTH)->nullable();
            $table->string(AuthSession::FIELD_USER_AGENT, AuthSession::USER_AGENT_MAX_LENGTH)->nullable();
            $table->timestamp(AuthSession::FIELD_CREATED_AT);
            $table->timestamp(AuthSession::FIELD_LAST_USED_AT);
            $table->timestamp(AuthSession::FIELD_EXPIRES_AT);
            $table->timestamp(AuthSession::FIELD_ABSOLUTE_EXPIRES_AT);
            $table->timestamp(AuthSession::FIELD_REVOKED_AT)->nullable();
            $table->string(AuthSession::FIELD_REVOKE_REASON, AuthSession::REVOKE_REASON_MAX_LENGTH)->nullable();

            $table->index([AuthSession::FIELD_USER_ID, AuthSession::FIELD_REVOKED_AT]);
            $table->index([AuthSession::FIELD_USER_ID, AuthSession::FIELD_DEVICE_ID, AuthSession::FIELD_CREATED_AT]);
        });

        Schema::create(AuthRefreshToken::TABLE_NAME, function (Blueprint $table): void {
            $table->char(AuthRefreshToken::FIELD_ID, self::ULID_LENGTH)->primary();
            $table->char(AuthRefreshToken::FIELD_SESSION_ID, self::ULID_LENGTH)->index();
            $table->char(AuthRefreshToken::FIELD_TOKEN_HASH, self::TOKEN_HASH_LENGTH)->unique();
            $table->timestamp(AuthRefreshToken::FIELD_ISSUED_AT);
            $table->timestamp(AuthRefreshToken::FIELD_EXPIRES_AT);
            $table->timestamp(AuthRefreshToken::FIELD_ROTATED_AT)->nullable();
            $table->char(AuthRefreshToken::FIELD_REPLACED_BY_ID, self::ULID_LENGTH)->nullable();

            $table->foreign(AuthRefreshToken::FIELD_SESSION_ID)
                ->references(AuthSession::FIELD_ID)
                ->on(AuthSession::TABLE_NAME)
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(AuthRefreshToken::TABLE_NAME);
        Schema::dropIfExists(AuthSession::TABLE_NAME);
    }
};
