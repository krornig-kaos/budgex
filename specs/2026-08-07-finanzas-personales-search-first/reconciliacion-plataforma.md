# Reconciliación spec ↔ plataforma real

**Estado:** resuelto — aplicado en `spec.md` v1.1. Queda un `[DECIDIR]` abierto (B-8).
**Aplica a:** `spec.md` en esta misma carpeta

Este documento es el **registro de evidencia** detrás de los cambios de la 1.0 a la
1.1: los conflictos entre la spec original y la plataforma real del repositorio, más
los defectos internos de la spec encontrados al revisarla. Se conserva para que
ninguna de esas decisiones se reabra sin volver a ver la prueba.

Todo lo marcado como "verificado" fue comprobado leyendo el código de
`vendor/nativephp/` y `nativephp/android/`, con ruta y línea. Nada aquí es
suposición.

| # | Resolución |
|---|---|
| B-1 | **Resuelto** — NativePHP Mobile v4. `spec.md` §10, DP-4 |
| B-2 | **Resuelto** — teclado propio sin campo de texto. §7.4, §7.1 |
| B-3 | **Resuelto** — CA-1.3 reescrito a criterio observable |
| B-4 | **Resuelto** — háptica fuera de alcance del MVP. §7.4 |
| B-5 | **Resuelto** — dirección de tasa invertida y conversión por división. §4.6, INV-4 |
| B-6 | **Resuelto** — orden de tres migraciones documentado. §10 |
| B-7 | **Resuelto** — `DB::statement()` para índice parcial y vista. §10 |
| B-8 | **Abierto** — `schema_version` queda como `[DECIDIR]` en §10 |
| N-1 | **Resuelto** — franja de *pills* como nodo hermano; `<bottom-bar>` prohibido sin chrome. §7.2 |

---

## A. Bloqueantes

### B-1 · El stack de la sección 10 contradice el repositorio · **DP-4**

`spec.md` §10 recomienda **Flutter + Drift + Riverpod**. El repositorio es
**NativePHP Mobile v4 + Laravel 13 + PHP**, con la UI en SwiftUI / Jetpack Compose
generada desde Blade (`app/NativeComponents/`, `resources/views/native/`).

La justificación que da la spec para elegir Flutter es *"control total del teclado
propio; el requisito de 7.4 es el que decide"*. Ese razonamiento **ya no se sostiene**:
ver B-2. El requisito de teclado propio sí es alcanzable en NativePHP, solo que por
otra vía.

**Hay que decidir DP-4 explícitamente y reescribir §10.** Si la respuesta es
NativePHP, §10 queda:

| Capa | Real |
|---|---|
| Framework | NativePHP Mobile v4 (Laravel 13, PHP 8.5) |
| Persistencia | SQLite vía Eloquent + migraciones de Laravel |
| Estado | Propiedades públicas del `NativeComponent` + `#[Computed]` |
| Búsqueda difusa | PHP en memoria sobre los catálogos |

Si la respuesta es Flutter, este repositorio no sirve y hay que empezar otro.

---

### B-2 · Las instrucciones de implementación de §7.4 son imposibles en EDGE

§7.4 prescribe literalmente:

- iOS — *"sustituir `inputView` del campo por la vista propia"*
- Android — *"`showSoftInputOnFocus = false` con vista propia"*

**Verificado: no existe ninguna de esas dos capacidades.** Búsqueda exhaustiva de
`showSoftInputOnFocus`, `inputView`, `keyboard=false` y cualquier control de foco en
`vendor/nativephp/mobile-ui/resources/{android,ios}/`, `vendor/nativephp/mobile-ui/src/`
y `vendor/nativephp/mobile/src/Edge/`: **cero resultados**. No hay prop de autofoco,
no hay evento `@focus`, no hay API para pedir foco.

**Pero el objetivo del producto sí es alcanzable**, por una vía distinta y de hecho
más simple: **no usar ningún campo de texto en modo numérico**.

- El monto se dibuja como `<text>` alimentado por estado PHP.
- El teclado es una rejilla de `<pressable>` dentro de `<column>`/`<row>`.
- `Element.php:519-578,672-713` soporta `@tap`, `@tapDown`/`@pressDown`,
  `@tapUp`/`@pressUp`, `@longTap`, `on_double_tap`.
- Sin campo de texto en el árbol, **no hay teclado de sistema que suprimir**: el
  problema desaparece en lugar de resolverse.

El coste: hay que **dibujar el cursor a mano** si se quiere uno. No hay campo nativo
enfocado sin teclado.

**Acción:** reescribir el bloque "Implementación" de §7.4 con la vía de
`<pressable>`, y añadir a §7.1 que el estado del monto vive en PHP, no en un
campo de texto.

Para el **modo búsqueda** (`@` / `#`), donde §7.4 sí quiere el teclado del sistema
por el autocorrector y el dictado, se usa un campo real:
`<outlined-text-input>`, `<filled-text-input>` o `<bare-text-input>`
(`vendor/nativephp/mobile-ui/src/Elements/BaseTextInput.php`).
Ojo: **`<text-input>` a secas no está registrado** en esta instalación
(`NativeServiceProvider.php:719-722` lo excluye a propósito; el manifiesto
`vendor/nativephp/mobile-ui/nativephp.json` registra los otros tres pero no ese).
Usarlo lanza `Unknown native element type` en
`NativeElementCollector.php:1216`. El ejemplo `<native:text-input>` de
`.claude/skills/nativephp-mobile/SKILL.md:122` está obsoleto para este proyecto.

---

### B-3 · `CA-1.3` no es verificable ni implementable como está escrito

§7.4 exige *"medir una vez la altura del teclado del sistema y dar esa misma altura
al teclado propio"*, y `CA-1.3` lo convierte en criterio de aceptación.

**Verificado: la altura del IME no llega nunca a PHP.** Los observadores de
`keyboardWillShow` existen solo en Swift interno
(`vendor/nativephp/mobile/resources/xcode/NativePHP/ContentView.swift`,
`NativeUIScrollViewRenderer.swift`) y no se exponen. Las
`bridge_functions` del plugin native-ui en `nativephp.json` son exactamente dos
(`NativeUI.Theme.Set`, `NativeUI.Transition.Set`) — ninguna consulta insets.

Lo que **sí** existe: `NativeUIRenderer.kt:60` aplica `.imePadding()` global e
incondicional en Android; iOS usa `.safeAreaInset(edge:.bottom)`. La evitación del
teclado es automática, pero **no configurable ni consultable**.

**Acción:** o se reescribe `CA-1.3` a algo observable (p. ej. *"la altura del teclado
propio es una constante fija en dp; el salto al abrir el teclado del sistema se
acepta"*), o se elimina. Un criterio de aceptación que nadie puede medir no es un
criterio de aceptación.

---

### B-4 · La háptica diferenciada de §7.4 no existe

§7.4 exige *"emitir retroalimentación háptica **distinta** en el cambio de modo"*.

**Verificado: solo hay un zumbido, sin parámetros.**
`Native\Mobile\Facades\Device::vibrate()` (`vendor/nativephp/mobile/src/Device.php:54-66`)
llama `nativephp_call('Device.Vibrate', '{}')` — sin argumentos.

- Android (`nativephp/android/.../functions/DeviceFunctions.kt:39-61`):
  `VibrationEffect.createOneShot(200, DEFAULT_AMPLITUDE)` → **200 ms**.
- iOS (`vendor/nativephp/mobile/.../Functions/DeviceFunctions.swift:21-31`):
  `AudioServicesPlaySystemSound(kSystemSoundID_Vibrate)` → vibración completa.

Cero resultados para `UIImpactFeedbackGenerator`, `UISelectionFeedbackGenerator`,
`performHapticFeedback`. No hay estilos light/medium/heavy ni tick de selección.
`Native\Mobile\Haptics` está `@deprecated` y reenvía a lo mismo.

Un zumbido de 200 ms por pulsación no sirve como feedback de teclado, y "distinta"
es imposible con una sola primitiva sin parámetros.

**Acción:** degradar ese `[DEBE]` a `[NO DEBE]` usar háptica en las teclas, y marcar
la háptica diferenciada como fuera de alcance del MVP hasta que exista un plugin.

---

## B. Correcciones al modelo de datos

### B-5 · `rate_micro` en la dirección nativa→base pierde precisión hasta romper INV-4

**Este defecto es de la spec, no de la plataforma, y es el más grave del documento.**

- §4.3 define `exchange_rates.rate_micro` como *unidades de quote por 1 de base*, ×1e6.
  Base USD, quote VES, 40 Bs/USD → `40000000`. Correcto.
- §4.6 define `transactions.rate_micro` como **`nativa -> base`**, ×1e6.

Para una cuenta en VES con base USD, esa segunda dirección es `1/40 = 0,025` →
`rate_micro = 25000`. Funciona. Pero la magnitud se degrada con la inflación:

| Tasa (Bs/USD) | `rate_micro` nativa→base | Error relativo por redondeo |
|---|---|---|
| 40 | 25 000 | ~0,004 % |
| 1 000 | 1 000 | 0,1 % |
| 100 000 | 10 | **10 %** |
| 1 000 000 | 1 | **100 %** |
| > 1 000 000 | **0** | conversión destruida |

INV-4 exige que `base_amount_minor` cuadre con aplicar `rate_micro` sobre
`amount_minor` *"dentro de la tolerancia de una unidad mínima"*. Con `rate_micro = 10`
eso es imposible por varios órdenes de magnitud. El bolívar ha sido redenominado tres
veces; tasas de seis y siete cifras son históricamente reales en el mercado que la
spec declara como caso de diseño de referencia.

**Recomendación:** almacenar siempre la tasa en la dirección de magnitud grande —
la misma de §4.3, base→quote ×1e6 — y **dividir** para obtener la base:

```
base_amount_minor = round(amount_minor * 1e6 / rate_micro)
```

Añadiendo a `transactions` un `rate_base_code` / `rate_quote_code` explícitos para
que la dirección nunca dependa de una convención implícita. Es un cambio de dos
columnas ahora y una migración de datos imposible después.

### B-6 · FK circular entre `transaction_lines` y `projection_items`

§4.7 declara `transaction_lines.projection_item_id → projection_items(id)` y §4.8
declara `projection_items.executed_line_id → transaction_lines(id)`. Ciclo.

SQLite lo tolera, pero el `Schema::create()` de Laravel no puede crear ambas con su
FK en una sola pasada. **Acción:** dejar constancia en §4 de que el orden es tres
migraciones — crear `transaction_lines` sin la FK, crear `projection_items`, y una
tercera que añade la FK que falta. No es un cambio de diseño, es una nota de
implementación que evita una hora perdida.

### B-7 · Construcciones SQL que el Schema Builder no cubre

Todas resolubles con `DB::statement()` dentro de la migración, pero conviene
anotarlo en §4 para que no se "traduzcan" a algo distinto:

- El índice parcial `idx_tx_date ... WHERE deleted_at IS NULL` (§4.6) — el builder
  de Laravel no expresa índices parciales.
- La vista `v_account_balances` (§4.10) — no hay `Schema::createView()`.
- `PRIMARY KEY (account_id, as_of_date)` compuesta en `account_snapshots` (§4.9) —
  sí se expresa con `$table->primary([...])`, sin problema.

### B-8 · `settings.schema_version` duplica la tabla `migrations`

§4.1 lo exige y §10 remata con *"`settings.schema_version` se mantiene actualizado"*.
Laravel ya versiona el esquema en su tabla `migrations`, y en dispositivo corre
`migrate --force` al arrancar (verificado en `LaravelEnvironment.kt:775` y
`NativePHPApp.swift:69`). Mantener a mano un segundo contador es una fuente de
desincronización sin contrapartida.

**Recomendación:** eliminar `schema_version` de las claves obligatorias, o
redefinirlo como *versión del formato de datos del usuario*, que es algo distinto de
la versión del esquema.

---

## C. Notas de plataforma que afectan al diseño de pantallas

### N-1 · La franja de *pills* de §7.2 tiene una trampa silenciosa

§7.2 exige que la franja de *pills* esté *"siempre visible, nunca tapada por el
teclado"*, inmediatamente sobre el teclado.

Hay dos mecanismos y uno falla en silencio:

- **`<bottom-bar>`** — `NativeComponent::resolveBottomBar()` solo se invoca dentro de
  las dos ramas de chrome nativo (`NativeComponent.php:939` tabs, `:974` stack). Sin
  `<top-bar>` ni `<bottom-nav>` en la pantalla, la ejecución cae a `return $content;`
  en la línea 983 y **la barra jamás se iza, sin error ni aviso**.
- **`<floating-overlay>`** (`vendor/nativephp/mobile-ui/src/Builders/FloatingOverlay.php`,
  `->bottom()`, `->offset()`) — funciona sin chrome
  (`NativeUIFloatingOverlayHost` usa `Alignment.BottomCenter` +
  `navigationBarsPadding()`), pero aplica `navigationBarsPadding`, **no** `imePadding`.

Como el teclado numérico será propio (B-2), la franja puede ser simplemente el nodo
inmediatamente anterior a la rejilla dentro del mismo `<column>` — la vía más
predecible. `<bottom-bar>` solo si P2 lleva `<top-bar>`.

### N-2 · Scroll y listas largas: cubierto

El feed de §7.2 y §9-P3 tiene virtualización real: `<list>`, `<virtual-list>`,
`<lazy-grid>` y `<scroll-view>` son todos lazy en Compose. `<virtual-list>` además
hace ventaneo del lado de PHP (`count`, `window-from`, `window-to`,
`on-window-change`), lo que acota el tamaño del árbol serializado — relevante cuando
el histórico crezca. Aviso: su docblock apunta a `mobile-air`, paquete **no
instalado**; el estado de la ventana hay que cablearlo a mano.

Atención para §7.2: `ScrollViewRenderer` (`ContainerRenderers.kt:334-337`) y
`ListRenderer` (`ListRenderer.kt:102`) llaman `LocalSoftwareKeyboardController.hide()`
al arrastrar en vertical, y no es desactivable desde PHP. Con teclado propio da igual;
con el teclado del sistema en modo búsqueda, desplazar la lista de sugerencias lo
cerrará.

### N-3 · `php artisan native:validate` da falsos positivos

`vendor/nativephp/mobile/src/Validation/BladeTemplateAnalyzer.php:10-27` valida contra
una lista fija de 26+4 elementos que **no incluye** `pressable`, `list`, `lazy_grid`,
`outlined_text_input`, `bottom_bar`, `canvas` ni otros de los 57 tags reales. Marcará
`Unknown native element type` sobre markup correcto. No tratar su salida como
autoridad.

### N-4 · Lo que sí está confirmado y no hay que investigar

- Eloquent, query builder y `DB::` crudo funcionan con normalidad en dispositivo;
  SQLite es el único driver (`.claude/skills/nativephp-mobile/SKILL.md:295`).
- `migrate --force` corre al arrancar; **`db:seed` nunca**. Las monedas iniciales, las
  categorías `Sin categoría` de §4.5 y los ajustes de §4.1 tienen que sembrarse desde
  el `up()` de una migración, e idempotente para el caso de actualización.
- La consulta de §6.6 usa `date('now','-90 days')`, sintaxis SQLite — válida aquí, pero
  queda atada al driver.

---

## D. Lo único que sigue abierto

**B-8 · `settings.schema_version`.** Queda como `[DECIDIR]` al final de §10. No
bloquea la Fase 0 — se puede implementar el resto del esquema y resolverlo antes de
cerrarla. Las dos salidas son eliminarlo de las claves obligatorias de §4.1, o
redefinirlo como versión del *formato de datos del usuario*, distinta de la versión
del esquema que Laravel ya lleva en su tabla `migrations`.
