<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_snapshots', function (Blueprint $table): void {
            $table->foreignId('account_id')->nullable(false)->constrained('accounts');
            $table->string('as_of_date', 10)->nullable(false);
            $table->bigInteger('balance_minor')->nullable(false);
            $table->string('computed_at')->nullable(false);

            $table->primary(['account_id', 'as_of_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_snapshots');
    }
};
