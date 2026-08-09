<?php

namespace App\Enums;

enum TransactionType: string
{
    case Expense = 'expense';
    case Income = 'income';
    case Transfer = 'transfer';
    case Adjustment = 'adjustment';

    public function sign(): int
    {
        return match ($this) {
            self::Expense => -1,
            self::Income => 1,
            self::Transfer, self::Adjustment => 0,
        };
    }
}
