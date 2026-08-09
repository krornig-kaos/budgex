<?php

namespace App\Invariants;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * INV-2 — Transferencias pareadas.
 *
 * Todo transfer_group_id no nulo agrupa exactamente dos filas vivas, de tipo
 * transfer, con signos opuestos y account_id distintos.
 */
class TransferPairedInvariant implements InvariantContract
{
    public static function id(): string
    {
        return 'INV-2';
    }

    public static function title(): string
    {
        return 'Transferencias pareadas';
    }

    public static function query(): Builder
    {
        return DB::table('transactions as t')
            ->whereNotNull('t.transfer_group_id')
            ->whereNull('t.deleted_at')
            ->groupBy('t.transfer_group_id')
            ->havingRaw(<<<'SQL'
                COUNT(*) <> 2
                OR SUM(CASE WHEN t.type <> 'transfer' THEN 1 ELSE 0 END) > 0
                OR SUM(CASE WHEN t.amount_minor > 0 THEN 1 ELSE 0 END) <> 1
                OR COUNT(DISTINCT t.account_id) <> 2
            SQL)
            ->select('t.transfer_group_id');
    }
}
