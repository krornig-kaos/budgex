# Reconciliación spec ↔ plataforma real

**Estado:** aplicado en `spec.md` v1.2.
**Aplica a:** `spec.md` en esta misma carpeta

Dos rondas de verificación. La **ronda 1** (secciones A–D) revisó la spec 1.0 contra
la plataforma. La **ronda 2** (sección E) revisó la 1.1 del autor, que introdujo
requisitos nuevos sobre el runtime.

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

## D. Lo único que sigue abierto de la ronda 1

**B-8 · `settings.schema_version`.** Ahora es **DP-9** en §12, con la recomendación de
redefinirlo como versión del *formato de datos del usuario* — que sí tiene un uso
real desde que existe CA-2.5: validar un respaldo antes de importarlo. No bloquea la
Fase 0.

---

## E. Ronda 2 — verificación de la 1.1 del autor

La 1.1 del autor se editó sobre la 1.0, no sobre la 1.1 anterior, de modo que
revirtió correcciones ya aplicadas. Además introdujo requisitos nuevos sobre el
runtime que hubo que verificar.

### E-0 · Regresión: la corrección de `rate_micro` se había perdido — **RESTAURADA**

La 1.1 del autor volvía a `rate_micro -- nativa -> base` en §4.6 y a la redacción
original de INV-4, sin `rate_base_code` / `rate_quote_code`.

`bcmath` (§6.1, nuevo en esa versión) **no sustituye** esta corrección: ataca el
desbordamiento al *operar*, mientras que el fallo de `rate_micro` ocurre al
*almacenar*. Cuando `1e6/R` se redondea a un entero pequeño la información ya se
perdió, y ninguna aritmética posterior —por exacta que sea— la recupera. El riesgo
era mayor que antes, porque la presencia de un `[DEBE]` numérico prominente da la
impresión de que la aritmética ya está cubierta.

Restaurado en `spec.md` §4.6 e INV-4, con la explicación de por qué son dos fallos
distintos. Añadido **CA-0.5** para que exista un test de precisión con tasa de siete
cifras, junto al de desbordamiento (CA-0.4).

### E-1 · `bcmath` — **DISPONIBLE.** GMP — **AUSENTE**

Verificado en el runtime embebido de Android:

- `nativephp/android/app/src/main/cpp/include/php_config.h:394` → `#define HAVE_BCMATH 1`
- `nm` sobre `nativephp/android/app/src/main/staticLibs/arm64-v8a/libphp.a` → símbolos
  `zif_bcadd`, `zif_bcmul`, `zif_bcdiv`, `bcmath_module` presentes.
- `php_config.h:848` → `/* #undef HAVE_GMP */`

El `[DEBE]` de bcmath de §6.1 es implementable. Añadida a la spec la prohibición
explícita de GMP: está en el `php.ini` de escritorio de muchos entornos, así que un
servicio que lo use pasará los tests locales y fallará en dispositivo.

### E-2 · "El feed no se recalcula por pulsación" — **IMPOSIBLE.** Reescrito

La 1.1 del autor exigía en §7.6: *"El re-render de una pulsación toca únicamente la
línea de entrada y la franja de pills. `[NO DEBE]` recalcularse ni redibujarse el
feed."*

Hay que separar los dos verbos:

- **"redibujarse" — alcanzable.** El diff del lado nativo devuelve la referencia del
  nodo anterior cuando `layout`, `style`, `onPress` y `props` no cambiaron, y
  `key(node.id)` permite a Compose saltarse la recomposición. Con el flag de
  memoización de subárbol activo, el subárbol ni siquiera se re-parsea.
- **"recalcularse" — imposible.** El bucle de eventos es
  `render() → toArray() → publish → wait_event`, y **`render()` se re-ejecuta entero
  en cada iteración**. La superficie completa PHP→nativo es
  `nativephp_element_init` / `_publish` / `_wait_event` / `_reset` / `_shutdown`:
  **no existe función para publicar un subárbol**, ni atributo de memoización por
  subárbol, ni `shouldUpdate`. La memoización que sí existe opera *después* de
  construir el nodo y de recorrer todos sus descendientes — ahorra payload, y de
  hecho **añade** trabajo de CPU en PHP (un `serialize()` + hash por nodo).

Reescrito en `spec.md` §7.6 como `[NO DEBE]` especificarse esa exigencia, más los dos
mecanismos que sí funcionan:

- **`->key()` por fila del feed.** Sin clave estable los ids de nodo se desplazan, el
  diff falla y el feed se recompone entero en cada tecla. Es el requisito más fácil
  de omitir y el más caro.
- **`#[Computed(persist: true)]`.** El caché de `#[Computed]` se vacía en **cada**
  iteración del bucle salvo que se declare `persist`. Es el único mecanismo soportado
  para que la consulta del feed no se repita por pulsación.

Ambos son ahora `[DEBE]` en §7.6, y D-8 gana un párrafo: cualquier cálculo que se
cuele en la presentación se paga por tecla.

### E-3 · Descripción del transporte — **INEXACTA.** Corregida

La 1.1 decía *"devuelve un descriptor binario por memoria compartida"*. El mecanismo
real es un **búfer plano binario en el heap del proceso** (`malloc`, magia `NPHE`,
paso de 161 bytes por nodo), expuesto a Kotlin como `NewDirectByteBuffer` sin copia y
empujado por una **llamada JNI directa** desde el hilo de PHP. Los eventos van en
sentido contrario como tramas `NPEV` sobre un mutex/condvar de pthreads.

No hay `mmap`, no hay memoria compartida entre procesos y no hay proceso separado:
todo ocurre en un único espacio de direcciones. La corrección importa porque §0.1 de
la propia spec prohíbe afirmar sobre la plataforma lo que no se puede señalar en el
código.

### E-4 · Háptica diferenciada — **REGRESIÓN.** Retirada otra vez

La 1.1 del autor reintrodujo en §7.5 el `[DEBE]` *"emitir retroalimentación háptica
distinta en el cambio de modo"*, que la ronda 1 ya había retirado (B-4).

Sigue siendo imposible: `Device::vibrate()` no acepta parámetros; Android emite
`createOneShot(200, DEFAULT_AMPLITUDE)` y iOS `kSystemSoundID_Vibrate`. Cero
ocurrencias de `UIImpactFeedbackGenerator`, `UISelectionFeedbackGenerator` o
`performHapticFeedback` en todo `vendor/nativephp/mobile/`. No hay estilos, luego
"distinta" es inexpresable, y 200 ms por tecla es peor que no vibrar.

Retirada de §7.5, con la señal de transición reasignada a lo visual —la rejilla
cambia entera, que es la señal más fuerte disponible— y anotada como fuera de alcance
del MVP.

### E-5 · El prototipo de la Fase -1 medía lo que no es — **CORREGIDO**

La 1.1 especificaba el prototipo como *"sin base de datos, sin modelo… la rejilla, una
línea de entrada y una franja de tres pills estáticas. Nada más."*

Dado E-2, el coste en PHP por pulsación es proporcional al tamaño del árbol que
`render()` reconstruye, y **el feed es el subárbol grande**. Un prototipo sin feed mide
un árbol diminuto, pasa con holgura, y produce un verde que no dice nada sobre la
pantalla real. Es un falso positivo en la única prueba que puede matar el producto.

Corregido: el prototipo `[DEBE]` incluir un feed simulado del tamaño real esperado
(~50 filas, datos estáticos, con `->key()` por fila). CA-(-1).2 mide **con el feed
presente** y exige anotar `render` y `toArray` por separado.

También se concretó **cómo** medir, que la 1.1 no decía: `Perf.Enable` / `Perf.Export`
por el puente, y la línea `PERF [Clase] render=… toArray=… publish=… total=…` que el
runtime emite al log.

Dato útil para calibrar: el propio framework fija su listón en *"por encima de ~30 ms
la escritura se siente con retraso"*, más estricto que los 50 ms de la spec. Su
estimación del tramo no-PHP es ~5–13 ms, lo que deja ~35–45 ms de presupuesto para
`render + toArray`. **No hay ninguna medición de NativePHP publicada en el
repositorio**: los números de referencia que trae son de Swift, Flutter, React Native
y Kotlin. Por eso la Fase -1 es imprescindible y no puede sustituirse por confianza en
la documentación.

### E-6 · Riesgo nuevo detectado: acumulación de latencia al escribir rápido

No estaba en ninguna versión de la spec. Los **eventos no se fusionan** —cada
pulsación encola su propio render en una cola sin límite— pero los **árboles
publicados sí se sobrescriben**. Escribiendo rápido, PHP se retrasa progresivamente y
sus renders intermedios se descartan del lado nativo.

El síntoma no es pérdida de teclas sino cifra a destiempo y a tirones, y **no aparece
pulsando despacio**, que es exactamente como se prueba un prototipo a mano. Añadido a
§7.6 como riesgo conocido y a CA-(-1).1 como condición de prueba.

### E-7 · Tags inexistentes citados en la propia spec — **CORREGIDOS**

§7.2 de la 1.1 mencionaba `native:text-field`, y el glosario `<native:button>`.
`text-field` no existe en el catálogo; `text_input` a secas existe como clase pero
**no está registrado** en esta instalación. Los tres reales son
`<outlined-text-input>`, `<filled-text-input>`, `<bare-text-input>`. El prefijo
`native:` es opcional y este proyecto usa la forma corta.

Corregido en §7.2 y en el glosario. Es menor en consecuencias pero relevante en
credibilidad: aparecía en el mismo documento cuya §0.1 advierte contra inventar tags.

### E-8 · Fuente de verdad de §0.1 — **REDIRIGIDA a local**

La 1.1 exigía clonar un repositorio externo de referencia. El catálogo autoritativo
**ya está en el repositorio y coincide con la versión instalada**: 26 elementos núcleo
en `NativeServiceProvider::registerCoreElements()`, 54 en
`vendor/nativephp/mobile-ui/nativephp.json` bajo `components`, más `bottom_bar` en
`NativeElementCollector.php`. Total 57 tags, con sus props en
`vendor/nativephp/mobile-ui/src/Elements/*.php` y su comportamiento real en los
renderers de `resources/{android,ios}/`.

Un repositorio externo puede ir por delante o por detrás de lo fijado en
`composer.lock`; el código instalado no. Dado que §0.1 existe precisamente para evitar
sintaxis inventada, apuntarla a una fuente que puede divergir de la versión instalada
va en contra de su propio objetivo.

Añadidas además dos trampas a §0.1:

- **`vendor/nativephp/mobile/docs/EDGE-RUNTIME-ARCHITECTURE.md` está obsoleto.** Se
  presenta como propuesta arquitectónica y describe un runtime `mmap` + parches `NPP1`
  que ya no existe; los ficheros que cita no están en el árbol y `NativeUIBridge.kt`
  declara eliminado el watcher. Un agente que lo lea para "documentarse" saldrá con un
  modelo mental equivocado del runtime.
- **`php artisan native:validate` da falsos positivos.** Valida contra una lista fija
  de 30 elementos que no incluye `pressable`, `list`, `lazy_grid`, `bottom_bar` ni los
  `*_text_input`.
