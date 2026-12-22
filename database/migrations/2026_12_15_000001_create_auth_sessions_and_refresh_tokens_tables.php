<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_sessions', function (Blueprint $table): void {
            $table->char('id', 26)->primary();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->uuid('device_id');
            $table->string('device_name', 100)->nullable();
            $table->string('platform', 16);
            $table->string('app_version', 32)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at');
            $table->timestamp('last_used_at');
            $table->timestamp('expires_at');
            $table->timestamp('absolute_expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoke_reason', 32)->nullable();

            $table->index(['user_id', 'revoked_at']);
            $table->index(['user_id', 'device_id', 'created_at']);
        });

        Schema::create('auth_refresh_tokens', function (Blueprint $table): void {
            $table->char('id', 26)->primary();
            $table->char('session_id', 26)->index();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('issued_at');
            $table->timestamp('expires_at');
            $table->timestamp('rotated_at')->nullable();
            $table->char('replaced_by_id', 26)->nullable();

            $table->foreign('session_id')
                ->references('id')
                ->on('auth_sessions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_refresh_tokens');
        Schema::dropIfExists('auth_sessions');
    }
};
