<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable(false);
            $table->string('kind', 16)->nullable(false);             // expense|income
            $table->foreignId('parent_id')->nullable()->constrained('categories');
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->integer('is_archived')->nullable(false)->default(0);
            $table->string('created_at')->nullable(false);
        });

        // §4.5: categoría de sistema "Sin categoría" por cada kind.
        // No archivable ni eliminable.
        $now = now()->toIso8601String();
        DB::table('categories')->insertOrIgnore([
            ['id' => 1, 'name' => 'Sin categoría', 'kind' => 'expense', 'parent_id' => null, 'icon' => null, 'color' => null, 'is_archived' => 0, 'created_at' => $now],
            ['id' => 2, 'name' => 'Sin categoría', 'kind' => 'income',  'parent_id' => null, 'icon' => null, 'color' => null, 'is_archived' => 0, 'created_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
