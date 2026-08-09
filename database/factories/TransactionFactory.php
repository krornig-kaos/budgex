<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Transaction> */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => TransactionType::Expense,
            'account_id' => Account::factory(),
            'category_id' => null,
            'amount_minor' => -100,
            'currency_code' => 'USD',
            'base_amount_minor' => -100,
            'rate_micro' => 1_000_000,
            'rate_base_code' => 'USD',
            'rate_quote_code' => 'USD',
            'rate_id' => null,
            'input_amount_minor' => null,
            'input_currency_code' => null,
            'payee' => null,
            'note' => null,
            'occurred_at' => now()->toIso8601String(),
            'transfer_group_id' => null,
            'source' => 'manual',
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
            'deleted_at' => null,
        ];
    }
}
