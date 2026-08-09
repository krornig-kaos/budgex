<?php

namespace App\Invariants;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * INV-7 — Ejecución trazable.
 *
 * Todo projection_item con status='executed' tiene executed_line_id apuntando
 * a una línea existente, y esa línea pertenece a una transacción no borrada.
 */
class TraceableExecutionInvariant implements InvariantContract
{
    public static function id(): string
    {
        return 'INV-7';
    }

    public static function title(): string
    {
        return 'Ejecución trazable';
    }

    public static function query(): Builder
    {
        return DB::table('projection_items as i')
            ->where('i.status', 'executed')
            ->where(function ($q): void {
                $q->whereNull('i.executed_line_id')
                    ->orWhereNotExists(function ($sub): void {
                        $sub->select(DB::raw(1))
                            ->from('transaction_lines as l')
                            ->whereColumn('l.id', 'i.executed_line_id');
                    })
                    ->orWhereExists(function ($sub): void {
                        $sub->select(DB::raw(1))
                            ->from('transactions as t')
                            ->join('transaction_lines as l', 'l.transaction_id', '=', 't.id')
                            ->whereColumn('l.id', 'i.executed_line_id')
                            ->whereNotNull('t.deleted_at');
                    });
            })
            ->select('i.id');
    }
}
