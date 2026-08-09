<?php

namespace App\Enums;

enum CategoryKind: string
{
    case Expense = 'expense';
    case Income = 'income';

    public function transactionType(): TransactionType
    {
        return match ($this) {
            self::Expense => TransactionType::Expense,
            self::Income => TransactionType::Income,
        };
    }
}
