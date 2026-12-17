<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait CreatesSharedSchema
{
    private function createSharedSchema(): void
    {
        if (!Schema::hasTable(User::TABLE_NAME)) {
            Schema::create(User::TABLE_NAME, function (Blueprint $table): void {
                $table->id();
            });
        }

        foreach ([
            '2026_12_15_000001_create_system_settings_table.php',
            '2026_12_15_000002_create_admin_audit_logs_table.php',
        ] as $name) {
            (require database_path('migrations/'.$name))->up();
        }
    }

    private function createSharedUser(): int
    {
        return (int) DB::table(User::TABLE_NAME)->insertGetId([]);
    }
}
