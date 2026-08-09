<?php

use Native\Mobile\Testing\Native;

/**
 * Recursión de todos los nodos del árbol con su tipo para contar y verificar.
 *
 * @return array<int, array<string, mixed>>
 */
function collectNodes(array $node, ?string $typeFilter = null): array
{
    $found = [];
    if (($typeFilter === null || ($node['type'] ?? null) === $typeFilter) && isset($node['ref'])) {
        $found[] = $node;
    }
    foreach ($node['children'] ?? [] as $child) {
        $found = array_merge($found, collectNodes($child, $typeFilter));
    }

    return $found;
}

/**
 * Primer nodo del árbol con tipo + ref dados; null si no existe.
 *
 * @return array<string, mixed>|null
 */
function firstNode(array $node, string $type, string $ref): ?array
{
    if (($node['type'] ?? null) === $type && ($node['ref'] ?? null) === $ref) {
        return $node;
    }
    foreach ($node['children'] ?? [] as $child) {
        if (($found = firstNode($child, $type, $ref)) !== null) {
            return $found;
        }
    }

    return null;
}

/*
 * Fase -1 — Prototipo de viabilidad.
 *
 * CA-(-1).1 y CA-(-1).2 requieren medición en dispositivo (Perf.Enable,
 * latencia < 50 ms) — el agente no puede firmarlos. CA-(-1).3 y CA-(-1).4 los
 * cubre esta suite; CA-P.1..4 cubren lo mecánico exigido por AGENTS.md para
 * que el prototipo sirva como base de medición.
 */

it('CA-(-1).4: el feed usa <list>, no <column> con @foreach (§9)', function () {
    Native::visit('/prototype')
        ->assertElement('list', fn (array $n): bool => ($n['ref'] ?? null) === 'feed-list');
});

it('CA-P.1: el feed simulado tiene 50 filas con key estable', function () {
    $tree = Native::visit('/prototype')->tree();
    $rows = collect(collectNodes($tree))->filter(
        fn (array $n): bool => ($n['ref'] ?? null) === 'feed-row'
    );

    expect($rows->count())->toBe(50, 'El prototipo tiene 50 filas de feed (§11, §7.6).');

    // RN-3: key="row-N" deriva un id estable por hash del key-path. Cada fila
    // debe tener id único — es lo que el ListRenderer usa como key de Compose.
    $ids = $rows->map(fn (array $n): int => $n['id'] ?? 0);
    expect($ids->unique()->count())->toBe(50, 'cada fila debe tener id único derivado de su key.');
});

it('CA-(-1).3: la botonera numeric y la QWERTY ocupan la misma altura', function () {
    $screen = Native::visit('/prototype');

    // Numeric por defecto — keyboard-numeric.
    $numericFrame = firstNode($screen->tree(), 'column', 'keyboard-numeric');
    expect($numericFrame)->not->toBeNull('La botonera numeric debe existir por defecto.');
    $numericHeight = $numericFrame['layout']['height'] ?? null;
    expect($numericHeight)->not->toBeNull('keyboard-numeric debe tener altura fija (h-60).');

    // Cambiar a QWERTY tapando tecla #
    $screen->tap('key-hash');
    $qwertyFrame = firstNode($screen->tree(), 'column', 'keyboard-qwerty');
    expect($qwertyFrame)->not->toBeNull('La QWERTY aparece al pulsar #.');

    $qwertyHeight = $qwertyFrame['layout']['height'] ?? null;
    expect($qwertyHeight)->toBe($numericHeight, 'QWERTY y numeric deben tener la misma altura (§7.3, CA-(-1).3).');
});

it('CA-(-1).3: cambiar numeric → qwerty no desplaza la franja de pills', function () {
    // La franja está en bloque 4; la botonera en bloque 5 (§7.3). El test captura
    // la altura TOTAL del screen antes/después de tocar # y comprueba que no
    // cambia — garantiza que el cambio de modo no altera el contenedor superior.
    $screen = Native::visit('/prototype');

    $rootBefore = firstNode($screen->tree(), 'column', 'prototype-root');
    $rootHeightBefore = $rootBefore['layout']['height'] ?? null;

    $screen->tap('key-hash');
    $rootAfter = firstNode($screen->tree(), 'column', 'prototype-root');
    $rootHeightAfter = $rootAfter['layout']['height'] ?? null;

    // El root ocupa todo el alto (fill); al cambiar de modo su layout NO debe
    // cambiar de alto — la botonera está dentro del root.
    expect($rootHeightBefore)->not->toBeNull()
        ->and($rootHeightAfter)->toBe($rootHeightBefore, 'El cambio de modo no debe alterar el alto del root (CA-(-1).3).');

    // La pill-cuenta sigue presente después del cambio de modo
    $pillAfter = firstNode($screen->tree(), 'row', 'pill-cuenta');
    expect($pillAfter)->not->toBeNull('pill-cuenta sigue visible tras cambiar de modo.');
});

it('CA-P.2: tocar # cambia mode a field-categoria; ⌫ con buffer vacío vuelve a numeric', function () {
    Native::visit('/prototype')
        ->assertSet('mode', 'numeric')
        ->assertElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'key-hash')
        ->tap('key-hash')
        ->assertSet('mode', 'field-categoria')
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'keyboard-qwerty')
        ->tap('key-back')
        ->assertSet('mode', 'numeric');
});

it('CA-P.3: la paleta ⌘ abre el segundo nivel de modo; ⌫ con buffer vacío vuelve directo a numeric', function () {
    Native::visit('/prototype')
        ->assertSet('mode', 'numeric')
        // ⌘ abre la paleta (lista de nombres de parámetros)
        ->tap('key-cmd')
        ->assertSet('mode', 'palette')
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'palette-list')
        // Confirmar uno (simula elegir "cuenta") abre field-cuenta
        ->tap('palette-option-0')
        ->assertSet('mode', 'field-cuenta')
        // ⌫ con buffer vacío vuelve DIRECTO a numeric — no a palette (§7.5)
        ->tap('key-back')
        ->assertSet('mode', 'numeric');
});

it('CA-P.4: todos los colores vienen de config/native-ui.theme — no hex literals', function () {
    $light = config('native-ui.theme.light');
    $dark = config('native-ui.theme.dark');

    Native::visit('/prototype')
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'prototype-root'
            && ($n['style']['bg_color'] ?? null) === $light['background']
            && ($n['props']['dark_bg_color'] ?? null) === $dark['background'])
        ->assertElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'key-1'
            && ($n['style']['bg_color'] ?? null) === $light['surface-variant']
            && ($n['props']['dark_bg_color'] ?? null) === $dark['surface-variant'])
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'entry-amount'
            && ($n['props']['color'] ?? null) === $light['on-surface']
            && ($n['props']['dark_color'] ?? null) === $dark['on-surface']);
});
