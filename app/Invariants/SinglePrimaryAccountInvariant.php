<?php

namespace App\Invariants;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * INV-9 — Cuenta principal única.
 *
 * A lo sumo una cuenta tiene is_primary=1 en todo momento. Desde que
 * settings.first_run_completed = '1', exactamente una cuenta no archivada lo tiene.
 *
 * La primera mitad la forzado el índice único parcial idx_accounts_single_primary
 * (§4.4), pero aquí la verificamos por consulta. La segunda mitad es la que
 * comprueba que existe cuando el onboarding ya terminó.
 */
class SinglePrimaryAccountInvariant implements InvariantContract
{
    public static function id(): string
    {
        return 'INV-9';
    }

    public static function title(): string
    {
        return 'Cuenta principal única';
    }

    public static function query(): Builder
    {
        // Violaciones:
        //   (a) No existe cuenta principal cuando first_run_completed = '1'.
        //   (b) Existe más de una cuenta principal (forzado también por índice).
        //   (c) La cuenta principal está archivada.
        //
        // Las devolvemos como número de cuenta implicada.
        $noPrimaryWhenOnboarded = DB::table('accounts')
            ->selectRaw('0 AS id')
            ->whereExists(fn ($q) => $q->from('settings')->where('key', 'first_run_completed')->where('value', '1'))
            ->whereNotExists(fn ($q) => $q->from('accounts as a2')->where('a2.is_primary', 1)->where('a2.is_archived', 0))
            ->limit(1);

        $tooManyPrimary = DB::table('accounts')
            ->select('id')
            ->groupBy('id')
            ->havingRaw('COUNT(*) > 0 AND (SELECT COUNT(*) FROM accounts WHERE is_primary = 1) > 1')
            ->limit(1);

        $primaryArchived = DB::table('accounts')
            ->select('id')
            ->where('is_primary', 1)
            ->where('is_archived', 1);

        $noPrimaryWhenOnboarded->unionAll($tooManyPrimary)->unionAll($primaryArchived);

        return $noPrimaryWhenOnboarded;
    }
}
