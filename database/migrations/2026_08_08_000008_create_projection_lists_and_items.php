<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projection_lists', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable(false);
            $table->string('kind', 16)->nullable(false);    // checklist|punctual
            $table->string('status', 16)->nullable(false);   // active|closed|archived
            $table->string('currency_code', 3)->nullable(false);
            $table->string('target_date')->nullable();
            $table->foreignId('default_category_id')->nullable()->constrained('categories');
            $table->string('created_at')->nullable(false);
            $table->string('closed_at')->nullable();

            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('projection_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('list_id')->nullable(false)
                ->constrained('projection_lists')->cascadeOnDelete();
            $table->string('name')->nullable(false);
            $table->integer('quantity_milli')->nullable(false)->default(1000);
            $table->bigInteger('estimated_unit_minor')->nullable(false);
            $table->bigInteger('estimated_amount_minor')->nullable(false);
            $table->string('currency_code', 3)->nullable(false);
            $table->foreignId('category_id')->nullable()->constrained('categories');
            $table->string('status', 16)->nullable(false)->default('pending');
            // FK a transaction_lines añadida aquí — cierre del círculo (B-6).
            $table->foreignId('executed_line_id')->nullable()
                ->constrained('transaction_lines');
            $table->bigInteger('executed_amount_minor')->nullable();
            $table->integer('sort_order')->nullable(false)->default(0);
            $table->string('created_at')->nullable(false);

            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        // FK restante — el lado que quedó sin señalar lo conecta (transaction_lines.projection_item_id).
        // Migrada después de crear projection_items (§4.11).
        Schema::table('transaction_lines', function (Blueprint $table): void {
            $table->foreign('projection_item_id')->references('id')->on('projection_items');
        });
    }

    public function down(): void
    {
        Schema::table('transaction_lines', function (Blueprint $table): void {
            $table->dropForeign(['projection_item_id']);
        });
        Schema::dropIfExists('projection_items');
        Schema::dropIfExists('projection_lists');
    }
};
