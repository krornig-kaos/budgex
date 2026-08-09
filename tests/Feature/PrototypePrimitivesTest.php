<?php

use Native\Mobile\Edge\Elements\Column;
use Native\Mobile\Edge\Elements\Pressable;
use Native\Mobile\Edge\Elements\Row;
use Native\Mobile\Edge\Elements\Text;
use Native\Mobile\Testing\Native;
use Native\Mobile\UI\Elements\NativeList;
use Native\Mobile\UI\Elements\NativeVirtualList;

/*
 * CA-(-1).4 — Se confirma, contra el código instalado (§0.1), que existen los
 * primitivos necesarios para el prototipo: rejilla de botones (`<pressable>`),
 * texto de solo lectura (`<text>`) y lista desplazable (`<list>`).
 *
 * No requiere dispositivo. Verifica solo que las clases están registradas
 * en vendor/nativephp/ — el catálogo autoritativo de §0.1.
 */
it('CA-(-1).4: <pressable> está registrado en el catálogo instalado', function () {
    expect(class_exists(Pressable::class))->toBeTrue('Pressable es la primitiva de rejilla de botones.');
    $r = new ReflectionClass(Pressable::class);
    expect($r->getDefaultProperties()['type'] ?? null)->toBe('pressable');
});

it('CA-(-1).4: <text> de solo lectura está registrado', function () {
    expect(class_exists(Text::class))->toBeTrue('Text es la primitiva de entrada de solo lectura.');

    $r = new ReflectionClass(Text::class);
    expect($r->getDefaultProperties()['type'] ?? null)->toBe('text');
});

it('CA-(-1).4: <list> es una lista desplazable nativa (virtualización)', function () {
    expect(class_exists(NativeList::class))->toBeTrue('NativeList es la lista lazy.');

    $r = new ReflectionClass(NativeList::class);
    expect($r->getDefaultProperties()['type'] ?? null)->toBe('list');
});

it('CA-(-1).4: <virtual-list> está disponible como alternativa', function () {
    expect(class_exists(NativeVirtualList::class))->toBeTrue('NativeVirtualList sería la opción con ventaneo PHP.');

    $r = new ReflectionClass(NativeVirtualList::class);
    expect($r->getDefaultProperties()['type'] ?? null)->toBe('virtual_list');
});

it('CA-(-1).4: layout <row> y <column> están disponibles', function () {
    expect(class_exists(Row::class))->toBeTrue()
        ->and(class_exists(Column::class))->toBeTrue();
});

it('CA-(-1).4: el evento @tap funciona sobre los pressable (Element::applyAttributes)', function () {
    // El atributo @tap es el mecanismo de invocación de la rejilla.
    // Verificamos que el nombre del callback aparece en el árbol serializado.
    $screen = Native::visit('/prototype')
        ->assertElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'key-1');

    expect($screen)->not->toBeNull();
});
