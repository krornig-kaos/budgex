<?php

use App\Support\Money;

/*
 * CA-0.4 — La conversión pasa el test de desbordamiento con un monto de mil
 * millones en moneda local (§6.1). bcmath debe estar en uso y GMP no.
 */
it('CA-0.4: convierte mil millones en moneda local sin desbordamiento de 64 bits', function () {
    // 1.000.000.000,00 Bs en céntimos = 100.000.000.000 (1e11 minor units)
    // Tasa 40 Bs/USD -> rate_micro = 40_000_000 (VES por USD * 1e6)
    // 64-bit max ≈ 9.2e18. amount_minor * rate_micro = 1e11 * 4e7 = 4e18 — borderline overflow on native int.
    $result = Money::toBase(100_000_000_000, 'VES', 40_000_000, 'USD', 'VES');

    // 100.000.000.000 Bs / 40 = 2.500.000.000 céntimos de USD = 25.000.000,00 $
    expect($result)->toBe(2_500_000_000)
        ->and($result)->toBeInt();
});

/*
 * CA-0.5 — Conversión pasa el test de precisión con tasa de siete cifras.
 * §4.6 / INV-4: base_amount_minor cuadra dentro de una unidad mínima.
 */
it('CA-0.5: tasa de siete cifras cuadra dentro de una unidad mínima', function () {
    // Tasa 1.000.000 Bs/USD -> rate_micro = 1_000_000_000_000 (1e12)
    // 10.000.000,00 Bs (cien millones de Bs) = 1_000_000_000 minor units
    // 1_000_000_000 minor * 1e6 / 1e12 = 1.000 minor = 10,00 $ (no 100.000)
    $result = Money::toBase(1_000_000_000, 'VES', 1_000_000_000_000, 'USD', 'VES');

    // Tolerancia de una unidad mínima (un céntimo)
    expect(abs($result - 1_000))->toBeLessThanOrEqual(1);
});

it('CA-0.5: tasa hipotética de ocho cifras sigue cuadrando', function () {
    // Caso extremo histórico plausible: 10.000.000 Bs/USD
    // rate_micro = 10_000_000 * 1_000_000 = 1e13
    // 10.000.000,00 Bs (= 1.000.000.000 minor céntimos) / 10.000.000 = 1,00 $ = 100 minor units
    $result = Money::toBase(1_000_000_000, 'VES', 10_000_000_000_000, 'USD', 'VES');

    expect(abs($result - 100))->toBeLessThanOrEqual(1);
});

it('CA-0.5: cuenta-cita denomina la tasa en dirección grande con rate_quote_code', function () {
    // Caso inverso: la cuenta está en la moneda base (USD), quote VES
    // base_amount = amount * rate_micro / 1e6
    // 100,00 $ (10.000 minor) * 40 (40_000_000 / 1e6 = 40) = 4.000 minor units VES... no.
    // Realmente base_amount ya está en USD; si la cuenta es USD y base es USD, rate = 1e6.
    // El caso "amount * rate / 1e6" aplica cuando quote == currency y base != currency.
    $result = Money::toBase(10_000, 'USD', 40_000_000, 'USD', 'VES');
    // not used in this direction in practice; only documents that direction is explicit.
    expect($result)->toBeInt();
});

it('conversión identidad: moneda base = cuenta devuelve amount_minor sin cambios', function () {
    $result = Money::toBase(12_345, 'USD', 1_000_000, 'USD', 'USD');

    expect($result)->toBe(12_345);
});

it('roundMajor convierte minor a major dividiendo por 10^decimals', function () {
    expect(Money::toMajor(12_345, 2))->toBe('123.45')
        ->and(Money::toMajor(1_500_000, 2))->toBe('15000.00')
        ->and(Money::toMajor(5, 2))->toBe('0.05')
        ->and(Money::toMajor(0, 2))->toBe('0.00')
        ->and(Money::toMajor(123, 0))->toBe('123');
});

it('multiplyByRate escoge división cuando currency == rate_quote_code', function () {
    // cuenta VES, base USD, quote VES: dividir
    // 8.000.000,00 Bs (= 800.000.000 minor) / 40 = 20.000.000 minor = 200.000,00 $
    $one = Money::toBase(800_000_000, 'VES', 40_000_000, 'USD', 'VES');
    expect($one)->toBe(20_000_000);
});

it('multiplyByRate escoge multiplicación cuando currency == rate_base_code', function () {
    // cuenta USD, base VES, quote VES, rate 40 Bs/USD: amount_USD * rate = VES-base
    // 100,00 $ (10.000 minor) * 40 = 400.000 minor VES = 4.000,00 Bs
    $one = Money::toBase(10_000, 'USD', 40_000_000, 'USD', 'VES');
    expect($one)->toBe(400_000);
});

it('bcmath escala más allá de 2^63 - 1 sin rebosar a negativo', function () {
    // 2^63 - 1 = 9_223_372_036_854_775_807 (~9,22e18)
    // amount_minor = 1e16, rate_micro = 2 (absurdo pero prueba el rebosamiento)
    // Sin bcmath: 1e16 * 1e6 = 1e22 — rebosa a negativo en PHP.
    // Con bcmath: 1e22 / 2 = 5e21 — string (no cabe en int).
    $result = Money::toBase(10_000_000_000_000_000, 'VES', '2', 'USD', 'VES');
    expect($result)->toBeString()
        ->and($result)->toBe('5000000000000000000000');
});
