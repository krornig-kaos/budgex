<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Account> */
class AccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'currency_code' => 'USD',
            'type' => AccountType::Cash,
            'initial_balance_minor' => 0,
            'is_primary' => false,
            'opened_at' => now()->toIso8601String(),
            'icon' => null,
            'color' => null,
            'sort_order' => 0,
            'is_archived' => false,
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ];
    }
}
