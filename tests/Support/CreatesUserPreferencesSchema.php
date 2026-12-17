<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Users\Enums\UserPreference\InterfaceType;
use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Enums\UserPreference\Theme;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Infrastructure\Persistence\Eloquent\Models\UserPreference;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait CreatesUserPreferencesSchema
{
    private function createUserPreferencesSchema(): void
    {
        Schema::create(User::TABLE_NAME, function (Blueprint $table): void {
            $table->id();
        });
        Schema::create(UserPreference::TABLE_NAME, function (Blueprint $table): void {
            $table->id();
            $table->foreignId(UserPreference::FIELD_USER_ID);
            $table->string(UserPreference::FIELD_TIMEZONE);
            $table->string(UserPreference::FIELD_THEME);
            $table->string(UserPreference::FIELD_LANGUAGE);
            $table->string(UserPreference::FIELD_INTERFACE_TYPE);
            $table->timestamps();
        });
    }

    private function createUserWithLanguage(Language $language): int
    {
        $userId = (int) DB::table(User::TABLE_NAME)->insertGetId([]);
        DB::table(UserPreference::TABLE_NAME)->insert([
            UserPreference::FIELD_USER_ID => $userId,
            UserPreference::FIELD_TIMEZONE => 'Europe/Moscow',
            UserPreference::FIELD_THEME => Theme::LIGHT->value,
            UserPreference::FIELD_LANGUAGE => $language->value,
            UserPreference::FIELD_INTERFACE_TYPE => InterfaceType::SWIPE->value,
        ]);

        return $userId;
    }
}
