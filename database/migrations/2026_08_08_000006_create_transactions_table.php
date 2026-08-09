<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 16)->nullable(false);              // expense|income|transfer|adjustment
            $table->foreignId('account_id')->nullable(false)->constrained('accounts');
            $table->foreignId('category_id')->nullable()->constrained('categories');

            $table->bigInteger('amount_minor')->nullable(false);
            $table->string('currency_code', 3)->nullable(false);
            $table->bigInteger('base_amount_minor')->nullable(false);
            $table->bigInteger('rate_micro')->nullable(false);
            $table->string('rate_base_code', 3)->nullable(false);
            $table->string('rate_quote_code', 3)->nullable(false);
            $table->foreignId('rate_id')->nullable()->constrained('exchange_rates');

            $table->bigInteger('input_amount_minor')->nullable();
            $table->string('input_currency_code', 3)->nullable();

            $table->string('payee')->nullable();
            $table->string('note')->nullable();
            $table->string('occurred_at')->nullable(false);
            $table->string('transfer_group_id')->nullable();
            $table->string('source', 16)->nullable(false)->default('manual');

            $table->string('created_at')->nullable(false);
            $table->string('updated_at')->nullable(false);
            $table->string('deleted_at')->nullable();

            $table->foreign('currency_code')->references('code')->on('currencies');
            $table->foreign('rate_base_code')->references('code')->on('currencies');
            $table->foreign('rate_quote_code')->references('code')->on('currencies');
            $table->index(['account_id', 'occurred_at'], 'idx_tx_account_date');
            $table->index(['transfer_group_id'], 'idx_tx_transfer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
