<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable(false);
            $table->string('currency_code', 3)->nullable(false);
            $table->string('type', 16)->nullable(false);            // bank|cash|digital|card
            $table->bigInteger('initial_balance_minor')->nullable(false)->default(0);
            $table->integer('is_primary')->nullable(false)->default(0);
            $table->string('opened_at')->nullable(false);
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->integer('sort_order')->nullable(false)->default(0);
            $table->integer('is_archived')->nullable(false)->default(0);
            $table->string('created_at')->nullable(false);
            $table->string('updated_at')->nullable(false);

            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        // §4.4: índice único parcial — a lo sumo una cuenta con is_primary=1.
        // Schema Builder no expresa índices parciales (B-7), entonces SQL crudo.
        DB::statement(
            'CREATE UNIQUE INDEX idx_accounts_single_primary ON accounts(is_primary) WHERE is_primary = 1'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
