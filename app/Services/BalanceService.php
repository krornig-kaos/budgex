<?php

namespace App\Services;

use App\Models\Account;
use Illuminate\Support\Facades\DB;

/**
 * BalanceService — D-3, D-8.
 *
 * El saldo es derivado (D-3): saldo_inicial + SUM(transacciones vivas). Nunca
 * se persiste como columna. evaluateOnAccountSnapshotes esocache reconstruible (D-3).
 *
 * Esta clase consulta la vista v_account_balances cuando conviene por rendimiento,
 * pero también puede recomputar exacto para pruebas. Para el MVP, el saldo vivo
 * siempre se calcula desde `transactions`; la vista y `account_snapshots` son
 * atajos para escenarios que agreguen varias cuentas/cuentas cerradas.
 *
 * CA-0.6: probable sin render.
 */
class BalanceService
{
    /**
     * Saldo derivado de la cuenta (cuenta-cita, valor exacto en minor).
     */
    public function balanceMinor(Account $account): int
    {
        $txSum = DB::table('transactions')
            ->where('account_id', $account->id)
            ->whereNull('deleted_at')
            ->sum('amount_minor');

        return (int) ($account->initial_balance_minor + $txSum);
    }

    /**
     * Saldo de la cuenta en la moneda base del sistema, convertido con la tasa
     * congelada de cada transacción (D-2): nunca se recalcula el histórico.
     */
    public function baseBalanceMinor(Account $account): int
    {
        return (int) DB::table('transactions')
            ->where('account_id', $account->id)
            ->whereNull('deleted_at')
            ->sum('base_amount_minor')
            + (int) $account->initial_balance_minor;
    }

    /**
     * Patrimonio total — suma de saldos convertidos a la base (con tasa congelada).
     * Para onboarding, no aplica conversión (C).
     */
    public function totalBaseMinor(): int
    {
        $total = DB::table('accounts as a')
            ->leftJoin('transactions as t', function ($join): void {
                $join->on('t.account_id', '=', 'a.id')->whereNull('t.deleted_at');
            })
            ->where('a.is_archived', 0)
            ->selectRaw('COALESCE(SUM(a.initial_balance_minor), 0) + COALESCE(SUM(t.base_amount_minor), 0) AS total')
            ->value('total');

        return (int) $total;
    }

    /**
     * Invalida las instantáneas de saldo a partir de una fecha dada — §4.9.
     */
    public function invalidateSnapshotsAfter(Account $account, string $dateYMD): void
    {
        DB::table('account_snapshots')
            ->where('account_id', $account->id)
            ->where('as_of_date', '>=', $dateYMD)
            ->delete();
    }
}
