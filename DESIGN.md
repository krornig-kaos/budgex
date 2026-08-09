# DESIGN.md — Sistema de diseño visual de Budgex

**Versión:** 1.0 · **Estado:** propuesta, pendiente de aprobación
**Ámbito:** identidad visual, tokens, tipografía, densidad, vocabulario de
componentes y la especificación visual de P2. No cubre arquitectura de código
(eso es `AGENTS.md`) ni comportamiento (eso es `specs/`).

## 0. Cómo usar este documento

**Jerarquía.** `specs/2026-08-07-finanzas-personales-search-first/spec.md` manda.
Donde este documento y la spec digan cosas distintas, gana la spec y este archivo
se corrige. Aquí solo se decide **cómo se ve** lo que la spec ya decidió que
existe. Este documento no crea pantallas, campos ni interacciones nuevas.

**Vocabulario de IDs.** `DS-n` (regla de sistema de diseño). No usa `D-n`,
`INV-n` ni `CA-n`: esos pertenecen a la spec y confundirlos rompe la regla de
cobertura de `AGENTS.md`. Un `DS-n` es verificable pero no es un criterio de
aceptación de producto.

**Regla de honestidad de plataforma.** Igual que §0.1 de la spec: aquí no se
prescribe ninguna clase, elemento o prop que no esté señalada en el código
instalado. Cada afirmación de la §2 lleva su ruta.

---

## 1. La dirección

### 1.1. El sujeto

Alguien en Caracas que paga en bolívares y piensa en dólares, de pie en una cola,
registrando el octavo gasto del día. No está analizando sus finanzas: está
**anotando**. La app no compite con un dashboard, compite con la libreta y con la
calculadora del teléfono.

### 1.2. La tesis

**Budgex es un aparato, no un tablero.** Un teclado con un display encima. La
pantalla que importa (P2) es el 90 % del uso y no se parece a una app de banco:
se parece a un punto de venta, a una calculadora, a algo con teclas.

De ahí salen tres consecuencias que atraviesan todo el sistema:

1. **La profundidad viene de la hendidura, no de la sombra.** Las superficies se
   separan por surcos de 1 dp y por diferencia de valor, nunca por elevación.
2. **El teclado va a sangre.** Sin margen lateral, sin radio, pegado al borde
   inferior. Es la carcasa del aparato, no un componente flotando en una página.
3. **Las cifras son el contenido.** Todo dígito de la app se compone en la misma
   monoespaciada, siempre alineado a la derecha.

### 1.3. Las dos firmas

**El renglón doble (regla de sistema).** Donde aparece un monto, aparece un par:
la cifra en la moneda nativa de la cuenta y, debajo, su equivalente en la moneda
base precedido de `≈`. Misma geometría a tres escalas —captura, fila de feed,
ítem de lista—, siempre cifra arriba y equivalente abajo, nunca al revés, nunca
en línea. Esto no es decoración: es D-2 hecha visible. La app siempre dice a qué
tasa quedó congelado cada movimiento, y la forma lo recuerda incluso cuando el
usuario no lee la tasa.

**La tecla que se enciende (momento de P2).** La tecla de guardar es la única
superficie ámbar del aparato y **solo se enciende cuando el movimiento es
válido**. Con `falta cuenta` o `falta monto` (§7.4 de la spec) es una tecla
apagada, del mismo valor que las demás, con texto atenuado. Cuando `amountMinor`
y `accountId` están presentes, se ilumina y nombra el tipo:
`guardar gasto 2.300,00 Bs`. La condición de guardado deja de ser un mensaje de
error y pasa a ser el estado de una lámpara.

### 1.4. El riesgo que se toma

El teclado **no tiene teclas dibujadas como botones**. Es una placa continua
cortada por surcos de 1 dp: las teclas comparten superficie y se distinguen por
el hueco entre ellas, no por relleno, borde ni radio. Es menos convencional que
16 botones redondeados y se justifica dos veces: estéticamente lee como un
aparato en vez de como una cuadrícula de chips, y técnicamente reduce el árbol y
elimina bordes y sombras por tecla, que es coste que se paga **en cada
pulsación** (§7.6 de la spec).

### 1.5. Lo que este sistema deliberadamente no hace

- **No pinta los gastos de rojo.** El 90 % de los movimientos son gastos; un feed
  rojo entero no comunica nada y agota. El gasto es el color de texto normal.
  El rojo queda reservado para saldos negativos y acciones destructivas.
- **No usa color para distinguir las dos monedas del par.** El color ya está
  comprometido con el eje gasto/ingreso, y §6.9 de la spec dice que confundir
  ingreso con gasto es el error caro y silencioso del producto. Dos ejes
  cromáticos compitiendo destruyen los dos. El par se distingue por **rango
  tipográfico y posición fija**, que es más robusto y sobrevive al daltonismo.
- **No usa cápsulas.** Nada en la app tiene radio 9999. Las *pills* son
  rectángulos de radio 6.
- **No usa sombras.** Ver DS-12.

---

## 2. Restricciones de plataforma (verificadas)

Todo lo de esta sección está comprobado en el código instalado. Ignorarlas
produce markup que **falla en silencio**, no que lanza error.

| Hecho | Consecuencia de diseño | Evidencia |
|---|---|---|
| `bg-theme-X` resuelve **cualquier** clave de `config('native-ui.theme.light.X')` | Los 17 tokens de vendor no son un techo: podemos definir tokens semánticos propios y seguir sin hex en Blade | `mobile-ui/src/NativeUIServiceProvider.php:73-82` → `Theme::get("light.$token")` |
| Un token inexistente devuelve `null` y **la clase se descarta sin aviso** | Un typo (`bg-theme-keyface`) no rompe nada: solo deja el fondo transparente. Hace falta un test que valide los tokens usados en Blade | `TailwindParser.php:1028-1041` |
| `<button>` no admite color, fondo, borde, radio, tamaño de fuente ni peso por instancia | **Ninguna tecla del teclado puede ser un `<button>`.** Todas son `<pressable>` | `mobile-ui/src/Elements/Button.php:29-31` |
| `<chip>` fuerza radio 9999 y toma color del tema (primary activo / outline inactivo) | Las *pills* no son `<chip>`. Se construyen con `<row>` + dos `<pressable>` hermanos, como ya manda §7.3 de la spec | `mobile-ui/src/Elements/Chip.php:42-45` |
| No existen bordes por lado (`border-t-`, `border-b-`…) | Las líneas divisorias se hacen con `gap-px` sobre un fondo, o con `<divider>` | `TailwindParser.php:1112-1132` |
| `border-<width>` solo acepta 0, 2, 4, 8. El grosor 1 solo llega vía `border-theme-*` | Un borde de 1 dp obliga a usar un token de tema | `TailwindParser.php:1115` |
| `shadow-*` mapea a `elevation` entera | Utilizable, pero este sistema no lo usa (DS-12) | `TailwindParser.php:1143-1150` |
| No existen `min-w-`, `max-w-`, `min-h-`, `max-h-`, `truncate`, `line-clamp` | El texto largo se controla con `flex-1` + `w-[N]` fijos, no con recortes | ausencia en `TailwindParser::parseClass()` |
| No existe `tabular-nums` ni variantes numéricas | La única forma de alinear cifras en columna es una monoespaciada real | ídem |
| Sí existen: `font-mono`, `tracking-*`, `leading-*`, `italic`, `uppercase`, `dark:`, `ios:`, `android:`, `glass:`, gradientes, valores arbitrarios `text-[13]` | Vocabulario disponible | `TailwindParser.php:426-660` |
| `safe-area`, `safe-area-top`, `safe-area-bottom` | El teclado a sangre usa `safe-area-bottom` | `TailwindParser.php:488-490` |
| Escala de espaciado Tailwind estándar; `px` = 1 dp | `gap-px` da el surco de 1 dp del teclado | `TailwindParser.php:187-192` |
| `<icon>` acepta `name`, `ios`, `android` como strings crudos | Los iconos se declaran por plataforma cuando el nombre no coincide | `mobile-ui/src/Elements/Icon.php:36-56` |
| Catálogos: 7 836 SF Symbols, 2 122 Material Symbols | Todo icono prescrito abajo está verificado en ambos | `mobile-ui/resources/icons/*.json` |
| `native:font` descarga de Google Fonts como `<FamiliaSinEspacios>-<Estilo>.ttf` | `"IBM Plex Mono"` weight 500 → token `IBMPlexMono-Medium` | `mobile-ui/src/Fonts/GoogleFonts.php:14-18,93-97` |

---

## 3. Tokens de color

### DS-1 — Ningún color literal en Blade

`[DEBE]` Todo color en `resources/views/native/` sale de `bg-theme-*`,
`text-theme-*` o `border-theme-*`. `[NO DEBE]` aparecer un hex ni un nombre de
paleta Tailwind (`bg-slate-800`) en una vista. Regla ya vigente en `AGENTS.md`;
aquí se extiende a los nombres de paleta, que el parser sí acepta y por eso son
la fuga más fácil.

### DS-2 — Un token, un trabajo

Cada token tiene exactamente un papel escrito abajo. Reutilizar `accent` porque
"queda bien" es lo que convierte un sistema en una paleta.

### DS-3 — El presupuesto cromático

Cuatro matices, cada uno con un único significado, y todo lo demás es neutro:

| Matiz | Token | Significa | Aparece en |
|---|---|---|---|
| Ámbar | `primary` | acción disponible | la tecla de guardar encendida, el modo activo de la botonera, el parámetro en edición |
| Menta | `positive` | ingreso | montos de tipo `income` y desviaciones a favor |
| Rojo | `destructive` | pérdida de dinero o de datos | saldos negativos, borrar, archivar |
| Cian | `accent` | lo proyectado, aún no ocurrido | listas de proyección, estimados, ítems `pending` |

`[NO DEBE]` colorearse un gasto. El gasto es `text-theme-on-surface`.
`[NO DEBE]` usarse `destructive` para un gasto: un gasto es normal, un saldo
negativo no.

### DS-4 — La segunda línea del par es pizarra, no gris

`equivalent` es un azul apagado, no el gris de `on-surface-variant`. La
diferencia importa: el equivalente en moneda base no es texto secundario que se
pueda ignorar, es la mitad del dato. Se lee como un dato atenuado, no como un
subtítulo.

### DS-5 — El modo oscuro es la referencia, y está escrito a mano

`[NO DEBE]` dejarse que el bloque `dark` se auto-derive del `light` por inversión
de luminancia. Una paleta de aparato afinada a mano no sobrevive a la inversión.
Los dos bloques se especifican completos.

### DS-6 — La lámpara es el mismo color en ambos temas

`primary` vale `#F0A92B` en claro y en oscuro. Es una luz física; no cambia
porque cambie la hora.

### El bloque completo

Reemplaza `theme` en `config/native-ui.php`:

```php
'theme' => [

    'light' => [
        // Neutros
        'background'          => '#E9ECED',  // raíz de pantalla y surcos del teclado
        'on-background'       => '#14181A',
        'surface'             => '#FFFFFF',  // feed, tarjetas, hojas
        'on-surface'          => '#14181A',
        'surface-variant'     => '#F1F4F5',  // pills inactivas, campos
        'on-surface-variant'  => '#5A6469',  // etiquetas y captions
        'outline'             => '#CBD2D5',

        // Matices con significado (DS-3)
        'primary'             => '#F0A92B',  // acción disponible — la lámpara
        'on-primary'          => '#10130A',
        'positive'            => '#167A52',  // ingreso
        'destructive'         => '#B3251C',  // saldo negativo, borrado
        'on-destructive'      => '#FFFFFF',
        'accent'              => '#1E7E9B',  // proyectado / estimado
        'on-accent'           => '#FFFFFF',

        // El par cambiario (DS-4)
        'equivalent'          => '#5B7386',  // la línea `≈ ...` y la tasa

        // El aparato
        'readout'             => '#FFFFFF',  // fondo de la línea de entrada
        'on-readout'          => '#14181A',
        'key-panel'           => '#CBD2D5',  // color visible en los surcos
        'key-face'            => '#FFFFFF',  // cara de tecla de dígito
        'on-key-face'         => '#14181A',
        'key-face-field'      => '#E9ECED',  // cara de tecla de campo (# ⌂ $ ⌘)

        // Vendor (componentes del plugin que los leen solos)
        'secondary'           => '#4A6376',
        'on-secondary'        => '#FFFFFF',
    ],

    'dark' => [
        'background'          => '#0A0D0E',
        'on-background'       => '#E6EAEB',
        'surface'             => '#14181A',
        'on-surface'          => '#E6EAEB',
        'surface-variant'     => '#1B2124',
        'on-surface-variant'  => '#8B979B',
        'outline'             => '#262E31',

        'primary'             => '#F0A92B',  // idéntico a claro (DS-6)
        'on-primary'          => '#0A0D0E',
        'positive'            => '#4CC38A',
        'destructive'         => '#E5544B',
        'on-destructive'      => '#0A0D0E',
        'accent'              => '#45B8D6',
        'on-accent'           => '#0A0D0E',

        'equivalent'          => '#6E8798',

        'readout'             => '#101415',
        'on-readout'          => '#F2F6F7',
        'key-panel'           => '#0A0D0E',
        'key-face'            => '#1B2124',
        'on-key-face'         => '#E6EAEB',
        'key-face-field'      => '#262E31',

        'secondary'           => '#7C93A8',
        'on-secondary'        => '#0A0D0E',
    ],

    'radius-sm'  => 0,
    'radius-md'  => 6,
    'radius-lg'  => 8,
    'radius-full' => 9999,  // presente para vendor; este sistema no lo usa

    'font-sm' => 14,
    'font-md' => 16,
    'font-lg' => 20,
    'font-xl' => 24,
],
```

### DS-7 — Contraste 4,5:1, verificado por test

`[DEBE]` Todo par `X` / `on-X` cumplir WCAG AA (4,5:1) en ambos bloques, y
`positive`, `destructive`, `accent` y `equivalent` cumplirlo contra `surface` y
contra `background` de su propio bloque. Hay un test que lo calcula; no se
comprueba a ojo.

---

## 4. Tipografía

### DS-8 — Dos familias, tres papeles

| Papel | Familia | Alias | Uso |
|---|---|---|---|
| Cifra | IBM Plex Mono | `figure` | **todo dígito**: montos, tasas, saldos, cantidades, fechas numéricas, teclas del teclado numérico |
| Interfaz | Archivo | `default` | todo lo demás: etiquetas, nombres, botones, texto corrido |
| Display | Archivo Black | `accent` | los tres momentos grandes: título de onboarding (P1), patrimonio consolidado (P5), estados vacíos |

**Por qué esta pareja.** La monoespaciada no es estética, es funcional: no existe
`tabular-nums` en la plataforma (§2), y sin ancho fijo de dígito las columnas de
montos del feed bailan fila a fila. IBM Plex Mono se eligió sobre las otras monos
libres por tener el `0` con barra y el `1` con base, que a 12 dp en una lista de
cifras de Bs de siete dígitos es la diferencia entre leer y adivinar.

Archivo es una grotesca ligeramente estrecha, y eso también es funcional: el
español corre entre un 20 y un 25 % más largo que el inglés y esta app tiene
`Reconciliación`, `guardar ingreso 2.300,00 Bs` y `Sin categoría` en botones. Una
grotesca ancha obliga a bajar tamaños o a recortar, y no hay `truncate`.
Archivo Black ya viene en `resources/fonts/`, así que la familia display sale
gratis y pertenece a la misma superfamilia que la de interfaz.

### Instalación

Ejecuta tú (descarga de red):

```bash
php artisan native:font Archivo --weights=400,500,600,700 --default
php artisan native:font "IBM Plex Mono" --weights=400,500,600
```

Y en `config/native-ui.php`:

```php
'fonts' => [
    'default' => 'Archivo-Regular',
    'medium'  => 'Archivo-Medium',
    'semibold'=> 'Archivo-SemiBold',
    'accent'  => 'Archivo+Black-Regular',   // ya presente en resources/fonts/
    'figure'  => 'IBMPlexMono-Medium',
    'figure-regular' => 'IBMPlexMono-Regular',
],
```

`[DEBE]` Referenciarse siempre por alias (`font="figure"`), nunca por nombre de
fichero. `[DEBE]` Cada peso que se use tener su propio alias y su propio `.ttf`
descargado: `font-bold` sobre una familia empaquetada depende de la síntesis del
sistema y no está verificado en esta plataforma. `[NO DEBE]` conservarse el alias
`lobster` del starter.

### DS-9 — Escala tipográfica

| Papel | Clase | dp | Familia |
|---|---|---|---|
| Cifra de captura | `text-4xl` | 36 | `figure` |
| Display | `text-3xl` | 30 | `accent` |
| Cifra destacada (saldo de cuenta, total de lista) | `text-2xl` | 24 | `figure` |
| Tecla de dígito | `text-2xl` | 24 | `figure` |
| Cifra de fila de feed | `text-lg` | 18 | `figure` |
| Tecla de letra (QWERTY) | `text-lg` | 18 | `default` |
| Cuerpo, etiqueta de tecla de acción | `text-base` | 16 | `default` |
| Etiqueta de *pill*, nombre en fila de feed | `text-sm` | 14 | `default` |
| Equivalente `≈`, caption, tasa | `text-xs` | 12 | `figure` |
| Micro-rótulo de panel | `text-xs` `uppercase` `tracking-wide` | 12 | `default` |

`[NO DEBE]` usarse ningún otro tamaño. Nada por debajo de 12 dp.

### DS-10 — La cifra de captura se encoge con la hiperinflación

`[DEBE]` La cifra de la línea de entrada bajar de escala según su longitud ya
formateada (con separadores de miles y decimales):

| Caracteres | Clase |
|---|---|
| ≤ 11 | `text-4xl` (36) |
| 12–14 | `text-3xl` (30) |
| ≥ 15 | `text-2xl` (24) |

A 36 dp en mono, doce caracteres ya rebasan el ancho útil de un teléfono de
360 dp. Un monto de siete cifras en bolívares no es un caso extremo en el mercado
que la spec declara de referencia (§4.6): es el caso normal. La cifra `[NO DEBE]`
recortarse ni envolverse; se encoge.

### DS-11 — Micro-rótulos en versalitas, y solo ahí

`uppercase` + `tracking-wide` está reservado a los rótulos de panel: la palabra
bajo el signo (`GASTO` / `INGRESO`) y el caption de cada *pill*. Es el
vernáculo del aparato rotulado. `[NO DEBE]` aparecer en títulos, botones,
nombres de cuenta ni categorías.

---

## 5. Espacio, forma y profundidad

### DS-12 — Sin sombras

`[NO DEBE]` usarse ninguna clase `shadow-*` en `resources/views/native/`. La
profundidad de este sistema es el surco de 1 dp y la diferencia de valor entre
`key-panel`, `key-face` y `surface`. Una sombra sobre una placa continua la
convierte en una tarjeta y rompe la metáfora completa.

### DS-13 — Cinco pasos de espaciado

`gap-1` (4) · `gap-2` (8) · `gap-3` (12) · `gap-4` (16) · `gap-6` (24), más
`gap-px` (1) exclusivamente para los surcos del teclado. Mismo conjunto para
`p-*` y `m-*`. `[NO DEBE]` usarse `gap-5`, `p-7` ni valores arbitrarios de
espaciado.

### DS-14 — El radio es semántico

| Radio | Clase | Qué lo lleva |
|---|---|---|
| 0 | *(sin clase)* | placa del teclado, caras de tecla, línea de entrada, barras a sangre |
| 6 | `rounded-md` | *pills*, chips de sugerencia, cualquier token tocable |
| 8 | `rounded-lg` | tarjetas, hojas, modales, filas agrupadas |
| 9999 | — | **nada** |

Que el radio 0 signifique "esto es parte del aparato" y el 6 "esto es un token
que puedes tocar" convierte la forma en información.

`radius-sm` se fija en `0` a propósito: los componentes del plugin que lo leen
—badges, entradas pequeñas— quedan escuadrados y en la misma lengua que el resto.
`radius-full` se conserva en la config solo porque `<chip>` lo impone por su
cuenta (§2); ninguna vista de esta app lo escribe.

### DS-15 — Márgenes laterales

`px-4` (16 dp) para todo contenido de pantalla. **Excepto** los bloques a sangre:
teclado y línea de entrada, que van de borde a borde con `px-0`. El contraste
entre contenido con margen y aparato sin margen es intencional.

---

## 6. Reglas transversales de composición

### DS-16 — El renglón doble

`[DEBE]` Donde se muestre un monto perteneciente a una transacción o a una
cuenta cuya moneda no es la moneda base, mostrarse el par en dos líneas:

```
  2.300,00 Bs      ← cifra, font="figure", alineada a la derecha
  ≈ 57,50 $        ← equivalente, text-xs, text-theme-equivalent
```

`[DEBE]` La cifra ir siempre arriba y el equivalente siempre debajo, con el
prefijo `≈`. `[NO DEBE]` invertirse el orden ni ponerse en la misma línea, en
ninguna pantalla. Cuando la moneda de la cuenta **es** la moneda base, la segunda
línea no se dibuja y la primera no cambia de tamaño ni de posición: el bloque
reserva su alto, para que una lista mixta no tenga filas de dos alturas.

Durante la captura, mientras `inputCurrencyCode` difiera de la moneda de la
cuenta (§6.1 de la spec), el par muestra lo tecleado arriba y la conversión
abajo — misma geometría, distinto contenido.

### DS-17 — Toda cifra a la derecha

`[DEBE]` Todo número —montos, saldos, cantidades, tasas— se alinea a la derecha
con `text-right`, en `font="figure"`. Las etiquetas van a la izquierda. Una
columna de montos alineada por la coma decimal es el único motivo por el que un
feed largo se puede escanear.

### DS-18 — El signo no es parte de la cifra

`[DEBE]` El signo `−` / `+` vivir en su propio nodo, separado de la cifra, con su
propio `ref`. Es un control tocable en P2 (§6.9 de la spec) y una marca de tipo en
el feed; en ninguno de los dos casos es un carácter del número.

### DS-19 — Marcas de tipo

| Tipo | Marca | Color de la cifra |
|---|---|---|
| `expense` | `−` | `text-theme-on-surface` |
| `income` | `+` | `text-theme-positive` |
| `transfer` | `<icon>` flecha doble en lugar de signo | `text-theme-on-surface-variant` |
| `adjustment` | `<icon>` de ajuste | `text-theme-on-surface-variant` |

La transferencia `[NO DEBE]` leerse como ingreso ni como gasto en ningún lado:
no es dinero que entra o sale del patrimonio, y colorearla lo insinuaría.

### DS-20 — Los saldos negativos avisan, no bloquean

`[DEBE]` Un saldo calculado negativo mostrarse en `text-theme-destructive` con un
`<icon>` de advertencia delante. `[NO DEBE]` mostrarse ningún diálogo ni
deshabilitarse nada (§6.5 de la spec).

### DS-21 — La tasa siempre visible donde se consolida

`[DEBE]` Toda cifra consolidada en moneda base (patrimonio de P5, totales de
reporte) llevar debajo, en `text-xs text-theme-equivalent`, la tasa aplicada y su
fecha: `a 40,00 Bs/$ · 7 ago`. No es una nota al pie opcional: es §6.2 de la spec.

### DS-22 — Estados vacíos: una frase y una acción

`[DEBE]` Todo estado vacío componerse de un `<icon>` a 32 dp en
`text-theme-on-surface-variant`, una frase en `font="accent"` `text-3xl` que
diga qué falta, y un único botón con la acción que lo resuelve. `[NO DEBE]`
haber ilustraciones, ni frases de ánimo, ni dos acciones compitiendo. Ejemplo:
"Todavía no hay movimientos" + `Registrar el primero`.

### DS-23 — Accesibilidad

`[DEBE]` Todo nodo con `@press` llevar `a11y-label` y `a11y-hint`; los tests
asertan `accessibilityViolations()` vacío. `[DEBE]` Toda tecla del teclado tener
al menos 44 dp de alto. `[DEBE]` El estado no comunicarse solo por color: el
signo `−`/`+` acompaña al color en cada monto, y la tecla de guardar apagada
cambia además su texto.

### DS-24 — Convención de `ref`

`<pantalla>-<bloque>-<elemento>`, todo en minúsculas y con guiones:
`p2-key-7`, `p2-key-field-category`, `p2-pill-account`,
`p2-pill-category-clear`, `p2-readout-sign`, `p2-save`, `p3-row-{id}`.
`[DEBE]` Llevar `ref` todo nodo que un test vaya a localizar, y las filas de
lista llevar además `->key()` derivada del `id` (§7.6 de la spec).

---

## 7. Vocabulario de componentes

Solo se listan los que este sistema define. Los demás salen del plugin con su
apariencia de tema.

### 7.1. Tecla (`key`)

`<pressable>` sin borde, sin radio, con `flex-1` y alto fijo. Nunca `<button>`
(§2). Tres variantes:

| Variante | Fondo | Contenido |
|---|---|---|
| dígito | `bg-theme-key-face` | `text-2xl font="figure"` |
| campo (`#` `⌂` `$` `⌘`) | `bg-theme-key-face-field` | `<icon>` a 20 dp, o glifo `#` / `$` |
| acción (guardar, confirmar) | `bg-theme-primary` encendida, `bg-theme-key-face` apagada | `text-base font="semibold"` |

### 7.2. Placa (`keypad`)

`<column class="bg-theme-key-panel gap-px safe-area-bottom">` con filas
`<row class="gap-px">`. El `gap-px` deja ver la placa entre teclas: ese es el
surco. Sin padding, sin radio, sin sombra.

### 7.3. *Pill*

Según §7.3 de la spec: `<row>` con dos `<pressable>` **hermanos** (cuerpo y `×`),
nunca anidados, nunca `<chip>`.

```
┌──────────────────────┬────┐
│ CUENTA               │    │   caption: text-xs uppercase tracking-wide
│ Banesco              │  × │   valor:   text-sm
└──────────────────────┴────┘
```

- Contenedor: `rounded-md bg-theme-surface-variant px-3 py-1`
- Caption: `text-xs uppercase tracking-wide text-theme-on-surface-variant`
- Valor: `text-sm text-theme-on-surface`
- En edición (su modo está activo): `bg-theme-primary text-theme-on-primary`
- Zona `×`: `<pressable>` de 32 dp de ancho con `<icon>` a 14 dp. Solo en
  categoría, comercio y moneda.

### 7.4. Línea de entrada (`readout`)

`<row class="bg-theme-readout">` a sangre, alto fijo 88 dp:

```
┌────────┬───────────────────────────────────────┐
│   −    │                        2.300,00 Bs    │
│ GASTO  │                          ≈ 57,50 $    │
└────────┴───────────────────────────────────────┘
   56dp                            text-right
```

El bloque izquierdo es un `<pressable>` de 56 dp que alterna el tipo. El derecho
es el renglón doble (DS-16), de solo lectura, con el cursor dibujado por la app
como un `<rect>` de 2 dp (§7.2 de la spec: no hay campo de texto en P2).

### 7.5. Fila de feed

```
┌──┬──────────────────────────┬──────────────────┐
│ −│ Farmatodo                │      2.300,00 Bs │
│  │ Salud · Banesco · 14:02  │        ≈ 57,50 $ │
└──┴──────────────────────────┴──────────────────┘
```

`<row class="px-4 py-3 gap-3">` con `->key()` obligatoria. Separación entre filas
por `<divider class="border-theme-outline">`, no por sombra ni tarjeta.

### 7.6. Iconos

`[DEBE]` Declararse por plataforma cuando el nombre no coincide en los dos
catálogos. Los del MVP, verificados en `sf-symbols.json` y
`material-icons.json`:

| Uso | iOS | Android |
|---|---|---|
| Comercio (tecla `⌂`) | `storefront` | `storefront` |
| Paleta (tecla `⌘`) | `command` | `keyboard_command_key` |
| Retroceso | `delete.left` | `backspace` |
| Transferencia | `arrow.left.arrow.right` | `swap_horiz` |
| Fecha | `calendar` | `calendar_month` |
| Cuenta | `building.columns` | `account_balance` |

`#` y `$` se dibujan como glifo de texto, no como icono: son convenciones
reconocibles (§7.4 de la spec). `⌂` y `⌘` **no** lo son y por eso llevan icono.

---

## 8. P2 — Pantalla de captura

Es la única pantalla especificada al detalle, porque es el 90 % del uso y la
única con geometría fija. Las demás se resuelven aplicando las reglas §3–§7.

### 8.1. Geometría vertical

```
┌─────────────────────────────────────────┐
│  ⇄                          <top-bar>   │  colapsable al desplazar
├─────────────────────────────────────────┤
│                                         │
│  feed reciente                          │  flex-1, se comprime
│  (filas con ->key(), acotadas)          │
│                                         │
├─────────────────────────────────────────┤
│  [Farmatodo·Salud] [Mercado] [Uber]     │  56 dp, solo si hay sugerencias
├─────────────────────────────────────────┤
│  −  │                    2.300,00 Bs    │  88 dp, a sangre, bg-theme-readout
│ GASTO│                     ≈ 57,50 $    │
├─────────────────────────────────────────┤
│ [CUENTA Banesco] [FECHA hoy] [# Salud×] │  44 dp, altura fija, siempre visible
├─────────────────────────────────────────┤
│  1  │  2  │  3  │  #                    │
│  4  │  5  │  6  │  ⌂                    │  5 filas × 56 dp = 280 dp
│  7  │  8  │  9  │  $                    │  surcos de 1 dp
│  ,  │  0  │  ⌫  │  ⌘                    │
│  [   guardar gasto 2.300,00 Bs      ]   │  ← encendida
└─────────────────────────────────────────┘
```

Alto fijo inferior: 88 + 44 + 284 = **416 dp**. En un teléfono de 780 dp
lógicos quedan ~300 dp para el feed. Es justo, y es lo que §7.3 de la spec
anticipa.

### DS-25 — Las dos botoneras miden lo mismo por construcción

`[DEBE]` Ambos modos ser **cinco filas de 56 dp**, y la quinta ser siempre la
tecla de acción a ancho completo (`guardar` en numérico, `confirmar` en
búsqueda). La igualdad de altura que exige §7.3 de la spec deja así de ser algo
que recordar y pasa a ser algo que la estructura garantiza.

Reparto del modo búsqueda: `q…p` (10) · `a…l` (9) · `z…m` + `⌫` (8) ·
espacio a ancho completo · confirmar a ancho completo.

### 8.2. La cuadrícula

`[DEBE]` Cuatro columnas de igual ancho (`flex-1`). En 360 dp cada tecla mide
≈ 89 × 56 dp. Los doce dígitos y controles numéricos conservan su posición
exacta de §7.4 de la spec y `[NO DEBE]` moverse nunca: es el único activo de
memoria muscular de la app.

La columna derecha —`#`, `⌂`, `$`, `⌘`— se distingue por valor
(`key-face-field`, un paso más claro en oscuro y un paso más oscuro en claro),
no por color. Son teclas, no acciones destacadas.

### 8.3. Estados de la tecla de guardar

| Condición | Fondo | Texto |
|---|---|---|
| sin `accountId` | `bg-theme-key-face` | `falta cuenta` en `text-theme-on-surface-variant` |
| sin `amountMinor` | `bg-theme-key-face` | `falta monto` en `text-theme-on-surface-variant` |
| válido, `expense` | `bg-theme-primary` | `guardar gasto 2.300,00 Bs` en `text-theme-on-primary` |
| válido, `income` | `bg-theme-primary` | `guardar ingreso 2.300,00 Bs` en `text-theme-on-primary` |

`[NO DEBE]` deshabilitarse la tecla ni ocultarse. Apagada sigue siendo tocable y
al pulsarla enfoca visualmente lo que falta. Una tecla que desaparece deja al
usuario sin saber a dónde iba.

### 8.4. Modo activo

`[DEBE]` Al entrar en un modo de búsqueda, la *pill* del parámetro que se está
editando pasar a `bg-theme-primary` / `text-theme-on-primary`, y ser esa la única
señal de estado además del cambio completo de rejilla. `[NO DEBE]` añadirse
banda de título, texto de "buscando categoría…" ni cambio de color de fondo de
pantalla: §7.5 de la spec ya establece que el cambio de rejilla es la señal más
fuerte disponible, y duplicarla resta espacio a un layout que va justo.

### 8.5. Sugerencias

Fila horizontal de hasta cuatro `<pressable>` con `rounded-md
bg-theme-surface-variant px-3 py-2`, texto `text-sm`, con el comercio en
`text-theme-on-surface` y la categoría y la cuenta en
`text-theme-on-surface-variant` separadas por `·`. Aparecen y desaparecen sin
animación: cualquier transición aquí se paga en el presupuesto de latencia.

### DS-26 — Cero animación en P2

`[NO DEBE]` haber ninguna transición, animación ni cambio progresivo en la
pantalla de captura. Cada pulsación reconstruye el árbol entero (§7.6 de la
spec); una animación es coste puro por tecla en la única pantalla donde 50 ms es
un presupuesto duro. En el resto de la app la animación se evalúa caso por caso,
y por defecto no está.

---

## 9. Reglas para las pantallas no especificadas

P1 y P3–P13 se resuelven con lo anterior más estas cuatro:

1. **Listas largas** (P3, P6, P9) usan `<list>` o `<virtual-list>` con la fila de
   §7.5, agrupadas con `<list-section>` por día. Nunca `<column>` con `@foreach`
   (§9 de la spec).
2. **Formularios** (P1, P7, P8, P13) usan `<outlined-text-input>` — la prohibición
   de campos de texto es exclusiva de P2 (§6.8 de la spec). Un campo por fila,
   `gap-4` entre campos, acción primaria al pie con `<button variant="primary">`.
3. **Pantallas de dinero** (P5, P6, P10) aplican DS-16, DS-17 y DS-21 sin
   excepción: cada saldo es un renglón doble y cada consolidado lleva su tasa.
4. **P12 (diagnóstico)** es deliberadamente fea: lista monoespaciada de las nueve
   invariantes con `OK` / número de filas en falta. Sin iconos, sin color más allá
   de `positive` / `destructive`. Es una pantalla de servicio, no de producto.

---

## 10. Cómo se verifica

Este documento no se cumple por buena voluntad. Lo que sigue es implementable
como tests de Pest en `tests/Feature/` y `tests/Unit/`:

| Regla | Test |
|---|---|
| DS-7 | Recorre `config('native-ui.theme.light|dark')` y calcula el ratio de contraste de cada par definido; falla bajo 4,5:1 |
| DS-1 | Regex sobre `resources/views/native/**/*.blade.php`: sin `#[0-9a-fA-F]{3,8}` y sin `(bg\|text\|border)-(slate\|gray\|red\|…)-\d00` |
| DS-12 | Regex: sin `shadow-` en vistas nativas |
| DS-13, DS-14 | Regex: espaciados y radios fuera del conjunto permitido |
| §2 (fallo silencioso) | Extrae todo `(bg\|text\|border)-theme-([a-z-]+)` de las vistas y asegura que la clave existe en `config('native-ui.theme.light')`. **Este es el test más valioso del conjunto**: sin él, un token mal escrito no produce ningún síntoma |
| DS-23 | `assertAccessible()` y `accessibilityViolations()` vacío en cada test de pantalla |
| DS-25 | El árbol de P2 tiene el mismo número de filas de tecla y el mismo alto declarado en ambos modos |
| DS-8 | Ningún `font="…"` en las vistas apunta a un alias ausente de `config('native-ui.fonts')` |

---

## 11. Decisiones abiertas

| # | Pregunta | Cuándo |
|---|---|---|
| DD-1 | ¿El ámbar `#F0A92B` se sostiene en el panel LCD del dispositivo de gama baja de referencia, o se lava? Solo se sabe mirándolo | Fase -1, junto con la medición de latencia |
| DD-2 | Los 56 dp de alto de tecla son un cálculo, no una medida. Ajustar tras probar la escritura sostenida real | Fase -1 |
| DD-3 | Descargar las fuentes requiere red. ¿Se versionan los `.ttf` en el repositorio o se documenta el comando? Cuatro pesos de Archivo + tres de Plex Mono ≈ 1,5 MB | Fase 0 |
| DD-4 | DS-10 supone un ancho de 360 dp. Si el dispositivo de referencia es más estrecho, los umbrales de caracteres bajan | Fase 1 |
| DD-5 | Este documento asume que el cursor dibujado (§7.4) se resuelve con `<rect>`. No está verificado en dispositivo | Fase -1 |
