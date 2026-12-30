<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const int FORMAT_MAX_LENGTH = 16;


    public function up(): void
    {
        Schema::table('titles', function (Blueprint $table): void {
            $table->string('format', self::FORMAT_MAX_LENGTH)->nullable();
            $table->unsignedInteger('episodes')->nullable();
            $table->unsignedSmallInteger('age_rating')->nullable();
            $table->boolean('is_adult')->default(false);
            $table->jsonb('provider_data')->default('{}');
        });
    }

    public function down(): void
    {
        Schema::table('titles', function (Blueprint $table): void {
            $table->dropColumn([
                'format',
                'episodes',
                'age_rating',
                'is_adult',
                'provider_data',
            ]);
        });
    }
};
