<?php

namespace App\Invariants;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * INV-5 — Moneda consistente.
 *
 * transactions.currency_code es igual a accounts.currency_code de su cuenta.
 */
class ConsistentCurrencyInvariant implements InvariantContract
{
    public static function id(): string
    {
        return 'INV-5';
    }

    public static function title(): string
    {
        return 'Moneda consistente';
    }

    public static function query(): Builder
    {
        return DB::table('transactions as t')
            ->join('accounts as a', 'a.id', '=', 't.account_id')
            ->whereNull('t.deleted_at')
            ->whereColumn('t.currency_code', '<>', 'a.currency_code')
            ->select('t.id');
    }
}
