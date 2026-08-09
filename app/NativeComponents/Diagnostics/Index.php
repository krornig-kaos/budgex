<?php

namespace App\NativeComponents\Diagnostics;

use App\Invariants\CategoryByTypeInvariant;
use App\Invariants\CoherentConversionInvariant;
use App\Invariants\ConsistentCurrencyInvariant;
use App\Invariants\InvariantContract;
use App\Invariants\LinesSquaredInvariant;
use App\Invariants\NoOrphansInvariant;
use App\Invariants\SignPerTypeInvariant;
use App\Invariants\SinglePrimaryAccountInvariant;
use App\Invariants\TraceableExecutionInvariant;
use App\Invariants\TransferPairedInvariant;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

/**
 * P12 — Pantalla oculta de diagnóstico (§9).
 *
 * Recorre la misma lista de invariantes que cubren los tests de Pest
 * (tests/Feature/Invariants/). Muestra estado y número de violaciones por
 * cada invariante, además de `schema_version` y un botón (placeholder) para el
 * respaldo de base de datos (Fase 2 — CA-2.5).
 *
 * `[DEBE]` cada invariante existir exactamente una vez en el sistema; aquí se
 * enumera el registro completo.
 */
class Index extends NativeComponent
{
    private const INVARIANTS = [
        SignPerTypeInvariant::class,
        TransferPairedInvariant::class,
        LinesSquaredInvariant::class,
        CoherentConversionInvariant::class,
        ConsistentCurrencyInvariant::class,
        NoOrphansInvariant::class,
        TraceableExecutionInvariant::class,
        CategoryByTypeInvariant::class,
        SinglePrimaryAccountInvariant::class,
    ];

    /**
     * Cada pulsación re-renderiza el árbol entero (§7.6). La lista de invariantes
     * acota los cómputos a 9 consultas SQL — aceptable para una pantalla oculta
     * Cualquier cálculo pesado debe vivir en #[Computed(persist: true)] elsewhere.
     *
     * @return array<string, mixed>
     */
    public function invariantRows(): array
    {
        return array_map(function (string $class): array {
            /** @var class-string<InvariantContract> $class */
            $violations = $class::query()->count();

            return [
                'id' => $class::id(),
                'title' => $class::title(),
                'violations' => $violations,
                'ok' => $violations === 0,
            ];
        }, self::INVARIANTS);
    }

    public function schemaVersion(): string
    {
        return (string) DB::table('settings')->where('key', 'schema_version')->value('value');
    }

    public function totalOk(): bool
    {
        foreach ($this->invariantRows() as $row) {
            if (! $row['ok']) {
                return false;
            }
        }

        return true;
    }

    public function render(): View
    {
        return view('native.diagnostics.index', [
            'invariants' => $this->invariantRows(),
            'schemaVersion' => $this->schemaVersion(),
            'totalOk' => $this->totalOk(),
        ]);
    }
}
