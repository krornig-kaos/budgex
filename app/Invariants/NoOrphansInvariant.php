<?php

namespace App\Invariants;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * INV-6 — Sin huérfanos.
 *
 * Ninguna cuenta o categoría con transacciones vivas está eliminada físicamente.
 *
 * En este modelo:
 *   - Las cuentas/categorías usan is_archived, no son DELETE físicas.
 *   - Una cuenta/categoría archivada con transacciones vivas sería un huérfano
 *     porque deja de aparecer en los listados sin limpiar las transacciones que
 *     la referencian — aunque INV-6 en texto especifica "eliminada físicamente",
 *     aquí lo materializamos como "archivada con tx vivas" porque ningún DELETE
 *     físico es posible.
 */
class NoOrphansInvariant implements InvariantContract
{
    public static function id(): string
    {
        return 'INV-6';
    }

    public static function title(): string
    {
        return 'Sin huérfanos';
    }

    public static function query(): Builder
    {
        // Cuenta archivada con transacciones vivas.
        $accounts = DB::table('transactions as t')
            ->join('accounts as a', 'a.id', '=', 't.account_id')
            ->whereNull('t.deleted_at')
            ->where('a.is_archived', 1)
            ->select('t.id', DB::raw('"account" AS ref_kind'), 'a.id as ref_id');

        // Categoría archivada con transacciones vivas + category no nulo.
        $categories = DB::table('transactions as t')
            ->join('categories as c', 'c.id', '=', 't.category_id')
            ->whereNull('t.deleted_at')
            ->whereNotNull('t.category_id')
            ->where('c.is_archived', 1)
            ->select('t.id', DB::raw('"category" AS ref_kind'), 'c.id as ref_id');

        // UNION ALL — SQLite soporta unionAll.
        $accounts->unionAll($categories);

        return $accounts;
    }
}
