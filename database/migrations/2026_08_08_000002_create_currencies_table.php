<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table): void {
            $table->string('code', 3)->primary();
            $table->string('name')->nullable(false);
            $table->string('symbol')->nullable(false);
            $table->integer('decimals')->nullable(false)->default(2);
            $table->integer('is_active')->nullable(false)->default(1);
        });

        // Seed idempotente — §4.11. Corre en dispositivo (migrate --force,
        // nunca db:seed).
        $now = now()->toIso8601String();
        $this->seedCurrencies();
    }

    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }

    private function seedCurrencies(): void
    {
        $rows = [
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'decimals' => 2, 'is_active' => 1],
            ['code' => 'VES', 'name' => 'Bolívar Soberano', 'symbol' => 'Bs', 'decimals' => 2, 'is_active' => 1],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'decimals' => 2, 'is_active' => 1],
            ['code' => 'ARS', 'name' => 'Peso Argentino', 'symbol' => '$', 'decimals' => 2, 'is_active' => 1],
            ['code' => 'CUP', 'name' => 'Peso Cubano', 'symbol' => '$', 'decimals' => 2, 'is_active' => 1],
            ['code' => 'LBP', 'name' => 'Lebanese Pound', 'symbol' => 'L£', 'decimals' => 2, 'is_active' => 1],
            ['code' => 'COP', 'name' => 'Peso Colombiano', 'symbol' => '$', 'decimals' => 2, 'is_active' => 0],
            ['code' => 'MXN', 'name' => 'Peso Mexicano', 'symbol' => '$', 'decimals' => 2, 'is_active' => 0],
            ['code' => 'BRL', 'name' => 'Real Brasileño', 'symbol' => 'R$', 'decimals' => 2, 'is_active' => 0],
        ];

        foreach ($rows as $row) {
            DB::table('currencies')->insertOrIgnore($row);
        }
    }
};
