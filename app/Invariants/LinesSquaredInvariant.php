<?php

namespace App\Invariants;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * INV-3 — Líneas cuadradas.
 *
 * Para toda transacción con líneas: SUM(lines.amount_minor) = transactions.amount_minor.
 */
class LinesSquaredInvariant implements InvariantContract
{
    public static function id(): string
    {
        return 'INV-3';
    }

    public static function title(): string
    {
        return 'Líneas cuadradas';
    }

    public static function query(): Builder
    {
        // Transacciones vivas que tienen al menos una línea y cuya suma no cuadra.
        return DB::table('transactions as t')
            ->whereNull('t.deleted_at')
            ->whereExists(function ($q): void {
                $q->select(DB::raw(1))
                    ->from('transaction_lines as l')
                    ->whereColumn('l.transaction_id', 't.id');
            })
            ->leftJoin('transaction_lines as l', 'l.transaction_id', '=', 't.id')
            ->groupBy('t.id', 't.amount_minor')
            ->havingRaw('COALESCE(SUM(l.amount_minor), 0) <> t.amount_minor')
            ->select('t.id');
    }
}
