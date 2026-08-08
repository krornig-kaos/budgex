# Especificación Técnica — App de Finanzas Personales Search-First

**Versión:** 1.7 — Especificación de MVP
**Stack:** Laravel + NativePHP for Mobile v4 (SuperNative) + SQLite
**Destino:** desarrollo guiado por especificación (spec-driven development) asistido por IA
**Estado:** lista para implementación, con decisiones pendientes marcadas explícitamente

**Historial:**

- **1.0** — versión original.
- **1.1** — resolución de DP-4 (NativePHP), corrección de la dirección de `rate_micro`, teclado propio sin campo de texto.
- **1.2** — incorpora §0.1 (riesgo de alucinación), D-8 (servicios), §7.2/§7.5 (botoneras propias, sin teclado de sistema), §7.6 (presupuesto de latencia), Fase -1 y CA-2.5 (respaldo). Además:
  - **Restaura la corrección de `rate_micro` de la 1.1**, que se había perdido al editar sobre la 1.0. Ver §4.6. `bcmath` resuelve el desbordamiento, no la pérdida de precisión al almacenar: son dos fallos distintos.
  - Corrige §7.6 y Fase -1 contra el runtime real: el feed **no puede** dejar de recalcularse, solo de redibujarse.
  - Retira de §7.5 la háptica diferenciada: no existe en la plataforma.
  - Redirige §0.1 al catálogo local y versionado en vez de a un repositorio externo.
- **1.3** — introduce **cuenta principal** (`accounts.is_primary`, §4.4, §6.7, INV-9): la cuenta por defecto de captura, deliberadamente independiente de `base_currency`. Ambos ejes pueden diferir — cuenta principal en VES y moneda base en USD es el caso de uso que motivó esta versión, y ya era representable sin cambios en el modelo de datos; lo que faltaba era el concepto de cuenta por defecto. Se resuelve con el mismo patrón de índice único parcial que ya usa `idx_tx_date` (§4.11), sin tocar la aritmética ni la conversión.
- **1.4** — cierra un hueco: hasta la 1.3, `payee` y `note` existían como columnas (§4.6) y como campos de `EstadoCaptura` (§7.1) **sin ninguna ruta de entrada** en todo el documento. `payee` gana tecla propia y modo de botonera (§7.4, §7.5, §7.7); `note` se captura solo al editar, desde P4 (§6.8). Se añade la regla de normalización de `payee` (§6.6) sin la cual el `GROUP BY` de las sugerencias se fragmenta por diferencias de mayúsculas.
- **1.5** — corrige un error de la 1.4: al sacar `⇄` de la rejilla se le mandó a "la barra superior", que el documento nombraba pero **nunca definía** — P2 no tenía ninguna. Se define la barra superior de P2 (§7.3) y se fijan los puntos de entrada de la transferencia (§6.3). Al resolverlo aparece un segundo hueco preexistente: §9 no tenía pantalla para el formulario de transferencia pese a que §6.3 especifica sus reglas desde la 1.0. Se añade **P13**.
- **1.6** — cierra el hueco más grave encontrado hasta ahora: `type` **no existía en `EstadoCaptura`**, así que la captura solo podía producir gastos pese a que §3.1 y la Fase 1 declaran "gastos e ingresos" en alcance desde la 1.0. Se añade `type` al estado y el signo tocable de la línea de entrada como su control (§6.9, §7.1, §7.3). De paso se corrigen dos daños colaterales: el `kind` "correspondiente" de §7.5 —introducido en la 1.4— apuntaba a un campo inexistente, y el `type = 'expense'` fijo de §6.6 impedía que las sugerencias aprendieran de los ingresos.
- **1.7** — ataca la causa estructural de los tres choques anteriores: la rejilla tiene 16 posiciones fijas y el número de campos crece. Se introduce la **paleta de parámetros** (§7.5), un cuarto modo de la botonera existente que hace que un campo nuevo ya no cueste una ranura. Las *pills* pasan a ser **editables** (§7.3) y se fija el criterio que reparte campos entre pill y tecla: pill si siempre tiene valor, tecla si suele estar vacío. `@` sale de la rejilla; **DP-2 queda resuelta como consecuencia del criterio**, no como elección aparte.

Toda afirmación sobre la plataforma en este documento fue verificada contra el código de `vendor/nativephp/` y `nativephp/android/`. La evidencia, con ruta y línea, está en `reconciliacion-plataforma.md`.

---

## 0. Cómo usar este documento

Este documento es la fuente de verdad del proyecto. Está escrito para que un agente de IA pueda implementar la aplicación sin necesitar contexto adicional, y para que cualquier ambigüedad se resuelva aquí y no en el código.

**Convenciones:**

- `[DEBE]` — requisito obligatorio. Su incumplimiento es un bug.
- `[NO DEBE]` — prohibición explícita. Suele estar ahí porque la alternativa obvia es incorrecta.
- `[DECIDIR]` — decisión abierta que el autor del proyecto debe tomar antes de implementar esa parte.
- `INV-n` — invariante del sistema. Debe poder verificarse con una consulta SQL en cualquier momento.
- `CA-n` — criterio de aceptación de una fase.

**Reglas de trabajo para el agente implementador:**

1. Si una instrucción de este documento contradice una convención habitual del framework, gana este documento. Las decisiones raras están justificadas en la sección 2.
2. Si algo no está especificado, no lo inventes: pregunta. Especialmente en el modelo de datos.
3. Implementa las fases en orden (sección 11). No adelantes pantallas de fases posteriores.
4. Cada fase termina con sus invariantes verificadas y sus criterios de aceptación cumplidos.

### 0.1. Advertencia crítica sobre SuperNative

`[DEBE]` leerse antes de escribir cualquier componente de interfaz.

SuperNative es la arquitectura de UI nativa de NativePHP for Mobile v4. Es **muy reciente y está en beta**. Ningún modelo de lenguaje tiene conocimiento fiable de ella en sus datos de entrenamiento.

**Consecuencia práctica:** el agente implementador va a inventar componentes EDGE, propiedades y sintaxis con total aparente seguridad. Esa alucinación es el riesgo número uno de este proyecto, por encima de cualquier problema de arquitectura.

Reglas obligatorias:

- `[NO DEBE]` usarse ningún componente o propiedad de SuperNative que no pueda señalarse en el código instalado.
- `[DEBE]` verificarse contra **el catálogo local**, que está en el repositorio y **coincide con la versión instalada**:

  | Qué | Dónde |
  |---|---|
  | 26 elementos núcleo | `vendor/nativephp/mobile/src/NativeServiceProvider.php`, `registerCoreElements()` |
  | 54 elementos del plugin UI, con su renderer por plataforma | `vendor/nativephp/mobile-ui/nativephp.json`, clave `components` |
  | `bottom_bar` (caso aparte) | `vendor/nativephp/mobile/src/Edge/NativeElementCollector.php` |
  | Props reales de cada elemento | `vendor/nativephp/mobile-ui/src/Elements/*.php` |
  | Renderers, para saber qué hace de verdad una prop | `vendor/nativephp/mobile-ui/resources/{android,ios}/` |

  Son **57 tags autorables**. Un repositorio externo de ejemplos puede ir por delante o por detrás de la versión fijada en `composer.lock`; el código instalado no.

- `[NO DEBE]` usarse `vendor/nativephp/mobile/docs/EDGE-RUNTIME-ARCHITECTURE.md` como referencia. Está marcado como *propuesta arquitectónica* y describe un runtime de memoria compartida `mmap` con parches `NPP1` que **ya no existe**: los ficheros que cita (`NativeUITreeReader.kt`, `NativeUIPatchReader.kt`) no están en el árbol, y `NativeUIBridge.kt` declara que el watcher fue eliminado. El runtime real es el de `NativeElementBridge.kt` + `bridge_jni.cpp`.
- `[NO DEBE]` tratarse la salida de `php artisan native:validate` como autoridad. Valida contra una lista fija de 30 elementos que no incluye `pressable`, `list`, `lazy_grid`, `bottom_bar` ni los `*_text_input`. Da falsos positivos sobre markup correcto.
- `[DEBE]` el agente declarar explícitamente cuándo está infiriendo sintaxis en lugar de citarla. Ante la duda, pregunta al autor en vez de proponer código.
- Toda la lógica de negocio es PHP plano y verificable con tests (D-8). Solo la capa de presentación depende de conocimiento que el agente no tiene.

---

## 1. Producto en una frase

Una aplicación de finanzas personales **local-first** para economías con **múltiples monedas en circulación y tasa de cambio volátil**, donde el registro de gastos ocurre mediante una **omnibarra con botoneras propias** en dos toques, y donde las compras planificadas se **ejecutan** desde listas previas en lugar de re-teclearse.

**Mercado objetivo explícito:** países sin agregación bancaria automática (no existe Plaid/Belvo/open banking usable), con dolarización de facto y pagos fragmentados entre banca local, efectivo en divisa y billeteras digitales. Venezuela es el caso de diseño de referencia; Argentina, Cuba y Líbano son mercados adyacentes.

**Por qué esto importa para el diseño:** en estos mercados la captura manual no es una limitación a superar, es la única vía posible. Eso invierte las prioridades respecto a una app estadounidense o europea: la velocidad de captura y la corrección multimoneda son el producto, no accesorios.

---

## 2. Decisiones arquitectónicas fundacionales

Estas ocho decisiones son costosas o imposibles de revertir después. Están tomadas.

### D-1. Los montos son enteros en unidades mínimas

`[DEBE]` Todo monto se almacena y se opera como `INTEGER` en la unidad mínima de su moneda (céntimos). Nunca `FLOAT`, `REAL` ni `DOUBLE`.

`[NO DEBE]` usarse aritmética de punto flotante en ninguna operación que produzca un monto persistido o mostrado.

La conversión a texto para presentación ocurre solo en la capa de UI, dividiendo por `10^decimals` de la moneda.

### D-2. La tasa de cambio se congela dentro de la transacción

`[DEBE]` Cada transacción guarda cuatro datos de conversión en el momento de su creación: monto en moneda nativa de la cuenta, código de moneda, tasa aplicada, y monto equivalente en moneda base.

`[NO DEBE]` calcularse el equivalente en moneda base al momento de leer o reportar.

**Justificación:** si el reporte de marzo consulta la tasa de hoy, los informes históricos cambian solos cada mañana. Un usuario que ve cambiar el pasado deja de confiar en la app permanentemente. Esta es la causa de muerte más común de las apps multimoneda hechas por terceros.

La única forma de que cambie la tasa de una transacción existente es una acción explícita del usuario sobre esa transacción.

### D-3. El saldo es derivado, no almacenado

`[DEBE]` El saldo de una cuenta se calcula como `saldo_inicial + SUM(movimientos no borrados)`.

`[NO DEBE]` existir una columna `balance` en `accounts` que se actualice por escritura.

**Justificación:** el saldo mantenido por escritura funciona hasta que el usuario edita o borra un movimiento antiguo. A partir de ahí deriva, y no hay forma de detectar cuándo empezó a estar mal.

Para rendimiento se usan instantáneas (`account_snapshots`, sección 4.9), que son un caché reconstruible y nunca una fuente de verdad.

### D-4. Las transferencias son dos filas atómicas

`[DEBE]` Una transferencia se materializa como dos filas en `transactions` que comparten `transfer_group_id`, se crean, editan y borran en la misma transacción de base de datos, y nunca existen por separado.

`[NO DEBE]` modelarse una transferencia como una fila con dos referencias de cuenta.

**Justificación:** cuando la transferencia cruza monedas (Zelle USD → Banesco VES) los dos montos son numéricamente distintos, cada lado tiene su propia moneda y su propia conversión a base. Una sola fila no puede representar eso sin campos duplicados que luego se desincronizan.

### D-5. Una transacción puede tener líneas de detalle

`[DEBE]` Existe la tabla `transaction_lines`. Una transacción con líneas representa **un solo movimiento contable** desglosado en ítems.

**Justificación:** el usuario ejecuta una lista de mercado de doce ítems, pero paga una sola vez en caja. Doce transacciones ensucian el feed hasta hacerlo ilegible; una sola transacción sin detalle destruye la desviación estimado-vs-real, que es la razón de ser del módulo de proyecciones. La tercera opción es la correcta.

### D-6. Nada se borra físicamente

`[DEBE]` Las transacciones usan borrado lógico (`deleted_at`). Las cuentas y categorías usan archivado (`is_archived`) y nunca se eliminan si tienen referencias.

### D-7. Cero dependencias de red en el MVP

`[DEBE]` La aplicación completa funciona sin conexión. No hay autenticación, no hay servidor, no hay llamadas a API.

`[NO DEBE]` incluirse ninguna librería de red, telemetría o analítica en el MVP.

### D-8. La lógica de negocio vive en servicios PHP planos

`[DEBE]` Toda regla de negocio —conversión de moneda, creación y edición de transferencias, reconciliación, ejecución de proyecciones, cálculo de saldos, sugerencias por frecuencia— reside en clases de servicio de PHP puro bajo `app/Services/`, invocables desde un test sin renderizar nada.

`[NO DEBE]` existir lógica contable dentro de componentes Blade, componentes EDGE ni controladores.

**Justificación doble.** Primero: SuperNative está en beta y puede cambiar bajo tus pies; si la aplicación real vive en servicios, migrar la interfaz —a otra versión de SuperNative, o de vuelta al web view— es reescribir pantallas, no reescribir la app. Segundo: el agente implementador tiene conocimiento sólido de PHP y Laravel, y prácticamente ninguno de SuperNative. Concentrar el valor en la capa que el agente domina reduce el riesgo del proyecto entero.

**Refuerzo desde el runtime:** §7.6 documenta que cada pulsación re-ejecuta `render()` completo. Eso convierte a D-8 en algo más que higiene: cualquier consulta o cálculo que se cuele en la capa de presentación se paga **en cada tecla**. Los servicios son también la frontera de rendimiento.

---

## 3. Alcance del MVP

### 3.1. Dentro de alcance

| Área | Contenido |
|---|---|
| Configuración | Moneda base, monedas activas, formato numérico local |
| Cuentas | Crear, editar, archivar, saldo inicial, moneda nativa |
| Categorías | Crear, editar, archivar, jerarquía de un nivel |
| Tasas | Registro manual de tasas con fecha y etiqueta |
| Captura | Omnibarra + botoneras nativas, gastos e ingresos |
| Movimientos | Transferencias, ajustes de reconciliación |
| Feed | Historial cronológico, edición y borrado |
| Proyecciones | Listas de cotejo y proyecciones puntuales |
| Ejecución | Sesión de ejecución → transacción con líneas + desviación |
| Sugerencias | Predicción local por frecuencia |
| Respaldo | Exportar e importar el archivo SQLite (ver CA-2.5) |

### 3.2. Fuera de alcance del MVP `[NO DEBE]` implementarse

Sincronización en la nube · autenticación de usuario · cuentas compartidas · OCR de recibos · lenguaje natural o voz · asistente IA · tasas automáticas vía API · exportación PDF/Excel · presupuestos por categoría con límites · transacciones recurrentes · adjuntar imágenes · importación de extractos bancarios · widgets de sistema · notificaciones push · etiquetas múltiples por transacción · división de gastos entre personas.

Estas funciones aparecen en el modelo de datos solo cuando su campo es imposible de retrofitear (por ejemplo `source` y `projection_item_id`). El resto no se prepara "por si acaso".

---

## 4. Modelo de datos

SQLite. Todas las marcas de tiempo son texto ISO-8601 en UTC (`YYYY-MM-DDTHH:MM:SSZ`). Todos los montos son enteros con signo en unidad mínima.

### 4.1. `settings`

```sql
CREATE TABLE settings (
  key   TEXT PRIMARY KEY,
  value TEXT NOT NULL
);
```

Claves obligatorias: `schema_version`, `base_currency`, `decimal_separator`, `group_separator`, `locale`, `first_run_completed`.

`[DECIDIR]` `schema_version` duplica la tabla `migrations` que Laravel ya mantiene, y un segundo contador a mano se desincroniza. Recomendación: redefinirlo como *versión del formato de datos del usuario* —que sirve para validar un respaldo importado (CA-2.5)— y no como espejo de la versión del esquema.

`[DEBE]` No confundirse `base_currency` con la cuenta principal (`accounts.is_primary`, §4.4, §6.7): son ejes independientes. `base_currency` es la unidad de reporte del patrimonio consolidado (§6.2) y **no** exige tener una cuenta en esa moneda. `is_primary` es la cuenta por defecto de captura. Un usuario puede tener su cuenta principal en VES y su moneda base en USD sin ninguna contradicción — es, de hecho, el caso de uso de referencia de este documento (§1).

### 4.2. `currencies`

```sql
CREATE TABLE currencies (
  code      TEXT PRIMARY KEY,           -- 'USD', 'VES', 'EUR'
  name      TEXT NOT NULL,
  symbol    TEXT NOT NULL,
  decimals  INTEGER NOT NULL DEFAULT 2,
  is_active INTEGER NOT NULL DEFAULT 1
);
```

### 4.3. `exchange_rates`

```sql
CREATE TABLE exchange_rates (
  id            INTEGER PRIMARY KEY,
  base_code     TEXT NOT NULL REFERENCES currencies(code),
  quote_code    TEXT NOT NULL REFERENCES currencies(code),
  rate_micro    INTEGER NOT NULL,       -- unidades de quote por 1 unidad de base, x1e6
  effective_at  TEXT NOT NULL,
  source        TEXT NOT NULL,          -- 'manual' (única en MVP)
  label         TEXT,                   -- 'BCV', 'paralelo', 'binance'
  created_at    TEXT NOT NULL
);
CREATE INDEX idx_rates_lookup
  ON exchange_rates(base_code, quote_code, effective_at DESC);
```

`[DEBE]` La dirección es inequívoca: `rate_micro` expresa cuántas unidades de `quote_code` equivalen a **una** unidad de `base_code`. Con base USD y quote VES a 40 Bs/USD: `rate_micro = 40000000`.

`[DEBE]` La resolución de una tasa para una fecha dada toma el registro con `effective_at` **más reciente que no supere** esa fecha. Nunca interpola ni extrapola hacia el futuro.

`[DECIDIR]` Si conviven varias etiquetas de tasa (BCV vs paralelo), hay que definir cuál es la predeterminada del sistema. Recomendación: un ajuste global `default_rate_label`, con posibilidad de sobrescribir por transacción. Implementarlo así salvo indicación contraria.

### 4.4. `accounts`

```sql
CREATE TABLE accounts (
  id                    INTEGER PRIMARY KEY,
  name                  TEXT NOT NULL,
  currency_code         TEXT NOT NULL REFERENCES currencies(code),
  type                  TEXT NOT NULL,     -- 'bank'|'cash'|'digital'|'card'
  initial_balance_minor INTEGER NOT NULL DEFAULT 0,
  is_primary            INTEGER NOT NULL DEFAULT 0,
  opened_at             TEXT NOT NULL,
  icon                  TEXT,
  color                 TEXT,
  sort_order            INTEGER NOT NULL DEFAULT 0,
  is_archived           INTEGER NOT NULL DEFAULT 0,
  created_at            TEXT NOT NULL,
  updated_at            TEXT NOT NULL
);
CREATE UNIQUE INDEX idx_accounts_single_primary
  ON accounts(is_primary) WHERE is_primary = 1;
```

`[DEBE]` `currency_code` es inmutable una vez la cuenta tiene movimientos.

`[DEBE]` A lo sumo una cuenta tiene `is_primary = 1`, forzado por el índice único parcial — mismo patrón que `idx_tx_date` (§4.11). Ver §6.7 para las reglas de asignación y reasignación.

### 4.5. `categories`

```sql
CREATE TABLE categories (
  id          INTEGER PRIMARY KEY,
  name        TEXT NOT NULL,
  kind        TEXT NOT NULL,             -- 'expense'|'income'
  parent_id   INTEGER REFERENCES categories(id),
  icon        TEXT,
  color       TEXT,
  is_archived INTEGER NOT NULL DEFAULT 0,
  created_at  TEXT NOT NULL
);
```

`[DEBE]` Jerarquía de un solo nivel: una categoría con `parent_id` no puede tener hijas.

`[DEBE]` Existe una categoría de sistema `Sin categoría` por cada `kind`, no archivable, no eliminable.

### 4.6. `transactions`

```sql
CREATE TABLE transactions (
  id                  INTEGER PRIMARY KEY,
  type                TEXT NOT NULL,      -- 'expense'|'income'|'transfer'|'adjustment'
  account_id          INTEGER NOT NULL REFERENCES accounts(id),
  category_id         INTEGER REFERENCES categories(id),

  amount_minor        INTEGER NOT NULL,   -- CON SIGNO, moneda nativa de la cuenta
  currency_code       TEXT NOT NULL,      -- denormalizado desde la cuenta
  base_amount_minor   INTEGER NOT NULL,   -- CON SIGNO, moneda base, CONGELADO
  rate_micro          INTEGER NOT NULL,   -- CONGELADO. rate_base -> rate_quote, x1e6
  rate_base_code      TEXT NOT NULL,      -- moneda de la que parte la tasa
  rate_quote_code     TEXT NOT NULL,      -- moneda a la que llega la tasa
  rate_id             INTEGER REFERENCES exchange_rates(id),

  input_amount_minor  INTEGER,            -- lo que el usuario tecleó
  input_currency_code TEXT,               -- la moneda en que lo tecleó

  payee               TEXT,
  note                TEXT,
  occurred_at         TEXT NOT NULL,
  transfer_group_id   TEXT,
  source              TEXT NOT NULL DEFAULT 'manual',  -- 'manual'|'projection'|'ocr'|'import'

  created_at          TEXT NOT NULL,
  updated_at          TEXT NOT NULL,
  deleted_at          TEXT
);
CREATE INDEX idx_tx_account_date ON transactions(account_id, occurred_at DESC);
CREATE INDEX idx_tx_date         ON transactions(occurred_at DESC) WHERE deleted_at IS NULL;
CREATE INDEX idx_tx_transfer     ON transactions(transfer_group_id);
```

**Sobre `input_amount_minor` / `input_currency_code`:** cuando el usuario teclea `20 $` y elige una cuenta en bolívares, `amount_minor` guarda el equivalente en Bs (que afecta el saldo) e `input_*` preserva los 20 USD que la persona realmente pensó y tecleó. Sin estos campos, al editar la transacción el usuario ve una cifra en Bs que nunca escribió y no reconoce.

**Sobre la dirección de la tasa — `[DEBE]` leerse antes de implementar la conversión:**

`rate_micro` se almacena **siempre en la dirección de magnitud grande**, la misma de §4.3: unidades de `rate_quote_code` por **una** unidad de `rate_base_code`, ×1e6. Los dos códigos se persisten explícitamente; la dirección `[NO DEBE]` deducirse de una convención implícita ni del par de monedas.

`[NO DEBE]` almacenarse la tasa en dirección nativa→base. Con base USD y cuenta en VES, esa dirección da `1/40 = 0,025 → 25000`, y la magnitud se degrada hasta destruir la conversión conforme sube la inflación:

| Tasa (Bs/USD) | Invertida (`1/R`, ×1e6) | Error de redondeo |
|---|---|---|
| 40 | 25 000 | ~0,004 % |
| 1 000 | 1 000 | 0,1 % |
| 100 000 | 10 | **10 %** |
| 1 000 000 | 1 | **100 %** |
| > 1 000 000 | **0** | conversión destruida |

El bolívar lleva tres redenominaciones; tasas de seis y siete cifras son históricamente reales en el mercado que §1 declara como caso de diseño de referencia. Con `rate_micro = 10` la tolerancia de una unidad mínima de INV-4 es inalcanzable por varios órdenes de magnitud.

**Este fallo es independiente del desbordamiento de §6.1 y `bcmath` no lo arregla.** El desbordamiento ocurre al *operar*; esto ocurre al *almacenar*: cuando `1e6/R` se redondea a un entero pequeño, la información ya se perdió y ninguna aritmética posterior la recupera. Hacen falta las dos correcciones.

`[DEBE]` La conversión se calcula **dividiendo**, con `bcmath` (§6.1):

```
-- cuando la moneda de la cuenta es la quote (caso VES con base USD)
base_amount_minor = round(amount_minor * 1e6 / rate_micro)

-- cuando la moneda de la cuenta es la base
base_amount_minor = round(amount_minor * rate_micro / 1e6)
```

`[DEBE]` La rama se elige comparando `currency_code` con `rate_base_code` / `rate_quote_code`, nunca por heurística.

`[DEBE]` Si `currency_code` es igual a la moneda base, `rate_micro = 1000000`, ambos códigos iguales a la moneda base, y `base_amount_minor = amount_minor`.

**Sobre los signos:**

| `type` | Signo de `amount_minor` |
|---|---|
| `expense` | negativo |
| `income` | positivo |
| `transfer` | negativo en el lado origen, positivo en el destino |
| `adjustment` | cualquiera |

### 4.7. `transaction_lines`

```sql
CREATE TABLE transaction_lines (
  id                 INTEGER PRIMARY KEY,
  transaction_id     INTEGER NOT NULL REFERENCES transactions(id) ON DELETE CASCADE,
  description        TEXT NOT NULL,
  quantity_milli     INTEGER NOT NULL DEFAULT 1000,   -- 1.000 = 1 unidad; permite 0,5 kg
  amount_minor       INTEGER NOT NULL,                -- mismo signo que la transacción
  category_id        INTEGER REFERENCES categories(id),
  projection_item_id INTEGER REFERENCES projection_items(id),
  sort_order         INTEGER NOT NULL DEFAULT 0
);
```

### 4.8. Proyecciones

```sql
CREATE TABLE projection_lists (
  id                  INTEGER PRIMARY KEY,
  name                TEXT NOT NULL,
  kind                TEXT NOT NULL,     -- 'checklist'|'punctual'
  status              TEXT NOT NULL,     -- 'active'|'closed'|'archived'
  currency_code       TEXT NOT NULL,
  target_date         TEXT,
  default_category_id INTEGER REFERENCES categories(id),
  created_at          TEXT NOT NULL,
  closed_at           TEXT
);

CREATE TABLE projection_items (
  id                     INTEGER PRIMARY KEY,
  list_id                INTEGER NOT NULL REFERENCES projection_lists(id) ON DELETE CASCADE,
  name                   TEXT NOT NULL,
  quantity_milli         INTEGER NOT NULL DEFAULT 1000,
  estimated_unit_minor   INTEGER NOT NULL,
  estimated_amount_minor INTEGER NOT NULL,
  currency_code          TEXT NOT NULL,
  category_id            INTEGER REFERENCES categories(id),
  status                 TEXT NOT NULL DEFAULT 'pending',  -- 'pending'|'executed'|'skipped'
  executed_line_id       INTEGER REFERENCES transaction_lines(id),
  executed_amount_minor  INTEGER,
  sort_order             INTEGER NOT NULL DEFAULT 0,
  created_at             TEXT NOT NULL
);
```

`[DEBE]` `estimated_amount_minor = round(quantity_milli * estimated_unit_minor / 1000)`. Se almacena calculado para evitar recomputarlo en cada lectura.

`[DEBE]` La desviación de un ítem ejecutado es `executed_amount_minor - estimated_amount_minor`. No se almacena; se calcula al leer, porque ambos operandos ya están congelados.

### 4.9. `account_snapshots` (caché de saldos)

```sql
CREATE TABLE account_snapshots (
  account_id    INTEGER NOT NULL REFERENCES accounts(id),
  as_of_date    TEXT NOT NULL,          -- 'YYYY-MM-DD', corte al final del día
  balance_minor INTEGER NOT NULL,
  computed_at   TEXT NOT NULL,
  PRIMARY KEY (account_id, as_of_date)
);
```

`[DEBE]` Al insertar, editar o borrar una transacción con fecha `F`, se invalidan todas las instantáneas de esa cuenta con `as_of_date >= F`.

`[NO DEBE]` leerse una instantánea como fuente de verdad. Es siempre reconstruible desde `transactions`.

### 4.10. Vista de saldos

```sql
CREATE VIEW v_account_balances AS
SELECT
  a.id                AS account_id,
  a.currency_code,
  a.initial_balance_minor + COALESCE(SUM(t.amount_minor), 0) AS balance_minor
FROM accounts a
LEFT JOIN transactions t
  ON t.account_id = a.id AND t.deleted_at IS NULL
GROUP BY a.id;
```

### 4.11. Notas de implementación del esquema

Son consecuencias de construir sobre Laravel; no cambian el diseño.

`[DEBE]` El índice parcial `idx_tx_date` y la vista `v_account_balances` se crean con `DB::statement()`. El Schema Builder no expresa índices parciales ni vistas.

`[DEBE]` La FK circular entre `transaction_lines.projection_item_id` (§4.7) y `projection_items.executed_line_id` (§4.8) se resuelve en tres migraciones: crear `transaction_lines` sin esa FK, crear `projection_items`, y añadir la FK restante en una tercera.

`[DEBE]` Todo dato semilla —monedas de §4.2, categorías `Sin categoría` de §4.5, claves de §4.1— va dentro del `up()` de una migración, e idempotente tanto en instalación limpia como en actualización sobre la base existente del usuario. En dispositivo corre `migrate --force` al arrancar y **nunca** `db:seed`.

---

## 5. Invariantes del sistema

Cada una `[DEBE]` implementarse como **un test de Pest** en `tests/Feature/Invariants/`, ejecutable con `php artisan test`, además de estar disponible en la pantalla oculta de diagnóstico (P12).

**Por qué los tests importan más aquí que en otros proyectos:** el agente implementador trabaja sobre una arquitectura de UI que no conoce (sección 0.1). Estos nueve tests son la señal automática de si el modelo contable sigue intacto después de cada cambio. `[DEBE]` correrlos al cierre de cada fase y ante cualquier modificación de un servicio de `app/Services/`.

`[DEBE]` La descripción de cada test cita su identificador, por ejemplo
`it('INV-2: transferencias pareadas comparten transfer_group_id', ...)`.

- **INV-1 — Signo por tipo.** `expense` siempre negativo, `income` siempre positivo. Ninguna fila viola la tabla de signos de 4.6.
- **INV-2 — Transferencias pareadas.** Todo `transfer_group_id` no nulo agrupa exactamente dos filas vivas, de tipo `transfer`, con signos opuestos y `account_id` distintos.
- **INV-3 — Líneas cuadradas.** Para toda transacción con líneas: `SUM(lines.amount_minor) = transactions.amount_minor`.
- **INV-4 — Conversión coherente.** `base_amount_minor` corresponde a aplicar `rate_micro` sobre `amount_minor` en la dirección declarada por `rate_base_code` / `rate_quote_code` (§4.6), dentro de la tolerancia de redondeo de una unidad mínima. Además: `rate_micro > 0`, y `{rate_base_code, rate_quote_code}` contiene a `currency_code` y a la moneda base.
- **INV-5 — Moneda consistente.** `transactions.currency_code` es igual a `accounts.currency_code` de su cuenta.
- **INV-6 — Sin huérfanos.** Ninguna cuenta o categoría con transacciones vivas está eliminada físicamente.
- **INV-7 — Ejecución trazable.** Todo `projection_item` con `status = 'executed'` tiene `executed_line_id` apuntando a una línea existente, y esa línea pertenece a una transacción no borrada.
- **INV-8 — Categoría por tipo.** Una transacción `expense` solo referencia categorías con `kind = 'expense'`; ídem para `income`. Las de tipo `transfer` y `adjustment` tienen `category_id` nulo.
- **INV-9 — Cuenta principal única.** A lo sumo una cuenta tiene `is_primary = 1` en todo momento — ya forzado por el índice único parcial de §4.4, pero verificable también por consulta. Desde que `settings.first_run_completed = '1'`, exactamente una cuenta **no archivada** lo tiene.

---

## 6. Reglas de negocio

### 6.1. Conversión de moneda al capturar

Escenario central del producto: el usuario piensa en dólares y paga en bolívares.

Flujo `[DEBE]`:

1. El usuario teclea un número.
2. Por defecto ese número está en la moneda de la cuenta seleccionada. Si aún no hay cuenta, está en la moneda base.
3. Si el usuario pulsa la tecla de moneda, el número pasa a interpretarse en la otra moneda relevante (base ↔ moneda de la cuenta). Un segundo toque abre el selector completo de monedas activas.
4. Al guardar: si `input_currency_code ≠ currency_code` de la cuenta, se resuelve la tasa vigente para `occurred_at`, se convierte, y se persisten los cuatro campos de D-2 más los dos de `input_*`.
5. El lienzo de feedback muestra **ambas cifras** mientras la moneda de entrada difiera de la de la cuenta: `20,00 $ ≈ 800,00 Bs`.

`[DEBE]` `accountId` no empieza vacío al abrir P2: se precarga con la cuenta principal. Ver §6.7 para las reglas de esa precarga y §7.1 para dónde vive en el estado.

`[DEBE]` Si no existe tasa aplicable para la fecha, el guardado se bloquea y se ofrece capturar la tasa en línea, sin perder el estado de la omnibarra.

`[DEBE]` Toda la cadena de conversión se realiza con **bcmath** (`bcmul`, `bcdiv`), no con aritmética entera nativa de PHP.

**Justificación:** los enteros de PHP son de 64 bits (máximo ≈ 9,2 × 10^18). Un monto grande en una moneda hiperinflacionada multiplicado por una tasa escalada a 10^6 puede desbordar silenciosamente y producir cifras absurdas sin lanzar error. `[DEBE]` existir un test que verifique la conversión con un monto de mil millones en la moneda local.

**Disponibilidad verificada:** `bcmath` está compilado en el runtime embebido (`HAVE_BCMATH 1`; símbolos `zif_bcmul`, `zif_bcdiv`, `zif_bcadd` presentes en la librería estática de PHP). `[NO DEBE]` usarse **GMP**: no está compilado (`#undef HAVE_GMP`), y el código que dependa de él fallará en dispositivo aunque funcione en escritorio.

`[NO DEBE]` usarse `float` en ningún punto de la cadena de conversión, ni siquiera como paso intermedio.

`[DEBE]` Recordar que `bcmath` resuelve el **desbordamiento al operar**, no la **pérdida de precisión al almacenar**. Esa segunda la resuelve la dirección de `rate_micro` fijada en §4.6, y las dos son necesarias.

### 6.2. Patrimonio consolidado

`[DEBE]` El saldo de cada cuenta se muestra **siempre en su moneda nativa**.

`[DEBE]` El total consolidado es una vista separada que muestra de forma visible la tasa usada y su fecha.

`[NO DEBE]` reconvertirse el histórico a la tasa de hoy en ningún reporte. Los reportes históricos usan las tasas congeladas por transacción.

### 6.3. Transferencias

`[DEBE]` Crear, editar y borrar afecta a las dos filas dentro de una misma transacción de base de datos.

`[DEBE]` En transferencia entre monedas distintas, el usuario introduce ambos montos (lo que salió y lo que entró); la app propone el segundo usando la tasa vigente, y el usuario puede sobrescribirlo. La tasa implícita real se deriva de los dos montos y se guarda en cada lado.

**Justificación:** la tasa efectiva de una operación real casi nunca coincide con la tasa de referencia. Forzar la tasa teórica produce descuadres que el usuario no puede corregir.

`[NO DEBE]` una transferencia tener categoría ni afectar reportes de gasto o ingreso.

**Puntos de entrada y por qué no está en la botonera.**

Una transferencia necesita cuatro datos —cuenta origen, cuenta destino, monto que sale, monto que entra— y `EstadoCaptura` (§7.1) solo tiene un `accountId`. Nunca fue un token de la omnibarra: en la tabla de §7.7 era la única fila que no fijaba un campo. Por eso vive en su propia pantalla (P13) y no en la rejilla.

`[DEBE]` P13 ser alcanzable desde tres sitios:

| Origen | Precarga |
|---|---|
| P5 (cuentas) | nada |
| P6 (detalle de cuenta) | esa cuenta como origen |
| Barra superior de P2 (§7.3) | la cuenta principal como origen (§6.7) |

`[DEBE]` La entrada desde P2 descartar el `EstadoCaptura` en curso solo tras confirmarlo con el usuario si había monto tecleado. `[NO DEBE]` perderse una captura a medias por tocar la acción de transferencia sin querer.

**Por qué P6 es el hogar natural:** una transferencia es una operación entre cuentas, igual que la reconciliación de §6.4, que ya se inicia desde ahí. Las dos son operaciones de cuenta, no de captura, y conviene que vivan en el mismo sitio.

### 6.4. Ajuste de reconciliación

`[DEBE]` El usuario introduce el saldo real observado; la app crea una transacción `adjustment` por la diferencia exacta contra el saldo calculado, con `category_id` nulo.

`[NO DEBE]` un ajuste aparecer en reportes de gasto por categoría. Aparece en una línea propia de "ajustes".

### 6.5. Edición y borrado

`[DEBE]` Al editar el monto o la fecha de una transacción existente, la tasa congelada **se mantiene** salvo que el usuario la modifique explícitamente. Un aviso discreto indica la tasa vigente.

`[DEBE]` Borrar una transacción originada en una proyección devuelve sus `projection_items` a `status = 'pending'` y limpia `executed_line_id` y `executed_amount_minor`.

`[DEBE]` Saldos negativos se permiten. Se muestran con advertencia visual, nunca se bloquean.

### 6.6. Sugerencias por frecuencia (motor de predicción)

`[DEBE]` Al introducir un monto y antes de elegir cuenta, la app ofrece hasta cuatro combinaciones `(cuenta, categoría, payee)` de un toque, ordenadas por frecuencia reciente.

Consulta de referencia:

```sql
SELECT account_id, category_id, payee, COUNT(*) AS freq, MAX(occurred_at) AS last_seen
FROM transactions
WHERE deleted_at IS NULL
  AND type = :type          -- el `type` vigente en EstadoCaptura, no 'expense' fijo
  AND occurred_at >= date('now', '-90 days')
GROUP BY account_id, category_id, payee
ORDER BY freq DESC, last_seen DESC
LIMIT 4;
```

`[DEBE]` El filtro de tipo seguir al `type` vigente (§6.9), no estar fijado a `'expense'`. Un usuario en modo ingreso necesita que le sugieran sus fuentes de ingreso, no sus gastos; ofrecerle "Farmatodo · Alimentación" al registrar su sueldo es ruido, y además propondría una categoría de `kind` incorrecto que INV-8 rechazaría.

`[DEBE]` Recalcularse las sugerencias al alternar el tipo, porque el conjunto candidato cambia por completo. Es el único caso donde tocar el signo dispara una consulta; por eso es una acción deliberada del usuario y no algo que ocurra por tecla (§7.6).

**Prioridad de producto:** esta función importa más que la botonera modal. Convierte el caso frecuente en dos toques sin escribir nada. La botonera es el camino para lo nuevo; la predicción es el camino para lo habitual, que es la mayoría.

**Normalización de `payee` — `[DEBE]`, y su ausencia degrada esta función en silencio.**

La consulta agrupa por `payee`, que es texto libre. `Farmatodo`, `farmatodo` y `FARMATODO` son tres grupos distintos para SQL, así que doce visitas al mismo comercio pueden fragmentarse en tres sugerencias de cuatro visitas cada una y quedar por debajo del umbral de las cuatro primeras. El fallo no da error: solo hace que las sugerencias empeoren sin explicación.

`[DEBE]` Al confirmar el modo comercio (§7.5), si el texto tecleado coincide con un `payee` existente ignorando mayúsculas y acentos, se persiste **la grafía ya almacenada**, no la recién tecleada. Solo si no hay coincidencia se guarda el texto tal cual, y esa pasa a ser la grafía canónica de ese comercio.

`[NO DEBE]` normalizarse el valor mostrado al usuario ni añadirse una columna `payee_normalized`. La comparación se hace al confirmar, contra el catálogo que ya está en memoria; el almacenamiento sigue siendo el texto que el usuario eligió la primera vez.

### 6.7. Cuenta principal

`[DEBE]` distinguirse de la moneda base: la cuenta principal es la cuenta **por defecto para capturar**, no la unidad de reporte del patrimonio. Son ejes independientes — ver la nota de §4.1.

`[DEBE]` La primera cuenta creada en el onboarding (P1) se marca `is_primary = 1` automáticamente, en la misma operación que la crea. No hay paso adicional que pedirle al usuario.

`[DEBE]` El usuario puede reasignar la cuenta principal en cualquier momento, con un toque, desde P5 (lista de cuentas) o P6 (detalle de cuenta). La reasignación es inmediata y sin diálogo de confirmación: quitar `is_primary` de la cuenta anterior y ponerlo en la nueva ocurre dentro de la misma transacción de base de datos, para que INV-9 nunca se observe violada entre los dos pasos.

`[DEBE]` Al abrir P2, `EstadoCaptura.accountId` (§7.1) se precarga con la cuenta principal. Una sugerencia de frecuencia (§6.6) o una selección manual con `@` la sobrescriben igual que cualquier otro reemplazo de `accountId` (§7.7) — la precarga es solo el valor inicial, no una restricción.

`[NO DEBE]` archivarse la única cuenta no archivada restante. P1 exige al menos una cuenta antes de permitir capturar (§9); esta regla es la que mantiene esa garantía después del onboarding.

`[DEBE]` Si el usuario archiva la cuenta principal y quedan otras cuentas no archivadas, la app exige elegir la nueva cuenta principal en el mismo flujo de archivado, antes de completarlo. `[NO DEBE]` quedar el sistema sin cuenta principal mientras exista al menos una cuenta no archivada — violaría la mitad "exactamente una" de INV-9.

### 6.8. `note` — solo al editar

`[NO DEBE]` capturarse `note` en P2. Es texto libre, largo y ocasional; meterlo en un flujo diseñado para dos toques penaliza el 95 % de las capturas por el 5 % que lleva nota.

`[DEBE]` `note` se añade y se edita desde P4 (detalle de transacción), y ahí `[DEBE]` usarse un elemento de entrada de texto real —`<outlined-text-input>` o `<filled-text-input>`— con el teclado del sistema, incluido su autocorrector y dictado, que para prosa sí ayudan.

**Esto no contradice §7.2.** La prohibición de campos de texto es específica de P2 y existe porque allí compiten con la botonera propia. P4 no tiene botonera, así que no hay conflicto: el teclado del sistema puede aparecer con normalidad. `[DEBE]` no extenderse esa prohibición a las demás pantallas.

`[DEBE]` `EstadoCaptura.note` (§7.1) se conserva en el modelo de estado aunque P2 no lo escriba: la sesión de ejecución (§8.2) y flujos posteriores pueden fijarlo antes de crear la transacción. En la captura manual queda siempre nulo.

### 6.9. Tipo del movimiento: gasto o ingreso

`[DEBE]` `EstadoCaptura.type` (§7.1) existir y valer siempre `expense` o `income` durante la captura. `[NO DEBE]` valer `transfer` ni `adjustment`: esos dos tipos no se producen desde P2 —la transferencia vive en P13 (§6.3) y el ajuste se genera desde P6 (§6.4)— y admitirlos en el estado de captura solo abre la puerta a estados imposibles.

`[DEBE]` El valor inicial al abrir P2 es `expense`. Los gastos superan a los ingresos por un orden de magnitud; el caso frecuente no debe costar un toque.

**Control: el signo de la línea de entrada.**

`[DEBE]` La línea de entrada (§7.3, bloque 3) mostrar el monto con su signo — `− 2.300,00` o `+ 2.300,00` — y ese signo `[DEBE]` ser tocable: cada toque alterna `expense` ↔ `income`.

`[DEBE]` La tecla de guardar nombrar el tipo: `guardar gasto 2.300,00 Bs` / `guardar ingreso 2.300,00 Bs`. Es la confirmación redundante que evita el error caro — registrar un ingreso como gasto **no rompe ninguna invariante**, así que ningún test lo detecta; solo lo detecta el usuario, semanas después, cuando el saldo no cuadra.

`[NO DEBE]` tratarse el signo como entrada independiente. No existe tecla de `−` ni de `+` en la botonera (§7.4): el signo se **deriva** de `type` según la tabla de §4.6, nunca al revés. Un monto tecleado es siempre un valor absoluto. Esto es lo que hace a INV-1 verdadera por construcción y no por validación.

**Interacción con la categoría — INV-8.**

`[DEBE]` Cambiar el tipo con una categoría ya seleccionada **descartar esa categoría** y volver a `Sin categoría` del nuevo `kind`. La *pill* de categoría desaparece de la franja, que es señal suficiente; no hace falta diálogo.

**Justificación:** INV-8 exige que una `expense` solo referencie categorías `kind='expense'`. Conservar la categoría al cambiar de tipo produciría filas que violan la invariante, y bloquear el cambio obligaría al usuario a deshacer a mano algo que la app puede resolver sola. Descartar es la única de las tres opciones que ni corrompe ni estorba.

`[DEBE]` El modo búsqueda de categorías (`#`, §7.5) filtrar por el `kind` que corresponde al `type` vigente en ese momento. `[NO DEBE]` ofrecerse una categoría de gasto mientras `type = 'income'`.

---

## 7. Omnibarra y botoneras

### 7.1. Modelo de estado

La omnibarra `[NO DEBE]` acumular texto. Mantiene un objeto de estado y un buffer efímero de búsqueda:

```
EstadoCaptura {
  type:               'expense' | 'income'   // por defecto: 'expense'
  amountMinor:        int?                   // SIEMPRE valor absoluto
  inputCurrencyCode:  string?
  accountId:          int?
  categoryId:         int?
  payee:              string?
  occurredAt:         datetime               // por defecto: ahora
  note:               string?
}
```

`[DEBE]` `EstadoCaptura` vive **íntegramente en PHP**, como propiedades públicas del `NativeComponent` de P2. Cada token confirmado sale del buffer y se materializa como *pill* en el lienzo de feedback.

`[DEBE]` `amountMinor` guardarse siempre como **valor absoluto**. El signo lo aporta `type` al persistir, según la tabla de §4.6. `[NO DEBE]` existir un `amountMinor` negativo en el estado de captura: eso permitiría la combinación imposible de un monto negativo con `type = 'income'`, que INV-1 prohíbe.

`[DEBE]` `type` ser el único campo sin valor nulo posible. Todo lo demás empieza vacío o precargado; el tipo siempre vale algo (§6.9).

### 7.2. Principio rector: no existe "el teclado"

`[DEBE]` Bajo SuperNative, ambas botoneras son **rejillas de botones nativos que forman parte de la pantalla de captura**, no teclados del sistema. Se construyen con `<pressable>` o `<button>` dentro de `<column>` / `<row>`.

`[NO DEBE]` enfocarse nunca un campo de texto real en la pantalla de captura. En el momento en que uno recibe el foco, iOS o Android levantan su propio teclado y se pierde el control de la interacción: EDGE no expone `inputView`, `showSoftInputOnFocus`, control de foco ni evento `@focus`, así que **no hay forma de recuperarlo desde PHP**.

Los tres elementos de entrada de texto que sí existen son `<outlined-text-input>`, `<filled-text-input>` y `<bare-text-input>`. `[NO DEBE]` usarse ninguno en P2. `[NO DEBE]` usarse el tag `<text-input>` a secas ni `<text-field>`: **no están registrados** y lanzan `Unknown native element type` en tiempo de render.

**Consecuencia:** el monto y el buffer de búsqueda se muestran en un `<text>` de solo lectura, con un cursor dibujado por la aplicación. Toda la entrada llega exclusivamente desde los botones de 7.4 y 7.5.

**Lo que esto elimina:** no hay altura de teclado del sistema que medir —que además la plataforma no expone a PHP—, no hay salto de layout al cambiar de modo, no hay intercambio de `inputView`. El cambio de modo es un cambio de estado en PHP que re-renderiza una rejilla distinta.

**Lo que esto cuesta:** se pierden autocorrector, dictado y pegado del sistema. Es aceptable y probablemente deseable: el modo búsqueda solo filtra entre decenas de nombres de cuentas y categorías creados por el propio usuario, donde el autocorrector estorba más de lo que ayuda. `[DECIDIR]` si se añade un botón explícito de pegar en la línea de entrada (DP-7).

**Beneficio lateral:** los renderers de lista y scroll cierran el teclado del sistema al arrastrar en vertical, y eso no es desactivable desde PHP. Sin teclado de sistema, esa interferencia desaparece.

### 7.3. Disposición vertical de la pantalla de captura

De arriba abajo `[DEBE]`:

0. **Barra superior** (`<top-bar>`) — acciones que salen del flujo de captura
1. Feed de movimientos recientes (área flexible, se comprime)
2. Lista de sugerencias (visible solo en modo búsqueda o al proponer predicciones)
3. Línea de entrada (monto con signo tocable, o buffer de búsqueda; solo lectura salvo el signo)
4. Franja de *pills* — altura fija, siempre visible
5. Botonera activa

`[DEBE]` La franja de *pills* queda inmediatamente sobre la botonera, al alcance del pulgar.

**Criterio de reparto entre pill y tecla — `[DEBE]` aplicarse a todo campo nuevo.**

> Un campo va en **pill** si siempre tiene valor. Va en **tecla** si suele estar vacío.

La razón es mecánica: una *pill* solo se puede tocar si existe, y solo existe si hay valor. Un campo que a menudo está vacío no tendría nada que tocar la primera vez.

| Campo | ¿Siempre tiene valor? | Control |
|---|---|---|
| `type` | sí (§6.9) | signo de la línea de entrada |
| `accountId` | sí, precargada (§6.7) | *pill* |
| `occurredAt` | sí, "ahora" | *pill* |
| `categoryId` | no | tecla `#` |
| `payee` | no | tecla `⌂` |
| `inputCurrencyCode` | es alternador de dos etapas, no selector (§6.1) | tecla `$` |

`[DEBE]` Todo campo que se añada en el futuro pasar por este criterio antes de reclamar una tecla. La rejilla tiene 16 posiciones y no crece (§7.4); la paleta (§7.5) es la vía por defecto para lo que no cumpla el criterio de tecla.

**Orden y comportamiento de las *pills*.**

`[DEBE]` El orden es **fijo y no se reordena nunca**: cuenta · fecha · categoría · comercio · moneda. Las dos primeras están siempre presentes, así que las posiciones de cabecera son estables y admiten memoria muscular. Las opcionales aparecen y desaparecen, pero jamás cambian de orden relativo entre sí.

`[DEBE]` Tocar el cuerpo de una *pill* **abre el control de ese parámetro** para editarlo: la cuenta abre el modo `@`, la categoría el modo `#`, el comercio el modo `⌂`, la fecha el selector, la moneda el selector completo.

`[DEBE]` Las *pills* de campos borrables —categoría, comercio, moneda— llevan además una zona de descarte propia (`×`) que limpia ese parámetro. `[NO DEBE]` llevarla cuenta ni fecha: siempre tienen valor y no admiten quedar vacías.

**Nota de implementación:** `<chip>` no admite icono final, solo inicial. La *pill* se construye como un `<row>` con dos `<pressable>` **hermanos** —cuerpo y `×`—, no como pressables anidados, cuyo comportamiento no está verificado en esta plataforma (§0.1).

`[DEBE]` Ambas botoneras tienen **la misma altura total**, para que el cambio de modo no desplace nada por encima de ellas.

`[DEBE]` Los bloques 1 a 5 son nodos hermanos del mismo `<column>` raíz.

**Sobre la barra superior (bloque 0).** Existe para alojar lo que §7.4 manda sacar de la botonera: acciones que abandonan el flujo de captura. En el MVP contiene una sola, iniciar transferencia (§6.3); los comandos de navegación de Fase 4 se le añaden después.

`[DEBE]` Contener un `<top-bar-action>` por acción. `[NO DEBE]` alojar tokens de `EstadoCaptura`: lo que fija un campo va en la botonera, lo que cambia de pantalla va aquí. Esa es la línea divisoria y no tiene excepciones.

`[DEBE]` Usarse `scroll-behavior` para que la barra se repliegue al desplazar el feed. P2 va justa de alto y una barra fija le roba espacio permanente al bloque que más lo necesita.

**Consecuencia de tener chrome nativo:** con `<top-bar>` presente, `<bottom-bar>` pasa a ser viable en P2 — `resolveBottomBar()` ya se alcanza. Aun así `[NO DEBE]` usarse para la franja de *pills*: los nodos hermanos del `<column>` raíz son más predecibles y no dependen de que el chrome siga presente si la barra se replegara o se retirara. La regla sigue siendo la de §7.3, no la excepción.

**Nota para Fase 4:** `<top-bar>` acepta `search-placeholder`, `search-on-query` y `search-debounce-ms`. La omnibarra-como-buscador de Fase 4 se apoya en esas props en vez de construir un buscador propio.

### 7.4. Botonera numérica (modo por defecto)

Rejilla de 4 columnas:

```
1  2  3  #
4  5  6  ⌂
7  8  9  $
,  0  ⌫  ⌘
[      guardar      ]
```

- `#` — cambia a modo búsqueda de categorías
- `⌂` — cambia a modo comercio (`payee`), ver §7.5
- `$` — alterna la moneda de entrada (ver 6.1)
- `⌘` — abre la **paleta de parámetros** (§7.5)
- `,` — separador decimal según `settings.decimal_separator`

`[DEBE]` La rejilla es de 16 posiciones y **no crece**: 12 fijas (diez dígitos, separador decimal, retroceso), tres teclas de campo y la paleta. Ese reparto está lleno por construcción.

`[NO DEBE]` añadirse una tecla para un campo nuevo. La rejilla dejó de ser el mecanismo de crecimiento en la 1.7 — un campo nuevo se alcanza por la paleta, o por *pill* si cumple el criterio de §7.3. Tres versiones seguidas (1.4, 1.6 y DP-2) chocaron contra este límite y se resolvieron cada una con una excepción distinta; la paleta existe para que no haya una cuarta.

`[DEBE]` `@` no ocupar tecla. La cuenta siempre tiene valor —viene precargada (§6.7)— así que su *pill* existe siempre y es alcanzable de un toque. Es el caso de manual del criterio de §7.3.

`[DEBE]` Las teclas de campo y la paleta dibujarse con icono, no con glifo de texto, salvo `#` y `$`, que sí son convenciones reconocibles. `⌂` y `⌘` en este documento son notación, no el símbolo a renderizar; el icono real se resuelve contra el catálogo local (§0.1).

`[DEBE]` Los doce dígitos y controles numéricos conservar su posición actual. La memoria muscular de teclear cifras es lo más valioso de esta pantalla y ningún cambio posterior debe moverla.

`[DEBE]` La tecla de comercio se dibuja con un icono (`<icon>`), no con un glifo de texto. `@` y `#` son convenciones reconocibles; para "comercio" no existe ninguna, y un símbolo arbitrario como `&` no comunica nada. Al ser botones nativos dibujados por la app, un icono no cuesta nada. El nombre exacto del icono se resuelve en implementación contra el catálogo local (§0.1); `⌂` en este documento es solo notación.

`[NO DEBE]` incluirse la tecla `/` en esta botonera. Los comandos de navegación sacan al usuario del flujo de captura y no pertenecen a la botonera de guardado; van en la barra superior. (Además, la navegación por comandos es fase 4.)

**Sobre la desaparición de `⇄` de la rejilla.** Hasta la 1.3 la transferencia ocupaba la decimosexta tecla. `[DEBE]` iniciarse desde P5, P6 o la barra superior de P2 (§6.3, §7.3), nunca desde la botonera. Dos razones:

1. **Coherencia con la regla de arriba.** Iniciar una transferencia no fija un token de `EstadoCaptura`: abandona el flujo de gasto y entra en otro que necesita dos cuentas y dos montos (§6.3). Es un cambio de flujo, exactamente lo que esta misma sección manda sacar de la botonera.
2. **Frecuencia.** Se capturan gastos muchas veces al día y se hacen transferencias unas pocas veces al mes, mientras que el comercio acompaña a la mayoría de los gastos. Con dieciséis posiciones y ninguna libre, la posición se la queda la acción frecuente.

`[NO DEBE]` ampliarse la rejilla a cinco filas o cinco columnas para conservar `⇄`. Una quinta columna estrecha las teclas y empeora el alcance del pulgar; una quinta fila rompe la igualdad de altura entre botoneras que exige §7.3.

`[DEBE]` La tecla de guardar comunica su estado con texto, nombrando el tipo (§6.9): `falta cuenta`, `falta monto`, `guardar gasto 2.300,00 Bs` o `guardar ingreso 2.300,00 Bs`.

### 7.5. Botonera de búsqueda y paleta de parámetros

`[DEBE]` Es una segunda rejilla de botones nativos con distribución QWERTY compacta, construida por la aplicación. No es el teclado del sistema.

Contenido mínimo: las 26 letras, espacio, retroceso y confirmar. Sin números, sin símbolos, sin mayúsculas: la búsqueda es difusa e insensible a mayúsculas y acentos.

`[DEBE]` Es **la misma botonera** en todos los modos. Solo cambia a qué apunta y qué catálogo filtra:

| Origen | Campo | Catálogo |
|---|---|---|
| tecla `#`, o *pill* de categoría | `categoryId` | categorías no archivadas cuyo `kind` corresponde al `type` vigente (§6.9) |
| tecla `⌂`, o *pill* de comercio | `payee` | valores distintos de `payee` ya usados (ver abajo) |
| *pill* de cuenta | `accountId` | cuentas no archivadas |
| tecla `⌘` | — | **nombres de parámetro** (paleta, ver abajo) |

**La paleta de parámetros (`⌘`).**

`[DEBE]` Filtrar **nombres de parámetro**, no valores. Al confirmar uno, la botonera pasa al modo de ese parámetro y el usuario fija el valor allí. Es un flujo de dos etapas: elegir *qué* y luego *cuál*.

`[DEBE]` Ofrecer todos los campos de `EstadoCaptura` que el usuario puede fijar, tengan *pill* visible o no: cuenta, categoría, comercio, fecha, moneda, tipo. Ese es su papel — alcanzar lo que no está en la franja sin que la franja tenga que crecer indefinidamente ni la rejilla ganar teclas.

`[NO DEBE]` la paleta ofrecer acciones ni navegación en el MVP —"transferencia", "ir a cuentas", "ver reportes"—, solo parámetros de la captura en curso. Extenderla a comandos es exactamente la omnibarra de Fase 4 (§11), con su alcance y su fase.

`[NO DEBE]` ofrecer `note`: solo se edita desde P4 (§6.8).

**Cancelar con dos niveles de modo.**

`[DEBE]` Retroceso con el buffer vacío devolver **directamente al modo numérico**, desde cualquier nivel. `[NO DEBE]` subirse un nivel cada vez. La pila tiene como mucho dos escalones y recorrerlos de uno en uno solo genera estados intermedios que el usuario no pidió; salir siempre al mismo sitio es predecible sin pensar.

`[DEBE]` Cada pulsación filtra la lista de la sección 2 por *fuzzy search* sobre el catálogo ya cargado en memoria.

`[DEBE]` Al confirmar una opción, la botonera vuelve automáticamente al modo numérico y el token se convierte en *pill*.

`[DEBE]` La última opción de las listas de cuentas y categorías es `+ Crear "<texto tecleado>"`, que crea la entidad sin abandonar la captura.

**El modo comercio se comporta distinto en dos puntos, y `[DEBE]` respetarse:**

`[NO DEBE]` haber paso de creación en el modo comercio. `payee` es texto libre sobre la transacción, no una entidad con tabla propia: cualquier texto tecleado es válido y confirmar lo fija tal cual. La lista que se muestra es de autocompletado, no de selección obligatoria.

`[DEBE]` El catálogo de comercios derivarse de las transacciones existentes, no de una tabla:

```sql
SELECT payee, COUNT(*) AS freq, MAX(occurred_at) AS last_seen
FROM transactions
WHERE deleted_at IS NULL AND payee IS NOT NULL AND payee <> ''
GROUP BY payee
ORDER BY freq DESC, last_seen DESC;
```

`[DEBE]` Cargarse una sola vez al entrar en P2 y mantenerse en el estado del componente, como el resto de catálogos (§7.6). `[NO DEBE]` ejecutarse por pulsación.

`[DEBE]` `payee` es **opcional**. Confirmar con el buffer vacío deja el campo nulo y vuelve al modo numérico, sin bloquear el guardado (§7.7).

`[NO DEBE]` emitirse retroalimentación háptica en las pulsaciones ni en el cambio de modo. La única primitiva disponible es `Device::vibrate()`, sin parámetros: 200 ms de vibración en Android y la vibración completa del sistema en iOS. No existen estilos de impacto ni tick de selección, así que la háptica *diferenciada* es literalmente inexpresable, y un zumbido de 200 ms por tecla es peor que nada. La transición de modo se comunica **visualmente**: la rejilla cambia por completo, que ya es la señal más fuerte disponible. La háptica diferenciada queda **fuera de alcance del MVP** hasta que exista un plugin que exponga estilos de impacto.

### 7.6. Presupuesto de latencia

Bajo SuperNative no existe capa de scripting en el cliente: **cada pulsación viaja a PHP**. El bucle real, verificado en el runtime, es:

toque en Compose → evento binario `NPEV` por JNI → PHP despierta del `wait_event` → **`render()` completo** → **`toArray()` completo** → `publish` a un búfer plano binario en el heap del proceso → *upcall* JNI directa → hilo sombra parsea y difunde → recomposición de Compose.

Es **un solo proceso y un solo espacio de direcciones**: no hay red, no hay IPC y no hay memoria compartida entre procesos. Laravel arranca **una vez**; el bucle de eventos vive dentro de una única ejecución de PHP, así que una pulsación no paga arranque de framework.

`[DEBE]` El retraso entre el toque y la actualización de la cifra en pantalla se mantiene **por debajo de 50 ms** en el dispositivo de gama más baja soportado. Referencia del propio framework: por encima de ~30 ms la escritura *se siente* con retraso.

**Lo que la plataforma NO permite, y hay que asumir:**

`[NO DEBE]` especificarse que el feed "no se recalcula" en cada pulsación. **No es posible.** Cada tecla re-ejecuta `render()` entero y reconstruye el objeto `Element` de cada fila del feed. No existe API para publicar un subárbol, ni atributo de memoización por subárbol, ni `shouldUpdate`. Lo único evitable es el **redibujado** nativo, no el recálculo en PHP.

`[DEBE]` Para que el feed no se redibuje ni se re-serialice:

- **Clave estable por fila.** Cada fila del feed lleva `->key()` con un valor derivado del `id` de la transacción. Sin clave estable los identificadores de nodo se desplazan entre frames, el diff falla y el feed se recompone entero en cada tecla. Este es el requisito más fácil de omitir y el más caro.
- **`#[Computed(persist: true)]`** para la consulta del feed y para los catálogos. Sin `persist`, el caché de `#[Computed]` se vacía en **cada** iteración del bucle, es decir en cada tecla. Es el único mecanismo soportado para que una consulta no se repita por pulsación.

`[DEBE]` Además:

- Los catálogos de cuentas y categorías se cargan una vez al entrar en la pantalla y se mantienen en el estado del componente. `[NO DEBE]` consultarse SQLite en cada pulsación.
- Las sugerencias por frecuencia (6.6) se calculan una vez al fijar el monto, nunca por tecla.
- El feed de P2 se limita a un número acotado de filas. El coste en PHP por pulsación crece con el tamaño del árbol, y el feed es el subárbol grande.

**Riesgo conocido — acumulación de latencia.** Los eventos **no** se fusionan: cada pulsación encola su propio render. Los árboles publicados **sí** se sobrescriben. Escribiendo rápido, PHP se retrasa progresivamente y sus renders intermedios se descartan del lado nativo. El síntoma no es que se pierdan teclas, sino que la cifra llega tarde y a tirones. `[DEBE]` probarse a ritmo de escritura real, no pulsando despacio.

Este presupuesto se valida en la fase -1 antes de construir nada más.

### 7.7. Gramática de tokens

| Entrada | Efecto |
|---|---|
| Dígitos y separador decimal | Fija `amountMinor` |
| `#` + selección | **Reemplaza** `categoryId` |
| `⌂` + confirmación | **Reemplaza** `payee` (texto libre, opcional) |
| `$` | Alterna `inputCurrencyCode` |
| `⌘` + parámetro + valor | **Reemplaza** el parámetro elegido (§7.5) |
| Toque en el signo de la línea de entrada | Alterna `type` gasto ↔ ingreso; descarta `categoryId` (§6.9) |
| Toque en el cuerpo de una *pill* | Abre el control de ese parámetro para editarlo |
| Toque en la `×` de una *pill* | Limpia ese parámetro (solo categoría, comercio y moneda) |
| `⌫` con campo vacío | Elimina la última *pill* borrable |

La transferencia no aparece en esta tabla porque no fija ningún campo de `EstadoCaptura`: se inicia desde P5, P6 o la barra superior de P2 y abre P13 (§6.3).

`[DEBE]` `@` es siempre reemplazo, nunca acumulación. Si dos `@` significaran transferencia, cada corrección de cuenta se convertiría en una transferencia accidental.

`[DEBE]` `Retroceso` hasta vaciar el buffer de búsqueda cancela el token y devuelve la botonera numérica. Sin esta salida el usuario queda atrapado en modo texto.

`[DEBE]` Condición mínima para guardar: `amountMinor` distinto de cero y `accountId` presente. `type` nunca falta porque siempre tiene valor (§6.9). La categoría es opcional y por defecto es `Sin categoría` del `kind` que corresponde al tipo vigente.

**DP-2 resuelta.** La captura de fechas pasadas es una *pill* de fecha siempre visible que abre un selector al tocarla, sin token de botonera. No es una elección aparte: `occurredAt` siempre tiene valor —"ahora" por defecto— luego el criterio de §7.3 la manda a *pill* sin más discusión. También es alcanzable desde la paleta (§7.5).

---

## 8. Módulo de proyecciones y ejecución

### 8.1. Concepto

Dos niveles:

- **Lista de cotejo** (`checklist`) — conjunto de ítems estimados para una compra: mercado, farmacia, ferretería.
- **Proyección puntual** (`punctual`) — un gasto planificado único: un televisor, la matrícula.

### 8.2. Sesión de ejecución

`[DEBE]` La sesión de ejecución es **estado efímero de UI**, no una tabla. Al confirmar produce exactamente una transacción con líneas.

Flujo:

1. El usuario abre una lista activa y entra en modo ejecución.
2. Selecciona la cuenta de pago una sola vez para toda la sesión.
3. Recorre los ítems. Para cada uno teclea el monto real; el ítem pasa a ejecutado en la sesión.
4. Puede añadir ítems no planificados sobre la marcha.
5. Al cerrar la sesión, la app crea **una** transacción cuyo `amount_minor` es la suma de las líneas, con `source = 'projection'`, y una línea por ítem ejecutado.
6. Cada `projection_item` ejecutado pasa a `status = 'executed'`, con su `executed_line_id` y `executed_amount_minor`.

### 8.3. Máquina de estados de un ítem

```
pending ──teclear monto y confirmar──▶ executed
pending ──marcar como no comprado────▶ skipped
executed ─borrar la transacción──────▶ pending
skipped ──reactivar────────────────▶ pending
```

### 8.4. Casos que `[DEBE]` resolver explícitamente

| Caso | Resolución |
|---|---|
| Ítem parcial (2 arroces planificados, 1 comprado) | El usuario ajusta `quantity_milli` de la línea. El ítem queda `executed` con la cantidad real; la desviación refleja la diferencia. |
| Ítems sin ejecutar al cerrar sesión | Permanecen `pending`. La lista sigue activa. |
| Ítem no planificado añadido en caja | Se crea una línea con `projection_item_id` nulo. `[DECIDIR]` si además se crea un `projection_item` retroactivo marcado como no planificado. Recomendación: no crearlo en el MVP. |
| Segunda visita a la misma lista | Nueva sesión, nueva transacción, mismos ítems restantes. Una lista admite N sesiones. |
| Borrado de la transacción de ejecución | Cascada a las líneas; los ítems vuelven a `pending` (INV-7). |
| Ítems en moneda distinta a la cuenta de pago | La conversión se aplica a nivel de transacción, no de línea. Las líneas viven en la moneda de la cuenta. |
| Cierre de la lista con ítems pendientes | Se permite; los pendientes quedan como no ejecutados y se reportan en el resumen de la lista. |

### 8.5. Reporte de desviación

Al cerrar una lista `[DEBE]` mostrarse: total estimado, total ejecutado, desviación absoluta y porcentual, ítems no ejecutados, y los tres ítems con mayor desviación individual.

---

## 9. Pantallas del MVP

| # | Pantalla | Contenido mínimo |
|---|---|---|
| P1 | Configuración inicial | Moneda base, formato numérico, creación de la primera cuenta con saldo inicial (marcada `is_primary` automáticamente, §6.7) |
| P2 | Captura (principal) | Omnibarra, botoneras, *pills*, feed reciente. `accountId` precargado con la cuenta principal |
| P3 | Feed / historial | Agrupado por día, filtro por cuenta y categoría, edición y borrado |
| P4 | Detalle de transacción | Todos los campos, líneas si existen, tasa aplicada, origen. Único punto donde se escribe y edita `note` (§6.8) |
| P5 | Cuentas | Lista con saldos en moneda nativa, cuenta principal fijada primero, total consolidado con tasa visible, acción de nueva transferencia |
| P6 | Detalle de cuenta | Movimientos, saldo, botón de reconciliación, nueva transferencia desde esta cuenta, marcar como cuenta principal |
| P7 | Categorías | CRUD, archivado |
| P8 | Tasas | Historial de tasas, alta manual |
| P9 | Listas de proyección | Listas activas y cerradas |
| P10 | Detalle de lista | Ítems, estimados, estado, botón de ejecutar |
| P11 | Modo ejecución | Recorrido de ítems, captura de monto real, resumen antes de confirmar |
| P12 | Diagnóstico (oculta) | Verificación de las nueve invariantes, versión de esquema, respaldo de base de datos |
| P13 | Nueva transferencia | Cuenta origen y destino, monto que sale y monto que entra, tasa implícita derivada y visible, fecha (§6.3) |

`[DEBE]` P13 ser una pantalla propia, no un `<bottom-sheet>` ni un `<modal>`. Son cuatro campos más una tasa derivada que el usuario puede sobrescribir; una hoja inferior deja poco alto útil y compite con el teclado del sistema en cuanto se enfoca un campo. Aquí sí se usan elementos de entrada reales: P13 no tiene botonera propia, así que no aplica la prohibición de §7.2 (ver §6.8).

`[DEBE]` El onboarding (P1) obliga a crear al menos una cuenta con saldo inicial antes de permitir capturar.

**Justificación:** lo que hace que un usuario confíe en una app de finanzas no es la cantidad de funciones, es que el saldo coincida con lo que dice el banco. Esa fricción inicial es la que compra la confianza.

`[DEBE]` P3 y P6, que muestran historiales potencialmente largos, usan `<list>` o `<virtual-list>`, nunca `<column>` con un `@foreach`. Los primeros virtualizan; `<column>` construye todos los hijos de golpe.

---

## 10. Stack tecnológico

Decidido: **Laravel + NativePHP for Mobile v4 con SuperNative** (DP-4).

| Capa | Elección | Nota |
|---|---|---|
| Runtime | NativePHP for Mobile v4 | PHP precompilado embebido en el proceso de la app; sin servidor, offline por defecto |
| Interfaz | SuperNative (componentes EDGE en Blade) | Compila a SwiftUI en iOS y Jetpack Compose en Android; sin web view, sin DOM, sin JavaScript |
| Persistencia | SQLite vía Eloquent | Migraciones de Laravel versionadas; SQLite es el único driver en dispositivo |
| Lógica | Servicios PHP planos en `app/Services/` | Ver D-8 |
| Aritmética | `bcmath` | Verificado presente. **GMP no está compilado** (§6.1) |
| Tests | Pest | Las ocho invariantes de la sección 5 |
| Búsqueda difusa | PHP puro sobre arreglos en memoria | Los catálogos son de decenas de elementos |

**Consecuencias de esta elección que atraviesan toda la especificación:**

- `[NO DEBE]` usarse Alpine.js, Livewire ni ninguna librería de JavaScript en las pantallas nativas. No existe capa de scripting en el cliente.
- `[NO DEBE]` asumirse comportamiento de CSS, DOM o web view en las pantallas nativas. El layout es Yoga (flexbox) con clases de utilidad tipo Tailwind, que **no** es CSS completo.
- `[DEBE]` respetarse el presupuesto de latencia de 7.6, porque cada interacción cruza a PHP y re-renderiza el árbol completo.
- SuperNative está en beta. `[DEBE]` fijarse la versión exacta de `nativephp/mobile` en `composer.json` y no actualizarla a mitad de una fase (DP-8).

**Ruta de escape:** el web view sigue disponible como componente, y la aplicación real vive en servicios (D-8). Si SuperNative resulta inviable —por latencia medida en la fase -1 o por inestabilidad de la beta— se reconstruye la capa de presentación en Blade sobre web view con Alpine para el estado de captura, sin tocar el modelo de datos ni los servicios.

---

## 11. Fases de implementación

### Fase -1 — Validación de viabilidad (desechable)

Antes de escribir una sola migración. Una pantalla única para responder la única pregunta que puede invalidar todo el producto: **¿aguanta SuperNative el ritmo de un teclado?**

`[DEBE]` El prototipo incluir **un feed simulado del tamaño real esperado** (por ejemplo 50 filas), aunque sus datos sean estáticos y en memoria.

**Por qué esto importa más que el resto del prototipo:** el coste en PHP por pulsación es proporcional al tamaño del árbol que `render()` reconstruye, y el feed es el subárbol grande. Un prototipo con la rejilla y tres *pills* estáticas mide un árbol diminuto, pasará con holgura y dará una respuesta que **no se parece a la pantalla real**. Ese falso verde es peor que no medir.

Contenido: la rejilla numérica de 7.4 como botones nativos, la QWERTY de 7.5, una línea de entrada de solo lectura que acumula dígitos, una franja de *pills* **editables** (§7.3), y el feed simulado con `->key()` por fila. Sin base de datos, sin modelos, sin servicios.

`[DEBE]` Incluirse al menos un recorrido por la paleta (§7.5), porque es el único flujo con dos niveles de modo y por tanto el que más árbol reconstruye por interacción.

- **CA-(-1).1** Tecleando a ritmo rápido y sostenido —no pulsando despacio—, la cifra sigue al dedo sin retraso perceptible ni tirones en el dispositivo de gama más baja disponible.
- **CA-(-1).2** El retraso medido entre toque y actualización se mantiene bajo 50 ms **con el feed presente**. Se mide con la instrumentación del framework: `Perf.Enable` / `Perf.Export` por el puente, y la línea `PERF [Clase] render=… toArray=… publish=… total=…` que el runtime emite al log. `[DEBE]` anotarse `render` y `toArray` por separado: son la parte que crece con la pantalla real.
- **CA-(-1).3** El cambio entre la rejilla numérica y la QWERTY no desplaza nada por encima de la franja de *pills*.
- **CA-(-1).4** Se confirma, **contra el código instalado** (§0.1), que existen los primitivos necesarios: rejilla de botones, texto de solo lectura y lista desplazable.

**Si CA-(-1).1 o CA-(-1).2 fallan:** detener, y ejecutar la ruta de escape de la sección 10 antes de continuar. Antes de descartar SuperNative, probar las dos palancas de 7.6 —`->key()` por fila y acotar el número de filas del feed—, porque son la diferencia entre redibujar el feed entero por tecla y no redibujarlo. Este código se descarta después; su único propósito es informar la decisión.

### Fase 0 — Fundaciones

Esquema completo de la sección 4 (incluidas las tablas de proyecciones, aunque no se usen todavía), migraciones, `settings`, CRUD de monedas, cuentas y categorías, alta manual de tasas, servicios base en `app/Services/`, las ocho invariantes como tests de Pest, y pantalla de diagnóstico P12.

- **CA-0.1** El esquema completo existe y las migraciones corren limpias desde cero.
- **CA-0.2** Se puede crear una cuenta con saldo inicial y ver su saldo correcto.
- **CA-0.3** `php artisan test` corre las nueve invariantes en verde sobre datos sembrados.
- **CA-0.4** La conversión de moneda pasa el test de desbordamiento con un monto de mil millones en moneda local (6.1).
- **CA-0.5** La conversión pasa el test de precisión con una tasa de siete cifras: el resultado cuadra dentro de una unidad mínima (§4.6, INV-4).
- **CA-0.6** Ningún servicio de `app/Services/` necesita renderizar una vista para ser probado.
- **CA-0.7** La primera cuenta creada queda marcada `is_primary = 1` sin acción adicional; crear una segunda cuenta no cambia cuál es la principal (INV-9).
- **CA-0.8** Archivar la única cuenta no archivada se rechaza. Archivar la cuenta principal habiendo otras disponibles exige elegir la nueva antes de completar la operación (§6.7).

`[DEBE]` Ninguna tabla de la sección 4 se pospone. Retrofitear esquema es la operación más cara del proyecto.

### Fase 1 — Captura

Omnibarra, botoneras nativas, cambio de modo, *pills*, gastos e ingresos, conversión de moneda de entrada, feed, edición y borrado, sugerencias por frecuencia.

- **CA-1.1** Registrar un gasto en la moneda de la cuenta toma dos toques usando una sugerencia.
- **CA-1.2** Registrar `20 $` desde una cuenta en Bs guarda correctamente los seis campos de monto y muestra ambas cifras antes de guardar.
- **CA-1.3** En ningún momento del flujo de captura aparece el teclado del sistema.
- **CA-1.4** Retroceso con buffer vacío cancela el token y devuelve la botonera numérica.
- **CA-1.5** Editar un gasto de hace tres meses no altera su tasa congelada.
- **CA-1.6** El presupuesto de latencia de 7.6 se mantiene con la pantalla completa y datos reales, no solo con el prototipo de la fase -1.
- **CA-1.7** Abrir P2 precarga la cuenta principal en `accountId` sin que el usuario la seleccione; una sugerencia de frecuencia o un `@` manual la sobrescriben con normalidad (§6.7).
- **CA-1.8** La tecla de comercio abre la QWERTY, permite teclear un `payee` que no existía antes y lo persiste; ese comercio aparece después en el autocompletado y en las sugerencias por frecuencia de §6.6.
- **CA-1.9** Teclear `farmatodo` cuando ya existe `Farmatodo` persiste `Farmatodo`, y las doce visitas quedan en un solo grupo de sugerencias, no en dos (§6.6).
- **CA-1.10** Confirmar el modo comercio con el buffer vacío deja `payee` nulo y no impide guardar.
- **CA-1.11** Tocar el signo de la línea de entrada alterna gasto ↔ ingreso; el movimiento se persiste con el signo que exige INV-1 sin que el usuario teclee nunca un `−`.
- **CA-1.12** Cambiar a ingreso con una categoría de gasto ya elegida descarta esa categoría, y el modo `#` pasa a ofrecer solo categorías de `kind='income'` (INV-8).
- **CA-1.13** Las sugerencias de §6.6 en modo ingreso provienen de movimientos `income`, no de gastos.
- **CA-1.14** Tocar el cuerpo de la *pill* de cuenta abre el selector de cuentas y permite cambiarla, sin que exista tecla `@` en la rejilla.
- **CA-1.15** La paleta `⌘` alcanza los seis parámetros de §7.5, incluidos los que no tienen *pill* visible en ese momento.
- **CA-1.16** Retroceso con buffer vacío devuelve al modo numérico tanto desde un modo de campo como desde el segundo nivel abierto por la paleta.
- **CA-1.17** El orden de las *pills* no cambia al añadir o quitar parámetros opcionales; cuenta y fecha ocupan siempre las dos primeras posiciones.
- **CA-1.18** Las *pills* de cuenta y fecha no ofrecen `×`; las de categoría, comercio y moneda sí, y limpian solo ese parámetro.

### Fase 2 — Integridad contable y respaldo

Transferencias, ajustes de reconciliación, instantáneas de saldo e invalidación, vista de patrimonio consolidado, exportación e importación del archivo de base de datos.

- **CA-2.1** Una transferencia entre monedas distintas crea dos filas correctas y el patrimonio total no cambia más allá del diferencial cambiario.
- **CA-2.2** Borrar un lado de una transferencia borra el otro.
- **CA-2.3** Una reconciliación deja el saldo calculado igual al saldo real introducido.
- **CA-2.4** Editar una transacción antigua invalida las instantáneas posteriores y los saldos siguen correctos.
- **CA-2.5** El usuario puede exportar el archivo `.sqlite` mediante el plugin Share, e importarlo en una instalación limpia recuperando todos sus datos.
- **CA-2.6** P13 se alcanza desde los tres puntos de entrada de §6.3, y desde P6 llega con esa cuenta precargada como origen.
- **CA-2.7** Abrir P13 desde P2 con un monto ya tecleado pide confirmación antes de descartar el `EstadoCaptura` en curso.

**Sobre CA-2.5:** una aplicación 100 % local sin sincronización significa que un teléfono perdido o reinstalado borra el historial financiero completo del usuario. El respaldo no es una función Pro ni una comodidad; es la condición para pedirle a alguien que confíe seis meses de datos a la app. Por eso está en el MVP aunque la exportación a PDF y Excel no lo esté (sección 3.2): son cosas distintas.

`[DEBE]` Comprobarse que el plugin Share está disponible y registrado en la lista de permitidos de `NativeServiceProvider::plugins()` **antes** de comprometer CA-2.5. Un plugin requerido por composer no hace nada hasta que su proveedor aparece en esa lista.

### Fase 3 — Proyecciones y ejecución

Listas, ítems, modo ejecución, transacción con líneas, desviaciones, todos los casos de 8.4.

- **CA-3.1** Ejecutar una lista de doce ítems produce **una** transacción con doce líneas.
- **CA-3.2** Borrar esa transacción devuelve los doce ítems a `pending`.
- **CA-3.3** Una lista admite dos sesiones de ejecución en días distintos.
- **CA-3.4** El reporte de desviación cuadra: suma de líneas = monto de la transacción.

### Fase 4 — Navegación y consulta

Omnibarra como buscador y comandos, filtros del feed, reportes básicos por categoría y periodo.

**Justificación del orden:** la omnibarra como navegador no aporta nada hasta que hay volumen de datos. Buscar entre doce registros es más lento que desplazarse.

---

## 12. Decisiones pendientes

Resolver antes de llegar a la fase indicada.

| # | Decisión | Fase | Recomendación |
|---|---|---|---|
| DP-1 | Tasa predeterminada cuando conviven BCV y paralelo | 0 | Ajuste global con sobrescritura por transacción |
| DP-2 | ~~Captura de fechas pasadas~~ | — | **Resuelta en la 1.7:** *pill* de fecha con selector. Se deduce del criterio de §7.3, no se elige aparte |
| DP-3 | Ítems no planificados durante la ejecución | 3 | Línea sin `projection_item_id`; no crear ítem retroactivo |
| DP-4 | ~~Framework~~ | — | **Resuelto:** NativePHP v4 con SuperNative (sección 10) |
| DP-5 | Etiquetas múltiples por transacción | Post-MVP | Fuera de alcance; `#` reemplaza en el MVP |
| DP-6 | Precio del tier Pro para el mercado objetivo | Post-MVP | Precio local diferenciado o licencia perpetua; 3–5 USD/mes es alto para el mercado descrito |
| DP-7 | Botón explícito de pegar en la línea de entrada | 1 | Añadirlo solo si el uso real lo pide; sin campo de texto enfocado no hay pegado del sistema |
| DP-8 | Versión de `nativephp/mobile` a fijar | -1 | La estable más reciente al iniciar; no actualizar a mitad de fase |
| DP-9 | Papel de `settings.schema_version` | 0 | Redefinirlo como versión del formato de datos del usuario, para validar respaldos importados (§4.1) |

---

## 13. Glosario

| Término | Definición |
|---|---|
| Unidad mínima | Céntimo. Todos los montos son enteros en esta unidad |
| Moneda base | Moneda de consolidación del sistema, definida en `settings`. Independiente de la cuenta principal (§6.7) |
| Cuenta principal | Cuenta con `accounts.is_primary = 1`; precarga `accountId` al abrir P2. A lo sumo una a la vez (INV-9) |
| Moneda nativa | Moneda propia de una cuenta; inmutable con movimientos |
| Tasa congelada | Tasa persistida en la transacción al crearla; no se recalcula |
| Lienzo de feedback | Franja de *pills* sobre la botonera con el estado antes de guardar |
| *Pill* | Token visual de un parámetro. Tocar el cuerpo lo edita; la `×`, si la tiene, lo limpia (§7.3) |
| Paleta | Modo de la botonera que filtra **nombres de parámetro** en vez de valores (`⌘`, §7.5). Vía de crecimiento cuando un campo no merece tecla ni *pill* fija |
| Sesión de ejecución | Estado efímero que recorre ítems de una lista y produce una transacción |
| Desviación | `ejecutado − estimado` de un ítem o lista |
| Saldo derivado | Saldo calculado desde movimientos, nunca almacenado |
| Instantánea | Caché reconstruible de saldo a una fecha |
| SuperNative | Arquitectura de NativePHP v4 que compila Blade a SwiftUI y Jetpack Compose, sin web view |
| EDGE | Conjunto de 57 elementos Blade nativos de NativePHP. El prefijo `native:` es opcional y este proyecto usa la forma corta: `<column>`, `<pressable>`, `<text>` |
| Botonera | Rejilla de botones nativos de la app; nunca el teclado del sistema |
| Tipo (`type`) | Gasto o ingreso durante la captura. Determina el signo persistido (§4.6) y el `kind` de categoría admisible (INV-8). Se alterna tocando el signo (§6.9) |
| Servicio | Clase de PHP puro en `app/Services/` con lógica de negocio, probable sin renderizar |
| Frame / publicación | Un ciclo completo `render() → toArray() → publish`. Ocurre una vez por pulsación (§7.6) |

---

> **Evidencia:** todas las afirmaciones sobre la plataforma —57 elementos, ausencia de
> control de foco, háptica de 200 ms, `bcmath` sí / GMP no, render completo por
> pulsación, `#[Computed(persist: true)]`, doc de vendor obsoleto— están respaldadas
> con ruta y línea en `reconciliacion-plataforma.md`. Consúltalo antes de reabrir
> cualquiera de esas decisiones.
