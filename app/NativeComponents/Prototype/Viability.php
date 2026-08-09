<?php

namespace App\NativeComponents\Prototype;

use Illuminate\Support\Str;
use Illuminate\View\View;
use Native\Mobile\Attributes\Computed;
use Native\Mobile\Edge\NativeComponent;

/**
 * Fase -1 — Prototipo de viabilidad (desechable).
 *
 * No toca BD, no modelos, no servicios. Todo está en memoria. El feed son
 * 50 filas estáticas. Cada pulsación re-renderiza el árbol entero — este
 * prototipo mide exactamente eso: el coste PHP por tecla con el feed real.
 *
 * Ver spec/2026-08-08-prototipo-viabilidad-fase-neg-1/spec.md.
 */
class Viability extends NativeComponent
{
    public const FEED_SIZE = 50;

    /** Estado de captura — equivale a EstadoCaptura (§7.1) en versión mínima. */
    public string $amountBuffer = '';

    public string $type = 'expense';        // 'expense' | 'income'

    public string $mode = 'numeric';        // numeric | qwerty | palette | field-cuenta | field-categoria | field-comercio | field-moneda

    /**
     * Cuenta pre-cargada (§6.7 — la cuenta principal, simulada aquí).
     * La pill existe siempre, pero en el prototipo el cambio de cuenta viaja
     * por el modo field-cuenta.
     */
    public ?int $accountId = null;

    /**
     * Buffer de texto de búsqueda — efímero, no persiste en el estado de
     * captura (§7.1).
     */
    public string $searchBuffer = '';

    /** Demostración: una pill opcional (categoría) se puede añadir/quitar. */
    public bool $categoryIdSet = false;

    /**
     * Determina si una tecla de campo o paleta está activa.
     * El Buffer vacío + retroceso cancela el token y vuelven a numeric (§7.7).
     */
    public function backspace(): void
    {
        if ($this->mode === 'numeric') {
            if (mb_strlen($this->amountBuffer) > 0) {
                $this->amountBuffer = mb_substr($this->amountBuffer, 0, -1);
            }

            return;
        }

        // En modo texto, retroceso come un carácter del buffer de búsqueda,
        // o si el buffer ya está vacío, cancela el token y vuelve a numeric
        // directamente — sin recorrer niveles intermedios (§7.5 "cancelar
        // con dos niveles de modo").
        if (mb_strlen($this->searchBuffer) > 0) {
            $this->searchBuffer = mb_substr($this->searchBuffer, 0, -1);
        } else {
            $this->mode = 'numeric';
        }
    }

    public function tapDigit(string $digit): void
    {
        if ($this->mode === 'numeric') {
            $this->amountBuffer .= $digit;
        } else {
            // En modos de campo/paleta el dígito alimenta el buffer de búsqueda.
            $this->searchBuffer .= $digit;
        }
    }

    public function tapDecimal(): void
    {
        if (! str_contains($this->amountBuffer, ',')) {
            $this->amountBuffer .= ',';
        }
    }

    public function tapHash(): void
    {
        $this->mode = 'field-categoria';
        $this->searchBuffer = '';
    }

    public function tapPayee(): void
    {
        $this->mode = 'field-comercio';
        $this->searchBuffer = '';
    }

    public function tapCurrency(): void
    {
        $this->mode = 'field-moneda';
        $this->searchBuffer = '';
    }

    public function tapPalette(): void
    {
        $this->mode = 'palette';
        $this->searchBuffer = '';
    }

    public function tapSign(): void
    {
        $this->type = $this->type === 'expense' ? 'income' : 'expense';
    }

    /**
     * Confirma una opción de un modo de campo — es lo que el usuario toca
     * en la lista de sugerencias (§7.3).
     */
    public function confirmOption(string $optionRef): void
    {
        if ($this->mode === 'palette') {
            // option-0 → cuenta, option-1 → fecha, etc.
            $map = ['field-cuenta', 'field-categoria', 'field-comercio', 'field-moneda'];
            $idx = (int) Str::after($optionRef, 'palette-option-');
            $this->mode = $map[$idx] ?? 'numeric';
            $this->searchBuffer = '';
        } else {
            // Confirmar cualquier valor (ej. tecla de categoría) vuelve a numeric
            $this->mode = 'numeric';
            $this->searchBuffer = '';
        }
    }

    public function tapPillCuenta(): void
    {
        $this->mode = 'field-cuenta';
        $this->searchBuffer = '';
    }

    public function toggleCategoryPill(): void
    {
        // demostración de que añadir/quitar pills no rompe el layout
        $this->categoryIdSet = ! $this->categoryIdSet;
    }

    public function tapSave(): void
    {
        // El prototipo no persiste. Solo limpia el estado.
        $this->amountBuffer = '';
        $this->mode = 'numeric';
    }

    /**
     * RN-2 — `#[Computed(persist: true)]` es la palanca que evita que la
     * consulta del feed (aquí, estática) se repita por pulsación.
     * Cada tecla invalida #[Computed] salvo que sea persist=true (§7.6).
     *
     * @return array<int, array<string, mixed>>
     */
    #[Computed(persist: true)]
    public function feedRows(): array
    {
        $rows = [];
        for ($i = 0; $i < self::FEED_SIZE; $i++) {
            $amount = rand(200, 12000);
            $descriptions = ['Farmatodo', 'Mercado', 'Café', 'Taxi', 'Pizza', 'Farmacia', 'Metro', 'Banco'];
            $rows[] = [
                'id' => 'row-'.$i,           // usado como key RN-3
                'date' => '2026-08-0'.(($i % 9) + 1),
                'payee' => $descriptions[$i % count($descriptions)].' #'.$i,
                'amount' => '-'.$amount.'.00',
            ];
        }

        return $rows;
    }

    public function render(): View
    {
        return view('native.prototype.viability', [
            'feedRows' => $this->feedRows(),
            'qwertyLetters' => $this->qwertyLayout(),
        ]);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function qwertyLayout(): array
    {
        // QWERTY compacto en 3 filas.
        $rows = [
            ['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p'],
            ['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l'],
            ['z', 'x', 'c', 'v', 'b', 'n', 'm'],
        ];
        $out = [];
        foreach ($rows as $r) {
            $row = [];
            foreach ($r as $letter) {
                $row[$letter] = $letter;
            }
            $out[] = $row;
        }

        return $out;
    }
}
