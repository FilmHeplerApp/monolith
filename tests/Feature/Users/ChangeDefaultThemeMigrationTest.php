<?php

declare(strict_types=1);

namespace Tests\Feature\Users;

use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserPreference as UserPreferenceModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ChangeDefaultThemeMigrationTest extends TestCase
{
    private const string BASE_CONNECTION = 'pgsql_testing';
    private const string CONNECTION = 'pgsql_default_theme_migration';

    private string $previousConnection = 'sqlite';
    private bool $schemaReady = false;
    private string $schema;


    #[Test]
    public function it_changes_the_default_theme_and_restores_it_on_rollback(): void
    {
        $migration = $this->defaultThemeMigration();
        self::assertSame('system', $this->themeAssignedByDefault('before'));

        $migration->up();
        self::assertSame('dark', $this->themeAssignedByDefault('after_up'));

        $migration->down();
        self::assertSame('system', $this->themeAssignedByDefault('after_down'));
    }

    #[Test]
    public function it_keeps_stored_preferences_in_both_directions(): void
    {
        foreach (['system', 'dark', 'light'] as $theme) {
            $this->storePreferences($theme, [UserPreferenceModel::FIELD_THEME => $theme]);
        }
        $migration = $this->defaultThemeMigration();
        $stored = $this->storedPreferences();
        self::assertSame(['system', 'dark', 'light'], array_column($stored, UserPreferenceModel::FIELD_THEME));

        $migration->up();
        self::assertSame($stored, $this->storedPreferences());

        $migration->down();
        self::assertSame($stored, $this->storedPreferences());
    }


    protected function setUp(): void
    {
        parent::setUp();

        $this->schema = 'default_theme_migration_'.bin2hex(random_bytes(8));
        $this->previousConnection = (string) config('database.default');
        config([
            'database.connections.'.self::CONNECTION => [
                ...config('database.connections.'.self::BASE_CONNECTION),
                'search_path' => $this->schema.', public',
            ],
        ]);
        DB::purge(self::CONNECTION);
        DB::connection(self::CONNECTION)->statement('create schema '.$this->schema);
        $this->schemaReady = true;
        config(['database.default' => self::CONNECTION]);

        $this->migration('0001_01_01_000000_create_users_table')->up();
        $this->migration('2026_10_19_210600_reshape_users_and_create_user_preferences')->up();
    }

    protected function tearDown(): void
    {
        if ($this->schemaReady) {
            DB::connection(self::CONNECTION)->statement(
                'drop schema if exists '.$this->schema.' cascade',
            );
        }

        config(['database.default' => $this->previousConnection]);
        DB::purge(self::CONNECTION);

        parent::tearDown();
    }


    private function defaultThemeMigration(): Migration
    {
        return $this->migration('2026_12_30_000001_change_user_preferences_default_theme_to_dark');
    }

    private function migration(string $name): Migration
    {
        return require database_path('migrations/'.$name.'.php');
    }

    private function themeAssignedByDefault(string $nickname): string
    {
        $id = $this->storePreferences($nickname);

        return (string) DB::table(UserPreferenceModel::TABLE_NAME)
            ->where('id', $id)
            ->value(UserPreferenceModel::FIELD_THEME);
    }

    private function storePreferences(string $nickname, array $preferences = []): int
    {
        $userId = DB::table(UserModel::TABLE_NAME)->insertGetId([
            UserModel::FIELD_NICKNAME => $nickname,
            'email' => $nickname.'@example.com',
            'password' => 'hash',
        ]);

        return (int) DB::table(UserPreferenceModel::TABLE_NAME)->insertGetId([
            UserPreferenceModel::FIELD_USER_ID => $userId,
            'created_at' => '2026-12-01 10:00:00',
            'updated_at' => '2026-12-01 10:00:00',
            ...$preferences,
        ]);
    }

    private function storedPreferences(): array
    {
        return DB::table(UserPreferenceModel::TABLE_NAME)
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
    }
}
