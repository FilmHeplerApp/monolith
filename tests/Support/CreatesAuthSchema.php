<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Users\Enums\User\UserRole;
use App\Domain\Users\Enums\User\UserStatus;
use App\Domain\Users\ValueObjects\User\Nickname;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserPreference as UserPreferenceModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

trait CreatesAuthSchema
{
    private function createAuthSchema(): void
    {
        Schema::create(UserModel::TABLE_NAME, function (Blueprint $table): void {
            $table->id();
            $table->string(UserModel::FIELD_NICKNAME, Nickname::MAX_LENGTH);
            $table->string(UserModel::FIELD_EMAIL)->unique();
            $table->string(UserModel::FIELD_PASSWORD);
            $table->string(UserModel::FIELD_AVATAR_KEY)->nullable();
            $table->text(UserModel::FIELD_EMBEDDING)->nullable();
            $table->string(UserModel::FIELD_STATUS)->default(UserStatus::VALID->value);
            $table->boolean(UserModel::FIELD_IS_ACTIVE)->default(true);
            $table->string(UserModel::FIELD_ROLE)->default(UserRole::USER->value);
            $table->timestamp(UserModel::FIELD_LAST_ACTIVE_AT)->nullable();
            $table->date(UserModel::FIELD_BIRTHDAY)->nullable();
            $table->string(UserModel::FIELD_SECRET_PHRASE_HASH)->nullable();
            $table->unsignedInteger(UserModel::FIELD_VERSION)->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(UserModel::FIELD_NICKNAME, UserModel::NICKNAME_UNIQUE_INDEX);
        });

        Schema::create(UserPreferenceModel::TABLE_NAME, function (Blueprint $table): void {
            $table->id();
            $table->foreignId(UserPreferenceModel::FIELD_USER_ID)
                ->unique()
                ->constrained(UserModel::TABLE_NAME)
                ->cascadeOnDelete();
            $table->string(UserPreferenceModel::FIELD_TIMEZONE);
            $table->string(UserPreferenceModel::FIELD_THEME);
            $table->string(UserPreferenceModel::FIELD_LANGUAGE);
            $table->string(UserPreferenceModel::FIELD_INTERFACE_TYPE);
            $table->timestamps();
        });

        (require database_path('migrations/2026_12_15_000001_create_auth_sessions_and_refresh_tokens_tables.php'))->up();
    }
}
