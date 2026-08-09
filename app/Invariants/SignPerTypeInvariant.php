<?php

namespace App\Invariants;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * INV-1 — Signo por tipo.
 *
 * expense negativo, income positivo. Tabla de signos de §4.6.
 */
class SignPerTypeInvariant implements InvariantContract
{
    public static function id(): string
    {
        return 'INV-1';
    }

    public static function title(): string
    {
        return 'Signo por tipo';
    }

    public static function query(): Builder
    {
        return DB::table('transactions as t')
            ->whereNull('t.deleted_at')
            ->where(function ($q): void {
                $q->where(fn ($r) => $r->where('t.type', 'expense')->where('t.amount_minor', '>=', 0))
                    ->orWhere(fn ($r) => $r->where('t.type', 'income')->where('t.amount_minor', '<=', 0));
            })
            ->select('t.id');
    }
}
