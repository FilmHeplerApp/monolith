<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('action', 64);
            $table->enum('target_type', ['user', 'title', 'system_setting', 'subscription', 'import_run']);
            $table->string('target_id', 64);
            $table->jsonb('payload');
            $table->string('ip_address', 45)->nullable();
            $table->string('request_id', 64)->nullable();
            $table->timestamp('created_at');
        });

        DB::statement('CREATE INDEX admin_audit_logs_target_index ON admin_audit_logs (target_type, target_id, created_at DESC, id DESC)');
        DB::statement('CREATE INDEX admin_audit_logs_actor_index ON admin_audit_logs (actor_user_id, created_at DESC, id DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
    }
};
