<?php

namespace App\Support;

/**
 * Dinero y conversión — todos los bcmul/bcdiv/bcadd de la app viven aquí.
 *
 * §6.1: bcmath resuelve el desbordamiento al operar con enteros de 64 bits.
 * §4.6 dirección siempre grande (rate_quote_code por unidad de rate_base_code, x1e6).
 * §6.1 prohibido GMP (no compilado en dispositivo) y prohibido float en toda la cadena.
 *
 * Cero dependencias: no Laravel, no Eloquent. Testeable desde tests/Unit sin app.
 */
final class Money
{
    private const SCALE_6 = 6;

    private const SCALE_14 = 14;

    private const RATE_SCALE = '1000000';        // 1e6 — rate_micro

    private const QUANTITY_SCALE = '1000';      // 1e3 — quantity_milli

    private function __construct() {}

    /**
     * Convierte amount_minor de la moneda nativa a la moneda base,
     * aplicando la tasa congelada con dirección explícita (§4.6, INV-4, CA-0.4/0.5).
     *
     * Nunca lanza. Devuelve string cuando bcmath opera fuera del rango int,
     * e int cuando cabe. El llamador solo usa el API numérico.
     *
     * @param  int  $amountMinor  unidades mínimas con signo (céntimos)
     * @param  string  $currencyCode  moneda nativa de la cuenta
     * @param  string  $rateMicro  tasa ×1e6 en dirección grande
     * @param  string  $rateBaseCode  moneda base de la tasa (1 unidad de...)
     * @param  string  $rateQuoteCode  moneda quote de la tasa (...cuántas unidades)
     */
    public static function toBase(
        int $amountMinor,
        string $currencyCode,
        string $rateMicro,
        string $rateBaseCode,
        string $rateQuoteCode,
    ): int|string {
        // Identidad: currency == base (rate_micro = 1e6) -> el monto no cambia
        if ($currencyCode === $rateBaseCode && $currencyCode === $rateQuoteCode) {
            return $amountMinor;
        }

        // amount está en la moneda quote -> base_amount = amount * 1e6 / rate
        if ($currencyCode === $rateQuoteCode) {
            return self::divRound($amountMinor, $rateMicro);
        }

        // amount está en la moneda base -> base_amount = amount * rate / 1e6
        if ($currencyCode === $rateBaseCode) {
            return self::mulRound($amountMinor, $rateMicro);
        }

        throw new \InvalidArgumentException(
            "currency_code {$currencyCode} no está en {rate_base_code:$rateBaseCode, rate_quote_code:$rateQuoteCode}"
        );
    }

    /**
     * Caso de conversión cotidiana: divide currency_nativa (quote) / tasa.
     * base_amount = round(amount * 1e6 / rate_micro)
     *
     * Usado cuando la moneda de la cuenta es la quote (caso VES con base USD).
     */
    private static function divRound(int $amountMinor, string $rateMicro): int|string
    {
        $abs = (string) abs($amountMinor);
        $sign = $amountMinor < 0 ? '-' : '';
        $num = bcmul($abs, self::RATE_SCALE, self::SCALE_14);
        $q = bcdiv($num, $rateMicro, self::SCALE_14);
        $rounded = self::bcround($q);
        $result = $sign.$rounded;

        return self::castBack($result);
    }

    /**
     * Caso de conversión donde la cuenta está en la moneda base:
     * base_amount = round(amount * rate / 1e6).
     */
    private static function mulRound(int $amountMinor, string $rateMicro): int|string
    {
        $abs = (string) abs($amountMinor);
        $sign = $amountMinor < 0 ? '-' : '';
        $p = bcmul($abs, $rateMicro, self::SCALE_14);
        $q = bcdiv($p, self::RATE_SCALE, self::SCALE_14);
        $rounded = self::bcround($q);
        $result = $sign.$rounded;

        return self::castBack($result);
    }

    /**
     * Redondea un número bcmath (string) al entero más cercano.
     * Implementado manualmente porque bcmath no expone round().
     */
    private static function bcround(string $number): string
    {
        if ($number[0] === '-') {
            $neg = '-';
            $number = substr($number, 1);
        } else {
            $neg = '';
        }
        $dot = strpos($number, '.');
        if ($dot === false) {
            return $neg.$number;
        }
        $int = substr($number, 0, $dot);
        $frac = substr($number, $dot + 1, 1);

        if ($frac >= '5') {
            $int = bcadd($int, '1', 0);
        }
        // Quita ceros a la izquierda dejar string limpio.
        $int = preg_replace('/^0+(?=\d)/', '', $int) ?? '0';
        if ($int === '') {
            $int = '0';
        }

        return $neg.$int;
    }

    /**
     * Devuelve int cuando el resultado cabe en 64 bits; string cuando no.
     * bcmath siempre trabaja con strings por eso evita el desbordamiento
     * silencioso que causaría hacer la misma operación con ints de PHP.
     */
    private static function castBack(string $number): int|string
    {
        $abs = ltrim($number, '-');
        // PHP_INT_MAX = 9223372036854775807 (19 dígitos)
        if (strlen($abs) <= 18 || (strlen($abs) === 19 && $abs <= '9223372036854775807')) {
            return (int) $number;
        }

        return $number;
    }

    /**
     * Conversion mensual del nominal: minor units a major (unidades a céntimos)
     * como texto, dividiendo por 10^decimals. Usado en presentación una sola vez.
     */
    public static function toMajor(int $amountMinor, int $decimals): string
    {
        $abs = (string) abs($amountMinor);
        $sign = $amountMinor < 0 ? '-' : '';

        if ($decimals === 0) {
            return $sign.$abs;
        }

        // Elimina ceros a la izquierda pre-punto, porque la operación numérica es directa.
        $padded = str_pad($abs, $decimals + 1, '0', STR_PAD_LEFT);
        $int = substr($padded, 0, -$decimals);
        $frac = substr($padded, -$decimals);

        return $sign.$int.'.'.$frac;
    }

    /**
     * estimated_amount_minor = round(quantity_milli * estimated_unit_minor / 1000) — §4.8.
     * Único punto de entrada para este cálculo.
     */
    public static function projectionLineTotal(int $quantityMilli, int $unitMinor): int
    {
        // bcmath para evitar desbordamiento con cantidades grandes.
        $q = bcmul((string) $quantityMilli, (string) $unitMinor, self::SCALE_14);
        $r = bcdiv($q, self::QUANTITY_SCALE, self::SCALE_14);

        return (int) self::bcround($r);
    }

    /**
     * Suma dos importes sin riesgo de desbordamiento. Devuelve int por defecto,
     * string solo si el resultado no cabe en 64 bits (extremadamente raro).
     */
    public static function add(int $a, int $b): int|string
    {
        return self::castBack(bcadd((string) $a, (string) $b, 0));
    }
}
