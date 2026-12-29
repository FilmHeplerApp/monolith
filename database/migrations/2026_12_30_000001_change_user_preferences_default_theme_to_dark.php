<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\UserPreference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string DEFAULT_THEME = 'dark';
    private const string PREVIOUS_DEFAULT_THEME = 'system';


    public function up(): void
    {
        $this->changeDefaultTheme(self::DEFAULT_THEME);
    }

    public function down(): void
    {
        $this->changeDefaultTheme(self::PREVIOUS_DEFAULT_THEME);
    }


    private function changeDefaultTheme(string $theme): void
    {
        DB::statement(sprintf(
            "alter table %s alter column %s set default '%s'",
            UserPreference::TABLE_NAME,
            UserPreference::FIELD_THEME,
            $theme,
        ));
    }
};
