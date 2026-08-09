<?php

use App\Models\Account;
use App\Services\BalanceService;
use App\Services\ConversionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/*
 * CA-0.1 — El esquema completo existe y las migraciones corren limpias desde cero.
 */
it('CA-0.1: el esquema completo existe y las migraciones corren limpias desde cero', function () {
    $expected = [
        'settings', 'currencies', 'exchange_rates', 'accounts', 'categories',
        'transactions', 'transaction_lines', 'projection_lists', 'projection_items',
        'account_snapshots',
    ];

    foreach ($expected as $table) {
        expect(DB::getSchemaBuilder()->hasTable($table))->toBeTrue("Falta tabla {$table}");
    }

    // Vista de saldos
    $viewExists = DB::selectOne("SELECT name FROM sqlite_master WHERE type='view' AND name='v_account_balances'");
    expect($viewExists)->not->toBeNull('Falta la vista v_account_balances');

    // Índice parcial idx_tx_date
    $idx = DB::selectOne("SELECT name FROM sqlite_master WHERE type='index' AND name='idx_tx_date'");
    expect($idx)->not->toBeNull('Falta el índice parcial idx_tx_date');
});

/*
 * CA-0.2 — Se puede crear una cuenta con saldo inicial y ver su saldo correcto.
 */
it('CA-0.2: una cuenta con saldo inicial muestra saldo correcto', function () {
    $cash = Account::factory()->create([
        'initial_balance_minor' => 500_00,
        'currency_code' => 'USD',
    ]);

    $service = app(BalanceService::class);
    $balance = $service->balanceMinor($cash);

    expect($balance)->toBe(500_00);
});

/*
 * CA-0.3 — php artisan test corre las nueve invariantes en verde sobre datos sembrados.
 * Cubierto por tests/Feature/Invariants/InvariantsTest.php.
 * Aquí solo verificamos que los datos semilla existen.
 */
it('CA-0.3: las monedas semilla del sistema existen al migrar', function () {
    expect(DB::table('currencies')->where('code', 'USD')->exists())->toBeTrue('Falta USD');
    expect(DB::table('currencies')->where('code', 'VES')->exists())->toBeTrue('Falta VES');
    expect(DB::table('currencies')->count())->toBeGreaterThanOrEqual(2);
});

it('CA-0.3: las categorías Sin categoría sembradas existen para expense e income', function () {
    expect(DB::table('categories')->where('name', 'Sin categoría')->where('kind', 'expense')->exists())->toBeTrue();
    expect(DB::table('categories')->where('name', 'Sin categoría')->where('kind', 'income')->exists())->toBeTrue();
});

it('CA-0.3: los ajustes semilla del sistema existen al migrar', function () {
    expect(DB::table('settings')->where('key', 'base_currency')->exists())->toBeTrue();
    expect(DB::table('settings')->where('key', 'decimal_separator')->exists())->toBeTrue();
    expect(DB::table('settings')->where('key', 'group_separator')->exists())->toBeTrue();
    expect(DB::table('settings')->where('key', 'locale')->exists())->toBeTrue();
    expect(DB::table('settings')->where('key', 'first_run_completed')->exists())->toBeTrue();
});

/*
 * CA-0.4 — La conversión de moneda pasa el test de desbordamiento con un monto
 * de mil millones en moneda local (6.1). Cubierto en tests/Unit/MoneyTest.php.
 */
it('CA-0.4: el servicio de conversión delega en Money y soporta mil millones', function () {
    // Registrar la tasa: 40 Bs/USD
    DB::table('exchange_rates')->insert([
        'base_code' => 'USD', 'quote_code' => 'VES',
        'rate_micro' => 40_000_000,
        'effective_at' => now()->subDay()->toIso8601String(),
        'source' => 'manual', 'label' => 'manual',
        'created_at' => now()->toIso8601String(),
    ]);

    $service = app(ConversionService::class);

    // 1.000.000.000,00 Bs a USD con tasa 40 Bs/USD
    $base = $service->convert(100_000_000_000, 'VES', 'USD', now());

    // / 40 = 2_500_000_000 minor (25.000.000,00 $)
    expect($base)->toBe(2_500_000_000);
});

/*
 * CA-0.5 — Conversión pasa el test de precisión con tasa de siete cifras.
 */
it('CA-0.5: el servicio respeta precisión dentro de una unidad con tasa de 7 cifras', function () {
    $service = app(ConversionService::class);

    // Registrar la tasa: 1.000.000 Bs/USD
    DB::table('exchange_rates')->insert([
        'base_code' => 'USD', 'quote_code' => 'VES',
        'rate_micro' => 1_000_000_000_000,
        'effective_at' => now()->subDay()->toIso8601String(),
        'source' => 'manual', 'label' => 'manual',
        'created_at' => now()->toIso8601String(),
    ]);

    $base = $service->convert(1_000_000_000, 'VES', 'USD', now());

    expect(abs($base - 1_000))->toBeLessThanOrEqual(1);
});

/*
 * CA-0.6 — Ningún servicio de app/Services/ necesita renderizar una vista para ser probado.
 */
it('CA-0.6: ConversionService se instanciación sin renderizar vista', function () {
    $service = app(ConversionService::class);

    expect($service)->toBeInstanceOf(ConversionService::class);

    $r = new ReflectionClass($service);
    foreach ($r->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
        expect($m->getName())->not->toBe('render', 'un servicio no debe tener método render()');
    }
});

it('CA-0.6: BalanceService se instanciación sin renderizar vista', function () {
    $service = app(BalanceService::class);

    expect($service)->toBeInstanceOf(BalanceService::class);

    $r = new ReflectionClass($service);
    foreach ($r->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
        expect($m->getName())->not->toBe('render', 'un servicio no debe tener método render()');
    }
});

/*
 * CA-0.7 — La primera cuenta creada queda marcada is_primary=1 sin acción adicional;
 * crear una segunda cuenta no cambia cuál es la principal (INV-9, §6.7).
 */
it('CA-0.7: la primera cuenta creada queda marcada is_primary=1', function () {
    $first = Account::factory()->create();
    expect($first->fresh()->is_primary)->toBeTrue();
});

it('CA-0.7: crear una segunda cuenta no cambia la cuenta principal', function () {
    $first = Account::factory()->create(['is_primary' => true]);
    $second = Account::factory()->create();

    expect($first->fresh()->is_primary)->toBeTrue('la primera cuenta sigue siendo la principal');
    expect($second->fresh()->is_primary)->toBeFalse('la segunda cuenta no roba el primario');

    $primaryCount = Account::where('is_primary', true)->count();
    expect($primaryCount)->toBe(1);
});

/*
 * CA-0.8 — Archivar la única cuenta no archivada se rechaza. Archivar la cuenta
 * principal habiendo otras disponibles exige elegir la nueva antes de completar
 * la operación (§6.7).
 */
it('CA-0.8: archivar la única cuenta no archivada se rechaza', function () {
    $only = Account::factory()->create();

    expect(fn () => $only->archive())
        ->toThrow(DomainException::class, 'no se puede archivar');
});

it('CA-0.8: archivar la cuenta principal con otras cuentas exige elegir nueva principal', function () {
    $primary = Account::factory()->create(['is_primary' => true]);
    $other = Account::factory()->create();

    // Sin elegir nueva principal antes de archivar -> excepción
    expect(fn () => $primary->archive())
        ->toThrow(DomainException::class);

    // Con nueva principal elegida -> éxito
    $primary->archive($other);
    expect($other->fresh()->is_primary)->toBeTrue();
    expect($primary->fresh()->is_archived)->toBeTrue();
});
