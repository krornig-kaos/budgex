<?php

use App\Invariants\CategoryByTypeInvariant;
use App\Invariants\CoherentConversionInvariant;
use App\Invariants\ConsistentCurrencyInvariant;
use App\Invariants\LinesSquaredInvariant;
use App\Invariants\NoOrphansInvariant;
use App\Invariants\SignPerTypeInvariant;
use App\Invariants\SinglePrimaryAccountInvariant;
use App\Invariants\TraceableExecutionInvariant;
use App\Invariants\TransferPairedInvariant;
use App\Models\Account;
use App\Models\Category;
use App\Models\ProjectionItem;
use App\Models\ProjectionList;
use App\Models\Transaction;
use App\Models\TransactionLine;
use App\Services\TransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/*
 * INV-1 — Signo por tipo. expense siempre negativo, income siempre positivo.
 * Tabla de signos de §4.6.
 */
it('INV-1: los movimientos respetan el signo por tipo', function () {
    $cash = Account::factory()->create(['currency_code' => 'USD']);
    $uncategorized = Category::where('kind', 'expense')->first();

    Transaction::create([
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => $uncategorized->id,
        'amount_minor' => -2_300_00,
        'currency_code' => 'USD',
        'base_amount_minor' => -2_300_00,
        'rate_micro' => 1_000_000,
        'rate_base_code' => 'USD',
        'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);

    Transaction::create([
        'type' => 'income',
        'account_id' => $cash->id,
        'category_id' => Category::where('kind', 'income')->first()->id,
        'amount_minor' => 50_000_00,
        'currency_code' => 'USD',
        'base_amount_minor' => 50_000_00,
        'rate_micro' => 1_000_000,
        'rate_base_code' => 'USD',
        'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);

    $violations = SignPerTypeInvariant::query()->count();
    expect($violations)->toBe(0);
});

it('INV-1: un gasto positivo o un ingreso negativo cuentan como violación', function () {
    $cash = Account::factory()->create(['currency_code' => 'USD']);

    Transaction::create([
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => Category::where('kind', 'expense')->first()->id,
        'amount_minor' => 100,
        'currency_code' => 'USD',
        'base_amount_minor' => 100,
        'rate_micro' => 1_000_000,
        'rate_base_code' => 'USD',
        'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);

    $violations = SignPerTypeInvariant::query()->count();
    expect($violations)->toBe(1);
});

/*
 * INV-2 — Transferencias pareadas. Todo transfer_group_id no nulo agrupa
 * exactamente dos filas vivas, tipo transfer, signos opuestos, account_id distintos.
 */
it('INV-2: transferencias pareadas comparten transfer_group_id', function () {
    $usd = Account::factory()->create(['currency_code' => 'USD']);
    $ves = Account::factory()->create(['currency_code' => 'VES']);

    DB::table('exchange_rates')->insert([
        'base_code' => 'USD', 'quote_code' => 'VES',
        'rate_micro' => 40_000_000,
        'effective_at' => now()->subDay()->toIso8601String(),
        'source' => 'manual', 'label' => 'manual',
        'created_at' => now()->toIso8601String(),
    ]);

    app(TransferService::class)->create(
        from: $usd,
        to: $ves,
        fromAmountMinor: 10_000,   // 100,00 $
        toAmountMinor: 400_000,    // 4.000,00 Bs
        occurredAt: now()->toIso8601String(),
    );

    $violations = TransferPairedInvariant::query()->count();
    expect($violations)->toBe(0);
});

it('INV-2: una transferencia con un lado borrado cuenta como violación', function () {
    $usd = Account::factory()->create(['currency_code' => 'USD']);
    $ves = Account::factory()->create(['currency_code' => 'VES']);

    $groupId = Str::uuid()->toString();
    Transaction::create([
        'type' => 'transfer', 'account_id' => $usd->id,
        'amount_minor' => -10_000, 'currency_code' => 'USD', 'base_amount_minor' => -10_000,
        'rate_micro' => 1_000_000, 'rate_base_code' => 'USD', 'rate_quote_code' => 'USD',
        'transfer_group_id' => $groupId, 'occurred_at' => now()->toIso8601String(),
    ]);
    // and we don't insert the other side

    $violations = TransferPairedInvariant::query()->count();
    expect($violations)->toBe(1);
});

/*
 * INV-3 — Líneas cuadradas. SUM(lines.amount_minor) = transactions.amount_minor.
 */
it('INV-3: la suma de líneas cuadra con el monto de la transaccion', function () {
    $cash = Account::factory()->create();
    $cat = Category::where('kind', 'expense')->first();

    $tx = Transaction::create([
        'type' => 'expense', 'account_id' => $cash->id, 'category_id' => $cat->id,
        'amount_minor' => -3_000_00, 'currency_code' => 'USD', 'base_amount_minor' => -3_000_00,
        'rate_micro' => 1_000_000, 'rate_base_code' => 'USD', 'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);

    TransactionLine::insert([
        ['transaction_id' => $tx->id, 'description' => 'item 1', 'quantity_milli' => 1000, 'amount_minor' => -1_200_00, 'sort_order' => 0],
        ['transaction_id' => $tx->id, 'description' => 'item 2', 'quantity_milli' => 1000, 'amount_minor' => -1_800_00, 'sort_order' => 1],
    ]);

    $violations = LinesSquaredInvariant::query()->count();
    expect($violations)->toBe(0);
});

it('INV-3: líneas descuadradas cuentan como violación', function () {
    $cash = Account::factory()->create();
    $cat = Category::where('kind', 'expense')->first();

    $tx = Transaction::create([
        'type' => 'expense', 'account_id' => $cash->id, 'category_id' => $cat->id,
        'amount_minor' => -3_000_00, 'currency_code' => 'USD', 'base_amount_minor' => -3_000_00,
        'rate_micro' => 1_000_000, 'rate_base_code' => 'USD', 'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);

    TransactionLine::insert([
        ['transaction_id' => $tx->id, 'description' => 'item 1', 'quantity_milli' => 1000, 'amount_minor' => -500_00, 'sort_order' => 0],
    ]);

    $violations = LinesSquaredInvariant::query()->count();
    expect($violations)->toBe(1);
});

/*
 * INV-4 — Conversión coherente. base_amount_minor corresponde a aplicar rate_micro
 * en la dirección declarada por rate_base_code/rate_quote_code dentro de la
 * tolerancia de una unidad mínima.
 */
it('INV-4: base_amount coherente con rate_micro dentro de una unidad', function () {
    $ves = Account::factory()->create(['currency_code' => 'VES']);
    $cat = Category::where('kind', 'expense')->first();

    Transaction::create([
        'type' => 'expense', 'account_id' => $ves->id, 'category_id' => $cat->id,
        'amount_minor' => -800_00_00, // 8.000,00 Bs = 80000 minor? NO: decimals=2 -> 800_0000 means 80000.00
        // -8.000.000,00 Bs => -800_000_000 minor (centavos)
        // Actually use -1.000.000,00 Bs = -100_000_000 minor (cents)
        // Simpler: -2.600,00 Bs = -260_000 minor
        'amount_minor' => -260_000,
        'currency_code' => 'VES', 'base_amount_minor' => -6_500, // 65,00 $
        'rate_micro' => 40_000_000, // 40 Bs/USD
        'rate_base_code' => 'USD', 'rate_quote_code' => 'VES',
        'occurred_at' => now()->toIso8601String(),
    ]);

    $violations = CoherentConversionInvariant::query()->count();
    expect($violations)->toBe(0);
});

/*
 * INV-5 — Moneda consistente. transactions.currency_code = accounts.currency_code.
 */
it('INV-5: la moneda de la transacción coincide con la de la cuenta', function () {
    $usd = Account::factory()->create(['currency_code' => 'USD']);
    $cat = Category::where('kind', 'expense')->first();

    Transaction::create([
        'type' => 'expense', 'account_id' => $usd->id, 'category_id' => $cat->id,
        'amount_minor' => -100, 'currency_code' => 'USD', 'base_amount_minor' => -100,
        'rate_micro' => 1_000_000, 'rate_base_code' => 'USD', 'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);

    $violations = ConsistentCurrencyInvariant::query()->count();
    expect($violations)->toBe(0);
});

it('INV-5: una transacción con moneda distinta a la cuenta viola', function () {
    $usd = Account::factory()->create(['currency_code' => 'USD']);
    $cat = Category::where('kind', 'expense')->first();

    Transaction::create([
        'type' => 'expense', 'account_id' => $usd->id, 'category_id' => $cat->id,
        'amount_minor' => -100, 'currency_code' => 'EUR', 'base_amount_minor' => -100,
        'rate_micro' => 1_000_000, 'rate_base_code' => 'EUR', 'rate_quote_code' => 'EUR',
        'occurred_at' => now()->toIso8601String(),
    ]);

    $violations = ConsistentCurrencyInvariant::query()->count();
    expect($violations)->toBe(1);
});

/*
 * INV-6 — Sin huérfanos. Ninguna cuenta o categoría con transacciones vivas
 * está eliminada físicamente.
 */
it('INV-6: no hay cuentas ni categorías con transacciones vivas borradas físicamente', function () {
    // En este proyecto "no deleted" == existe row viva después de soft delete.
    // Las cuentas usan is_archived (no deleted_at) — no se borran físicamente.
    // Asegura que la query retorna 0 sobre un fixture limpio.
    $violations = NoOrphansInvariant::query()->count();
    expect($violations)->toBe(0);
});

/*
 * INV-7 — Ejecución trazable. Todo projection_item status='executed' tiene
 * executed_line_id apuntando a una línea existente de una transacción no borrada.
 */
it('INV-7: items ejecutados referencian líneas vivas', function () {
    $list = ProjectionList::create([
        'name' => 'Mercado', 'kind' => 'checklist', 'status' => 'active',
        'currency_code' => 'USD', 'created_at' => now()->toIso8601String(),
    ]);
    $item = ProjectionItem::create([
        'list_id' => $list->id, 'name' => 'Café', 'quantity_milli' => 1000,
        'estimated_unit_minor' => 5_00, 'estimated_amount_minor' => 5_00,
        'currency_code' => 'USD', 'status' => 'pending',
        'sort_order' => 0, 'created_at' => now()->toIso8601String(),
    ]);

    $cash = Account::factory()->create();
    $cat = Category::where('kind', 'expense')->first();

    $tx = Transaction::create([
        'type' => 'expense', 'account_id' => $cash->id, 'category_id' => $cat->id,
        'amount_minor' => -5_00, 'currency_code' => 'USD', 'base_amount_minor' => -5_00,
        'rate_micro' => 1_000_000, 'rate_base_code' => 'USD', 'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);

    $line = TransactionLine::create([
        'transaction_id' => $tx->id, 'description' => 'Café', 'quantity_milli' => 1000,
        'amount_minor' => -5_00, 'category_id' => $cat->id,
        'projection_item_id' => $item->id, 'sort_order' => 0,
    ]);

    $item->update([
        'status' => 'executed',
        'executed_line_id' => $line->id,
        'executed_amount_minor' => -5_00,
    ]);

    $violations = TraceableExecutionInvariant::query()->count();
    expect($violations)->toBe(0);
});

/*
 * INV-8 — Categoría por tipo. expense solo referencia categorías kind='expense';
 * income solo kind='income'. transfer y adjustment tienen category_id nulo.
 */
it('INV-8: categorias solo referencian tipos compatibles', function () {
    $cash = Account::factory()->create();
    $expenseCat = Category::where('kind', 'expense')->first();
    $incomeCat = Category::where('kind', 'income')->first();

    Transaction::create([
        'type' => 'expense', 'account_id' => $cash->id, 'category_id' => $expenseCat->id,
        'amount_minor' => -100, 'currency_code' => 'USD', 'base_amount_minor' => -100,
        'rate_micro' => 1_000_000, 'rate_base_code' => 'USD', 'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);
    Transaction::create([
        'type' => 'income', 'account_id' => $cash->id, 'category_id' => $incomeCat->id,
        'amount_minor' => 100, 'currency_code' => 'USD', 'base_amount_minor' => 100,
        'rate_micro' => 1_000_000, 'rate_base_code' => 'USD', 'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);
    Transaction::create([
        'type' => 'adjustment', 'account_id' => $cash->id, 'category_id' => null,
        'amount_minor' => 100, 'currency_code' => 'USD', 'base_amount_minor' => 100,
        'rate_micro' => 1_000_000, 'rate_base_code' => 'USD', 'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);

    $violations = CategoryByTypeInvariant::query()->count();
    expect($violations)->toBe(0);
});

it('INV-8: un expense con categoría de ingreso cuenta como violación', function () {
    $cash = Account::factory()->create();
    $incomeCat = Category::where('kind', 'income')->first();

    Transaction::create([
        'type' => 'expense', 'account_id' => $cash->id, 'category_id' => $incomeCat->id,
        'amount_minor' => -100, 'currency_code' => 'USD', 'base_amount_minor' => -100,
        'rate_micro' => 1_000_000, 'rate_base_code' => 'USD', 'rate_quote_code' => 'USD',
        'occurred_at' => now()->toIso8601String(),
    ]);

    $violations = CategoryByTypeInvariant::query()->count();
    expect($violations)->toBe(1);
});

/*
 * INV-9 — Cuenta principal única. A lo sumo una cuenta is_primary=1 en todo momento.
 * Desde first_run_completed=1 exactamente una cuenta no archivada lo tiene.
 */
it('INV-9: a lo sumo una cuenta principal', function () {
    Account::factory()->create(['is_primary' => true]);
    Account::factory()->create(['is_primary' => false]);

    $violations = SinglePrimaryAccountInvariant::query()->count();
    expect($violations)->toBe(0);
});
