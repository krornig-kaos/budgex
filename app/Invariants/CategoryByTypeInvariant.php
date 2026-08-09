<?php

namespace App\Invariants;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * INV-8 — Categoría por tipo.
 *
 * Una transacción expense solo referencia categorías kind='expense'; ídem income.
 * Las de tipo transfer y adjustment tienen category_id nulo.
 */
class CategoryByTypeInvariant implements InvariantContract
{
    public static function id(): string
    {
        return 'INV-8';
    }

    public static function title(): string
    {
        return 'Categoría por tipo';
    }

    public static function query(): Builder
    {
        return DB::table('transactions as t')
            ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
            ->whereNull('t.deleted_at')
            ->where(function ($q): void {
                // expense / income con categoría que no coincide en kind
                $q->where(function ($q1): void {
                    $q1->whereIn('t.type', ['expense', 'income'])
                        ->whereNotNull('t.category_id')
                        ->whereColumn('c.kind', '<>', 't.type');
                })
                // transfer / adjustment con categoría (debe ser nula)
                    ->orWhere(function ($q2): void {
                        $q2->whereIn('t.type', ['transfer', 'adjustment'])
                            ->whereNotNull('t.category_id');
                    });
            })
            ->select('t.id');
    }
}
