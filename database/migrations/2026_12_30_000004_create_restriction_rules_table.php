<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array RULES = [
        [
            'code' => 'blocked_title',
            'name' => 'Блокировка тайтла',
            'description' => 'Скрывает тайтлы, заблокированные администратором.',
            'priority' => 10,
        ],
        [
            'code' => 'explicit_content',
            'name' => 'Откровенный контент',
            'description' => 'Скрывает откровенный контент от пользователей, которые его не разрешили.',
            'priority' => 20,
        ],
        [
            'code' => 'age_rating',
            'name' => 'Возрастное ограничение',
            'description' => 'Скрывает тайтлы, до возраста которых пользователь не дорос.',
            'priority' => 30,
        ],
    ];


    public function up(): void
    {
        Schema::create('restriction_rules', function (Blueprint $table): void {
            $table->string('code', 64)->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(100);
            $table->timestamp('updated_at');
            $table->foreignId('updated_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });

        $now = now();

        DB::table('restriction_rules')->insert(array_map(
            static fn (array $rule): array => [...$rule, 'updated_at' => $now],
            self::RULES,
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('restriction_rules');
    }
};
