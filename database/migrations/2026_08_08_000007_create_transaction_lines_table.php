<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->nullable(false)
                ->constrained('transactions')->cascadeOnDelete();
            $table->string('description')->nullable(false);
            $table->integer('quantity_milli')->nullable(false)->default(1000);
            $table->bigInteger('amount_minor')->nullable(false);
            $table->foreignId('category_id')->nullable()->constrained('categories');
            // FK a projection_items añadida en 2026_08_08_000008 — FK circular (§4.11, B-6).
            $table->foreignId('projection_item_id')->nullable();
            $table->integer('sort_order')->nullable(false)->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_lines');
    }
};
