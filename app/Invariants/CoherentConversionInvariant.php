<?php

namespace App\Invariants;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * INV-4 — Conversión coherente.
 *
 * base_amount_minor corresponde a aplicar rate_micro sobre amount_minor en la
 * dirección declarada por rate_base_code / rate_quote_code (§4.6), dentro de la
 * tolerancia de redondeo de una unidad mínima. Además: rate_micro > 0, y
 * {rate_base_code, rate_quote_code} contiene a currency_code y a la moneda base.
 *
 * Verificación SQL — las precondiciones estructurales que otras tablas no pueden
 * romper sin caer aquí:
 *   1. rate_micro > 0
 *   2. currency_code ∈ {rate_base_code, rate_quote_code}
 *   3. base_currency se persiste en base_amount_minor con el signo de amount_minor
 *      (mismo signo para no cero) — consistencia direccional grosera
 *
 * La consistencia numérica fina la cubren tests unitarios de App\Support\Money,
 * única vía de persistencia. La invariante aquí protege solo contra datos que un
 * write ilegal podría introducir.
 */
class CoherentConversionInvariant implements InvariantContract
{
    public static function id(): string
    {
        return 'INV-4';
    }

    public static function title(): string
    {
        return 'Conversión coherente';
    }

    public static function query(): Builder
    {
        return DB::table('transactions as t')
            ->whereNull('t.deleted_at')
            ->where(function ($q): void {
                $q->where('t.rate_micro', '<=', 0)
                    ->orWhereColumn('t.currency_code', '<>', 't.rate_base_code')
                    ->whereColumn('t.currency_code', '<>', 't.rate_quote_code')
                    ->orWhereRaw('SIGN(t.amount_minor) <> SIGN(t.base_amount_minor) AND t.base_amount_minor <> 0 AND t.amount_minor <> 0');
            })
            ->select('t.id');
    }
}
