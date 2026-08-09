# Prototipo de viabilidad (Fase -1)

- **ID:** `2026-08-08-prototipo-viabilidad-fase-neg-1`
- **Estado:** Implementada
- **Fecha:** 2026-08-08

## Contexto

Antes de construir el resto del producto, hay una sola pregunta que puede
invalidar todo: **¿aguanta SuperNative el ritmo de un teclado?** El runtime de
NativePHP Mobile v4 re-ejecuta `render()` entero en cada pulsación (verificado en
`reconciliacion-plataforma.md` E-2), y el feed de movimientos es el subárbol
grande. Sin medir con datos del tamaño real, cualquier verde es un falso verde.

Este prototipo es **desechable**: su único propósito es informar la decisión de
seguir con SuperNative o caer a la ruta de escape web view (§10). No toca base de
datos, no toca modelos, no toca servicios — todo es estático en memoria.

La product spec en `specs/2026-08-07-finanzas-personales-search-first/spec.md`
§11 "Fase -1" y §7.6 "Presupuesto de latencia" son la fuente; esta feature spec
reformula esos criterios para el flujo TDD del proyecto.

## Objetivo

Al terminar: una pantalla única que reproduzca el árbol de P2 al tamaño real —
rejilla numérica, QWERTY, línea de entrada, franja de *pills* editables y un feed
simulado de 50 filas con `->key()` por fila — lista para medir latencia en
dispositivo. Si CA-(-1).1/2 fallan, se abandona SuperNative.

## Fuera de alcance

- Cualquier persistencia: BD, Eloquent, servicios, migraciones, settings.
- Cualquier lógica de negocio: conversión, invariantes, saldos, sugerencias reales.
- Cualquier otra pantalla del producto (P1..P13). Solo una pantalla.
- Cualquier UI fuera de lo que mide el árbol: ajustes, autenticación, navegación.
- La medición en sí — el agente no puede medir la latencia sin dispositivo. El
  código incluye las palancas verificables (key por fila, nº de filas acotado,
  `#[Computed(persist: true)]` donde aplique) y los tests cubren lo mecánico,
  pero la validación con `Perf.Enable` la hace el usuario en dispositivo.

## Requisitos funcionales

- **RF-1** Una pantalla única en `/prototype` (sin tocar la ruta `/` existente),
  registrada con `Route::native('/prototype', ...)`.
- **RF-2** Estado de captura efímero en propiedades públicas del `NativeComponent`:
  `amountBuffer` (string, acumula dígitos), `type` ('expense'|'income'),
  `mode` ('numeric'|'qwerty'|'palette'|'field-cuenta'|… — los que pinta §7.5).
- **RF-3** La rejilla numérica de §7.4 — 4 columnas, 16 posiciones — dibujada con
  `<pressable>` dentro de `<row>`/`<column>`. Las 12 fijas (0-9, decimal, ⌫) más
  `#`, `⌂`, `$`, `⌘`.
- **RF-4** La QWERTY de §7.5 — 26 letras, espacio, retroceso, confirmar — como
  rejilla nativa. La misma QWERTY sirve para `#`, `⌂` y `⌘` filtrando un catálogo
  distinto; en el prototipo solo es Ministerio demostrable del cambio de modo.
- **RF-5** Una línea de entrada con `<text>` de solo lectura que muestra `amountBuffer`
  precedido del signo (`−`/`+`) derivado de `type` — nunca un campo de texto real.
- **RF-6** Franja de *pills* editable inmediatamente sobre la botonera. Orden fijo:
  cuenta · fecha · categoría · comercio · moneda (§7.3). En el prototipo son
  datos estáticos, pero al menos una *pill* opcional (categoría) se puede
  añadir/quitar para validar que el layout no salta.
- **RF-7** Feed simulado de 50 filas, datos estáticos en memoria, renderizadas con
  `<list>` (o `<virtual-list>`) — nunca `<column>` con `@foreach` (§9). Cada fila
  con `key()` derivado de un índice estable.
- **RF-8** Cambio de modo: tocar `#`/`⌂`/`⌘` cambia `mode`, re-renderiza la
  botonera. Retroceso con buffer vacío vuelve a `numeric`. La paleta `⌘` abre el
  segundo nivel de modo — el más caro — y ese flujo `[DEBE]` estar cubierto.
- **RF-9** La botonera numérica y la QWERTY **tienen la misma altura total**, para
  que cambiar de modo no desplace nada por encima de la franja (§7.3, §7.5, CA-(-1).3).

## Reglas de negocio

- **RN-1** Estado 100% en PHP. Nada de inputs nativos enfocados en la pantalla
  (§7.2). El monto se acumula en `amountBuffer` desde los taps de `<pressable>`.
- **RN-2** `#[Computed(persist: true)]` para la consulta del feed (aunque sea
  estática en memoria) — es el patrón que §7.6 exige para que el caché no se
  vacíe en cada iteración del bucle de eventos.
- **RN-3** `->key()` por fila del feed con valor estable, no el índice del bucle.
  La diferencia entre feed diff estable y recomposición entera es la palanca
  principal de latencia (§7.6).
- **RN-4** El feed se limita a un número acotado (50). El coste en PHP por
  pulsación crece con el tamaño del árbol; el feed es el subárbol grande.
- **RN-5** Colores solo de tokens de `config/native-ui.php` (`bg-theme-surface`,
  `text-theme-on-surface-variant`, etc.). Mismo criterio que el resto de
  pantallas — `NativeHomeTest` ya lo verifica vía asserts.

## Modelo de datos

Ninguno. Sin migraciones, sin tablas, sin Eloquent pura

## Pantallas

- **Prototipo (`/prototype`)** — `app/NativeComponents/Prototype/Viability.php` +
  `resources/views/native/prototype/viability.blade.php`.

Disposición vertical (§7.3), de arriba abajo:

0. (sin barra superior — el prototipo no necesita chrome nativo)
1. Feed simulado (50 filas)
2. Lista de sugerencias (modal: visible solo en `mode != numeric`)
3. Línea de entrada (signo tocable + `amountBuffer`)
4. Franja de *pills* (cuenta · fecha · categoría · comercio · moneda)
5. Botonera activa (numeric / qwerty / field / palette)

`refs` exigidos por las pruebas:

- `prototype-root` (column raíz)
- `feed-list` (la `<list>`), `feed-row` (cada fila del feed)
- `entry-amount` (el `<text>` que muestra `amountBuffer`)
- `entry-sign` (el `<text>`/`<pressable>` con el signo tocable)
- `pill-cuenta`, `pill-fecha`, `pill-categoria`, `pill-comercio`, `pill-moneda`
- `key-1`..`key-16` (las teclas de la rejilla numérica)
- `key-q-*` (las teclas QWERTY), `key-back`, `key-confirm`
- `palette-list` (las opciones del modo `⌘`)
- `key-save` (la tecla de guardar; en el prototipo solo cambia un estado)

## Criterios de aceptación

Cada línea `→ tests/...Test.php`.

- [x] **CA-(-1).3** (cubre RF-9, RN-1) El cambio entre la rejilla numérica y la
  QWERTY no desplaza nada por encima de la franja de *pills*. Ambas botoneras
  ocupan la misma altura.
  → `tests/Feature/PrototypeViabilityTest.php`
- [x] **CA-(-1).4** (cubre RF-3, RF-7) Se confirma, contra el código instalado
  (`vendor/nativephp/`), que existen los primitivos necesarios: rejilla de
  botones (`<pressable>`), texto de solo lectura (`<text>`) y lista desplazable
  (`<list>` o `<virtual-list>`).
  → `tests/Feature/PrototypePrimitivesTest.php`

Adicional (no en la spec producto, exigido por el flujo TDD de AGENTS.md):

- [x] **CA-P.1** (cubre RF-7, RN-3) El feed tiene 50 filas, cada una con un `id`
  estable derivado del `key` de Blade, no del contador.
  → `tests/Feature/PrototypeViabilityTest.php`
- [x] **CA-P.2** (cubre RF-8) Tocar `#` cambia `mode` a `field-categoria`; tocar
  `⌫` con buffer vacío vuelve a `mode = 'numeric'`.
  → `tests/Feature/PrototypeViabilityTest.php`
- [x] **CA-P.3** (cubre RF-8) El flujo `⌘` → elegir parámetro de la paleta →
  abre el segundo nivel de modo; retroceso con buffer vacío vuelve directo a
  `numeric`, no recorre los niveles en orden (§7.5 "cancelar con dos niveles").
  → `tests/Feature/PrototypeViabilityTest.php`
- [x] **CA-P.4** (cubre RN-5) Todos los colores vienen de `config('native-ui.theme')`,
  no hex literals.
  → `tests/Feature/PrototypeViabilityTest.php`

**Pendiente — requiere dispositivo (el agente no puede firmar):**

- [ ] **CA-(-1).1** — latencia perceptible en dispositivo físico a ritmo rápido.
- [ ] **CA-(-1).2** — medición con `Perf.Enable` / `Perf.Export`, latencia < 50 ms,
  anotando `render` y `toArray` por separado.

## Decisiones abiertas

- **DP-P.1** ¿`<list>` o `<virtual-list>` para el feed? `<list>` virtualiza en
  Compose; `<virtual-list>` además ventana del lado de PHP. Para 50 filas estáticas
  `<list>` basta. Decisión: **`<list>`**.

- **DP-P.2** ¿Dibujar cursor en la línea de entrada? Sin campo de texto no hay
  cursor del sistema. §7.2 menciona dibujarlo a mano. Para la medición de
  latencia es irrelevante; se omite en el prototipo.
