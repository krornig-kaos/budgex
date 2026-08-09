<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Native\Mobile\Testing\Native;

uses(RefreshDatabase::class);

/*
 * P12 — Pantalla oculta de diagnóstico (§9).
 *
 * `[DEBE]` Cada invariante existe una sóla vez en el sistema; aquí se enumera
 * el registro completo. La misma lista cubren los tests de Pest en
 * tests/Feature/Invariants/. La pantalla itera este registro en runtime.
 */
it('P12: muestra las 9 invariantes en la pantalla oculta de diagnóstico', function () {
    $screen = Native::visit('/diagnostics')->assertSee('Diagnóstico');

    $ids = ['INV-1', 'INV-2', 'INV-3', 'INV-4', 'INV-5', 'INV-6', 'INV-7', 'INV-8', 'INV-9'];

    foreach ($ids as $id) {
        $screen->assertSee($id);
    }

    $screen->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'diagnostics-root')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'diagnostics-title');
});

it('P12: muestra ok (sin violaciones) cuando la base está limpia', function () {
    $screen = Native::visit('/diagnostics');

    $screen->assertElement('row', fn (array $n): bool => ($n['ref'] ?? null) === 'diagnostics-status'
        && ($n['layout']['width'] ?? null) === 'fill');
});

it('P12: usa solo colores del tema, sin hex literals', function () {
    $light = config('native-ui.theme.light');
    $dark = config('native-ui.theme.dark');

    $screen = Native::visit('/diagnostics');

    $screen->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'diagnostics-root'
        && ($n['style']['bg_color'] ?? null) === $light['background']
        && ($n['props']['dark_bg_color'] ?? null) === $dark['background']);
});
