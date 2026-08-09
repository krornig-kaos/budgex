<?php

namespace App\Services;

use App\Models\ExchangeRate;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Conversión de moneda — D-8.
 *
 * §6.1: bcmath siempre, sin float. §4.3 / §4.6: tasa en dirección grande.
 * §4.6: la resolución de una tasa para una fecha dada toma el registro con
 *   effective_at más reciente que no supere esa fecha, sin interpolar.
 *
 * CA-0.6: probabil sin render.
 */
class ConversionService
{
    /**
     * Convierte un monto (en unidades mínimas con signo) desde una moneda nativa
     * a la moneda base del sistema.
     *
     * @param  int  $amountMinor  monto en céntimos de currencyCode
     * @param  string  $currencyCode  moneda del monto
     * @param  string  $baseCode  moneda base del sistema
     * @param  CarbonImmutable|string|null  $at  fecha de tasa vigente a aplicar
     * @return int|string base_amount_minor (int si cabe en 64 bits, string si no)
     */
    public function convert(int $amountMinor, string $currencyCode, string $baseCode, $at = null): int|string
    {
        // Caso identidad — la cuenta está en la moneda base. Sin tasa aplicada.
        if ($currencyCode === $baseCode) {
            return $amountMinor;
        }

        $at = $at instanceof CarbonImmutable ? $at->toIso8601String() : ($at ?? now()->toIso8601String());

        $rate = $this->resolveRate($currencyCode, $baseCode, $at);

        return Money::toBase(
            $amountMinor,
            $currencyCode,
            (string) $rate->rate_micro,
            $rate->base_code,
            $rate->quote_code,
        );
    }

    /**
     * Devuelve el ExchangeRate vigente para el par (base_code, quote_code) a la
     * fecha dada — el de effective_at más reciente que no supere la fecha.
     *
     * §4.3 índice idx_rates_lookup acolita esta búsqueda.
     */
    public function resolveRate(string $fromCode, string $baseCode, string $at): ExchangeRate
    {
        // El par base/quote se almacena con la dirección base=USD quote=VES
        // (la "grande"); si la relación contrario fuera la que persiste,
        // simplemente la encontramos y la damos en la dirección corecta.
        $rate = ExchangeRate::query()
            ->where(fn ($g) => $g
                ->where(fn ($p) => $p->where('base_code', $baseCode)->where('quote_code', $fromCode))
                ->orWhere(fn ($p) => $p->where('base_code', $fromCode)->where('quote_code', $baseCode)))
            ->where('effective_at', '<=', $at)
            ->orderByDesc('effective_at')
            ->first();

        if (! $rate) {
            throw new ModelNotFoundException(
                "No existe tasa aplicable entre {$fromCode} y {$baseCode} en {$at}."
            );
        }

        return $rate;
    }
}
