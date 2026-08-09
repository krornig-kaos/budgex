<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->id();
            $table->string('base_code', 3)->nullable(false);
            $table->string('quote_code', 3)->nullable(false);
            $table->bigInteger('rate_micro')->nullable(false);
            $table->string('effective_at')->nullable(false);
            $table->string('source')->nullable(false)->default('manual');
            $table->string('label')->nullable();
            $table->string('created_at')->nullable(false);

            $table->foreign('base_code')->references('code')->on('currencies');
            $table->foreign('quote_code')->references('code')->on('currencies');
        });

        DB::statement('CREATE INDEX idx_rates_lookup ON exchange_rates(base_code, quote_code, effective_at DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
