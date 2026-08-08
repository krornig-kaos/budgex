# Especificación Técnica — App de Finanzas Personales Search-First

**Versión:** 1.1 — Especificación de MVP
**Destino:** desarrollo guiado por especificación (spec-driven development) asistido por IA
**Estado:** aprobada, lista para Fase 0

**Cambios de la 1.0 a la 1.1** — tras verificar la spec contra la plataforma real
(detalle y evidencia en `reconciliacion-plataforma.md`):

- §4.6 / INV-4 — `rate_micro` pasa a almacenarse en la dirección de magnitud grande, con `rate_base_code` / `rate_quote_code` explícitos y conversión por división. La dirección nativa→base de la 1.0 destruía la conversión con tasas de seis cifras.
- §10 / DP-4 — framework resuelto: NativePHP Mobile v4. Se añaden las consecuencias operativas (semillas en migraciones, `DB::statement()`, FK circular).
- §7.4 / §7.1 — el teclado propio se construye sin campo de texto. Se retiran las instrucciones `inputView` / `showSoftInputOnFocus`, la medición de altura del teclado y la háptica diferenciada: ninguna es implementable en esta plataforma.
- §7.2 — se fija el mecanismo de la franja de *pills* y se prohíbe `<bottom-bar>` sin chrome nativo.
- CA-1.3 — reescrito a algo observable.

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

---

## 1. Producto en una frase

Una aplicación de finanzas personales **local-first** para economías con **múltiples monedas en circulación y tasa de cambio volátil**, donde el registro de gastos ocurre mediante una **omnibarra con teclado propio** en dos toques, y donde las compras planificadas se **ejecutan** desde listas previas en lugar de re-teclearse.

**Mercado objetivo explícito:** países sin agregación bancaria automática (no existe Plaid/Belvo/open banking usable), con dolarización de facto y pagos fragmentados entre banca local, efectivo en divisa y billeteras digitales. Venezuela es el caso de diseño de referencia; Argentina, Cuba y Líbano son mercados adyacentes.

**Por qué esto importa para el diseño:** en estos mercados la captura manual no es una limitación a superar, es la única vía posible. Eso invierte las prioridades respecto a una app estadounidense o europea: la velocidad de captura y la corrección multimoneda son el producto, no accesorios.

---

## 2. Decisiones arquitectónicas fundacionales

Estas siete decisiones son costosas o imposibles de revertir después. Están tomadas.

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

### D-7. Ceros dependencias de red en el MVP

`[DEBE]` La aplicación completa funciona sin conexión. No hay autenticación, no hay servidor, no hay llamadas a API.

`[NO DEBE]` incluirse ninguna librería de red, telemetría o analítica en el MVP.

---

## 3. Alcance del MVP

### 3.1. Dentro de alcance

| Área | Contenido |
|---|---|
| Configuración | Moneda base, monedas activas, formato numérico local |
| Cuentas | Crear, editar, archivar, saldo inicial, moneda nativa |
| Categorías | Crear, editar, archivar, jerarquía de un nivel |
| Tasas | Registro manual de tasas con fecha y etiqueta |
| Captura | Omnibarra + teclado propio, gastos e ingresos |
| Movimientos | Transferencias, ajustes de reconciliación |
| Feed | Historial cronológico, edición y borrado |
| Proyecciones | Listas de cotejo y proyecciones puntuales |
| Ejecución | Sesión de ejecución → transacción con líneas + desviación |
| Sugerencias | Predicción local por frecuencia |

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
  opened_at             TEXT NOT NULL,
  icon                  TEXT,
  color                 TEXT,
  sort_order            INTEGER NOT NULL DEFAULT 0,
  is_archived           INTEGER NOT NULL DEFAULT 0,
  created_at            TEXT NOT NULL,
  updated_at            TEXT NOT NULL
);
```

`[DEBE]` `currency_code` es inmutable una vez la cuenta tiene movimientos.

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

`[DEBE]` La conversión se calcula **dividiendo**, en aritmética entera:

```
-- cuando la moneda de la cuenta es la quote (caso VES con base USD)
base_amount_minor = round(amount_minor * 1e6 / rate_micro)

-- cuando la moneda de la cuenta es la base (caso USD con base USD, o cuenta EUR
-- con tasa EUR->USD ya en dirección grande)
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

---

## 5. Invariantes del sistema

Cada una `[DEBE]` poder verificarse con una consulta. Se recomienda una pantalla oculta de diagnóstico que las corra todas.

- **INV-1 — Signo por tipo.** `expense` siempre negativo, `income` siempre positivo. Ninguna fila viola la tabla de signos de 4.6.
- **INV-2 — Transferencias pareadas.** Todo `transfer_group_id` no nulo agrupa exactamente dos filas vivas, de tipo `transfer`, con signos opuestos y `account_id` distintos.
- **INV-3 — Líneas cuadradas.** Para toda transacción con líneas: `SUM(lines.amount_minor) = transactions.amount_minor`.
- **INV-4 — Conversión coherente.** `base_amount_minor` corresponde a aplicar `rate_micro` sobre `amount_minor` en la dirección declarada por `rate_base_code` / `rate_quote_code` (§4.6), dentro de la tolerancia de redondeo de una unidad mínima. Además: `rate_micro > 0`, y `{rate_base_code, rate_quote_code}` contiene a `currency_code` y a la moneda base.
- **INV-5 — Moneda consistente.** `transactions.currency_code` es igual a `accounts.currency_code` de su cuenta.
- **INV-6 — Sin huérfanos.** Ninguna cuenta o categoría con transacciones vivas está eliminada físicamente.
- **INV-7 — Ejecución trazable.** Todo `projection_item` con `status = 'executed'` tiene `executed_line_id` apuntando a una línea existente, y esa línea pertenece a una transacción no borrada.
- **INV-8 — Categoría por tipo.** Una transacción `expense` solo referencia categorías con `kind = 'expense'`; ídem para `income`. Las de tipo `transfer` y `adjustment` tienen `category_id` nulo.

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

`[DEBE]` Si no existe tasa aplicable para la fecha, el guardado se bloquea y se ofrece capturar la tasa en línea, sin perder el estado de la omnibarra.

### 6.2. Patrimonio consolidado

`[DEBE]` El saldo de cada cuenta se muestra **siempre en su moneda nativa**.

`[DEBE]` El total consolidado es una vista separada que muestra de forma visible la tasa usada y su fecha.

`[NO DEBE]` reconvertirse el histórico a la tasa de hoy en ningún reporte. Los reportes históricos usan las tasas congeladas por transacción.

### 6.3. Transferencias

`[DEBE]` Crear, editar y borrar afecta a las dos filas dentro de una misma transacción de base de datos.

`[DEBE]` En transferencia entre monedas distintas, el usuario introduce ambos montos (lo que salió y lo que entró); la app propone el segundo usando la tasa vigente, y el usuario puede sobrescribirlo. La tasa implícita real se deriva de los dos montos y se guarda en cada lado.

**Justificación:** la tasa efectiva de una operación real casi nunca coincide con la tasa de referencia. Forzar la tasa teórica produce descuadres que el usuario no puede corregir.

`[NO DEBE]` una transferencia tener categoría ni afectar reportes de gasto o ingreso.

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
  AND type = 'expense'
  AND occurred_at >= date('now', '-90 days')
GROUP BY account_id, category_id, payee
ORDER BY freq DESC, last_seen DESC
LIMIT 4;
```

**Prioridad de producto:** esta función importa más que el teclado modal. Convierte el caso frecuente en dos toques sin escribir nada. El teclado es el camino para lo nuevo; la predicción es el camino para lo habitual, que es la mayoría.

---

## 7. Omnibarra y teclado

### 7.1. Modelo de estado

La omnibarra `[NO DEBE]` acumular texto. Mantiene un objeto de estado y un buffer efímero de búsqueda:

```
EstadoCaptura {
  amountMinor:        int?
  inputCurrencyCode:  string?
  accountId:          int?
  categoryId:         int?
  payee:              string?
  occurredAt:         datetime   // por defecto: ahora
  note:               string?
}
```

Cada token confirmado sale del buffer y se materializa como *pill* en el lienzo de feedback.

`[DEBE]` `EstadoCaptura` vive **íntegramente en PHP**, como propiedades públicas del `NativeComponent` de P2. `amountMinor` se construye dígito a dígito desde los eventos de las teclas y se renderiza como texto; `[NO DEBE]` derivarse del contenido de un campo de texto nativo. El buffer de búsqueda es la única cadena que sí procede de un campo real, y solo existe mientras dura el modo búsqueda (§7.4).

### 7.2. Disposición vertical de la pantalla de captura

De arriba abajo `[DEBE]`:

1. Feed de movimientos recientes (se comprime al abrir el teclado)
2. Lista de sugerencias (visible solo en modo búsqueda o al proponer predicciones)
3. Línea de entrada
4. Franja de *pills* — **siempre visible, nunca tapada por el teclado**
5. Teclado

`[DEBE]` La franja de *pills* queda inmediatamente sobre el teclado, al alcance del pulgar, para poder eliminar una selección con un toque.

`[DEBE]` La franja se implementa como el nodo inmediatamente anterior a la rejilla dentro del mismo `<column>` raíz. `[NO DEBE]` usarse `<bottom-bar>` en P2 salvo que la pantalla lleve además `<top-bar>` o `<bottom-nav>`: sin ese chrome nativo la barra **no se iza y desaparece sin error ni aviso**.

### 7.3. Teclado numérico propio (modo por defecto)

Rejilla de 4 columnas:

```
1  2  3  @
4  5  6  #
7  8  9  $
,  0  ⌫  ⇄
[      guardar      ]
```

- `@` — abre modo búsqueda de cuentas
- `#` — abre modo búsqueda de categorías
- `$` — alterna la moneda de entrada (ver 6.1)
- `⇄` — inicia una transferencia
- `,` — separador decimal según `settings.decimal_separator`

`[NO DEBE]` incluirse la tecla `/` en este teclado. Los comandos de navegación sacan al usuario del flujo de captura y no pertenecen a la botonera de guardado; van en la barra superior. (Además, la navegación por comandos es fase 4.)

`[DEBE]` La tecla de guardar comunica su estado con texto: `falta cuenta`, `falta monto`, o `guardar 2.300,00 Bs`.

### 7.4. Modo búsqueda

`[DEBE]` Al pulsar `@` o `#`, la app cede el control al teclado del sistema (para conservar autocorrector y dictado del usuario) y muestra la lista filtrada por *fuzzy search*.

`[DEBE]` Al confirmar una opción, el teclado vuelve automáticamente al modo numérico y el token se convierte en *pill*.

`[DEBE]` La última opción de toda lista es `+ Crear "<texto tecleado>"`, que crea la entidad sin abandonar la captura.

**Implementación (NativePHP Mobile v4):**

La estrategia es **no tener campo de texto en modo numérico**. Sin campo enfocado no hay teclado de sistema que suprimir, y el problema de la supresión desaparece en vez de resolverse.

- `[DEBE]` **Modo numérico** — el monto se dibuja como `<text>` alimentado por el estado PHP de §7.1. Las teclas son `<pressable>` dentro de `<column>`/`<row>`. `[NO DEBE]` haber ningún elemento de entrada de texto en el árbol mientras se está en modo numérico.
- `[DEBE]` **Modo búsqueda** — al pulsar `@` o `#` se monta un `<bare-text-input>` (o `<filled-text-input>`) que toma el foco y trae el teclado del sistema con su autocorrector y dictado. Al confirmar o cancelar, ese elemento se desmonta y el árbol vuelve al modo numérico.
- `[NO DEBE]` usarse el tag `<text-input>` a secas: no está registrado en esta instalación y lanza `Unknown native element type`. Solo existen `<outlined-text-input>`, `<filled-text-input>` y `<bare-text-input>`.
- `[NO DEBE]` intentarse mantener un campo de texto enfocado con el teclado del sistema suprimido. EDGE no expone `inputView`, `showSoftInputOnFocus`, control de foco ni evento `@focus`. El patrón clásico de teclado personalizado sobre campo nativo **no es implementable** en esta plataforma.
- El cursor, si se quiere, se dibuja a mano en el modo numérico. No hay campo nativo enfocado del que heredarlo.
- `[NO DEBE]` intentar medir la altura del teclado del sistema: la plataforma no la expone a PHP. La altura del teclado propio es una constante en dp definida en el diseño. La evitación del teclado del sistema es automática y no configurable.
- `[NO DEBE]` emitirse retroalimentación háptica en las pulsaciones de tecla ni en el cambio de modo. La única primitiva disponible es una vibración de 200 ms sin parámetros ni estilos, inservible como feedback de teclado. La háptica diferenciada queda **fuera de alcance del MVP** hasta que exista un plugin que exponga estilos de impacto.
- **Aviso de scroll:** al arrastrar en vertical, las listas cierran el teclado del sistema por decisión del renderer, y no es desactivable desde PHP. Afecta solo al modo búsqueda: desplazar la lista de sugerencias cerrará el teclado.

### 7.5. Gramática de tokens

| Entrada | Efecto |
|---|---|
| Dígitos y separador decimal | Fija `amountMinor` |
| `@` + selección | **Reemplaza** `accountId` |
| `#` + selección | **Reemplaza** `categoryId` |
| `$` | Alterna `inputCurrencyCode` |
| `⇄` | Cambia a flujo de transferencia |
| `⌫` con campo vacío | Elimina la última *pill* |
| Toque en una *pill* | Elimina ese parámetro |

`[DEBE]` `@` es siempre reemplazo, nunca acumulación. Si dos `@` significaran transferencia, cada corrección de cuenta se convertiría en una transferencia accidental.

`[DEBE]` `Retroceso` hasta vaciar el buffer de búsqueda cancela el token y devuelve el teclado numérico. Sin esta salida el usuario queda atrapado en modo texto.

`[DEBE]` Condición mínima para guardar: `amountMinor` distinto de cero y `accountId` presente. La categoría es opcional y por defecto es `Sin categoría`.

`[DECIDIR]` Captura de fechas pasadas sin lenguaje natural. Recomendación para el MVP: una *pill* de fecha siempre visible que abre un selector al tocarla, en lugar de un token de teclado.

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
| P1 | Configuración inicial | Moneda base, formato numérico, creación de la primera cuenta con saldo inicial |
| P2 | Captura (principal) | Omnibarra, teclado, *pills*, feed reciente |
| P3 | Feed / historial | Agrupado por día, filtro por cuenta y categoría, edición y borrado |
| P4 | Detalle de transacción | Todos los campos, líneas si existen, tasa aplicada, origen |
| P5 | Cuentas | Lista con saldos en moneda nativa, total consolidado con tasa visible |
| P6 | Detalle de cuenta | Movimientos, saldo, botón de reconciliación |
| P7 | Categorías | CRUD, archivado |
| P8 | Tasas | Historial de tasas, alta manual |
| P9 | Listas de proyección | Listas activas y cerradas |
| P10 | Detalle de lista | Ítems, estimados, estado, botón de ejecutar |
| P11 | Modo ejecución | Recorrido de ítems, captura de monto real, resumen antes de confirmar |
| P12 | Diagnóstico (oculta) | Verificación de las ocho invariantes |

`[DEBE]` El onboarding (P1) obliga a crear al menos una cuenta con saldo inicial antes de permitir capturar.

**Justificación:** lo que hace que un usuario confíe en una app de finanzas no es la cantidad de funciones, es que el saldo coincida con lo que dice el banco. Esa fricción inicial es la que compra la confianza.

---

## 10. Stack tecnológico

**DP-4 resuelta: NativePHP Mobile v4.**

La versión 1.0 de este documento recomendaba Flutter, con una única justificación: *"control total del teclado propio; el requisito de 7.4 es el que decide"*. Esa justificación **ya no aplica**. El teclado propio se construye sin campo de texto (§7.4, "Implementación"), de modo que el requisito deja de discriminar entre frameworks y la decisión pasa a tomarse por el resto de criterios.

| Capa | Decisión | Razón |
|---|---|---|
| Framework | NativePHP Mobile v4 (Laravel 13, PHP 8.5) | UI nativa real (SwiftUI / Jetpack Compose) desde una sola base en PHP; runtime PHP y SQLite corriendo en el dispositivo |
| Persistencia | SQLite vía Eloquent + migraciones de Laravel | SQLite es el único driver disponible en dispositivo |
| Estado | Propiedades públicas del `NativeComponent` + `#[Computed]` | El objeto `EstadoCaptura` de §7.1 vive como propiedades del componente de P2 |
| Búsqueda difusa | PHP en memoria sobre los catálogos | Cuentas y categorías son decenas de elementos |

**Consecuencias operativas de la plataforma:**

`[DEBE]` Las migraciones son migraciones de Laravel, versionadas desde la v1. En dispositivo corren solas al arrancar (`migrate --force`) tras instalar o actualizar.

`[DEBE]` `db:seed` **nunca** se ejecuta en dispositivo. Todo dato semilla — monedas de §4.2, las categorías `Sin categoría` de §4.5, las claves de §4.1 — va dentro del `up()` de una migración, e idempotente tanto en instalación limpia como en actualización sobre una base existente del usuario.

`[DEBE]` El índice parcial `idx_tx_date` (§4.6) y la vista `v_account_balances` (§4.10) se crean con `DB::statement()`: el Schema Builder de Laravel no expresa índices parciales ni vistas.

`[DEBE]` La FK circular entre `transaction_lines.projection_item_id` (§4.7) y `projection_items.executed_line_id` (§4.8) se resuelve en tres migraciones: crear `transaction_lines` sin esa FK, crear `projection_items`, y añadir la FK restante en una tercera.

`[DECIDIR]` `settings.schema_version` (§4.1) duplica la tabla `migrations` que Laravel ya mantiene, y un segundo contador a mano se desincroniza. Recomendación: eliminarlo de las claves obligatorias, o redefinirlo como *versión del formato de datos del usuario*, que es una cosa distinta de la versión del esquema.

---

## 11. Fases de implementación

### Fase 0 — Fundaciones

Esquema completo de la sección 4 (incluidas las tablas de proyecciones, aunque no se usen todavía), migraciones, `settings`, CRUD de monedas, cuentas y categorías, alta manual de tasas, pantalla de diagnóstico con las invariantes.

- **CA-0.1** El esquema completo existe y las migraciones corren limpias desde cero.
- **CA-0.2** Se puede crear una cuenta con saldo inicial y ver su saldo correcto.
- **CA-0.3** La pantalla de diagnóstico corre las ocho invariantes sobre datos sembrados.

`[DEBE]` Ninguna tabla de la sección 4 se pospone. Retrofitear esquema es la operación más cara del proyecto.

### Fase 1 — Captura

Omnibarra, teclado propio, cambio de modo, *pills*, gastos e ingresos, conversión de moneda de entrada, feed, edición y borrado, sugerencias por frecuencia.

- **CA-1.1** Registrar un gasto en la moneda de la cuenta toma dos toques usando una sugerencia.
- **CA-1.2** Registrar `20 $` desde una cuenta en Bs guarda correctamente los seis campos de monto y muestra ambas cifras antes de guardar.
- **CA-1.3** El teclado propio tiene una altura constante declarada en dp, y la franja de *pills* sigue visible y pulsable en los dos modos. Se acepta el salto al abrir el teclado del sistema en modo búsqueda: la plataforma no expone su altura (§7.4).
- **CA-1.4** Retroceso con buffer vacío cancela el token y devuelve el teclado numérico.
- **CA-1.5** Editar un gasto de hace tres meses no altera su tasa congelada.

### Fase 2 — Integridad contable

Transferencias, ajustes de reconciliación, instantáneas de saldo e invalidación, vista de patrimonio consolidado.

- **CA-2.1** Una transferencia entre monedas distintas crea dos filas correctas y el patrimonio total no cambia más allá del diferencial cambiario.
- **CA-2.2** Borrar un lado de una transferencia borra el otro.
- **CA-2.3** Una reconciliación deja el saldo calculado igual al saldo real introducido.
- **CA-2.4** Editar una transacción antigua invalida las instantáneas posteriores y los saldos siguen correctos.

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
| DP-2 | Captura de fechas pasadas en la omnibarra | 1 | *Pill* de fecha con selector, sin token de teclado |
| DP-3 | Ítems no planificados durante la ejecución | 3 | Línea sin `projection_item_id`; no crear ítem retroactivo |
| DP-4 | ~~Framework~~ **RESUELTA** | 0 | **NativePHP Mobile v4.** Ver §10. La premisa que sostenía Flutter cayó al comprobarse que el teclado propio se construye sin campo de texto |
| DP-5 | Etiquetas múltiples por transacción | Post-MVP | Fuera de alcance; `#` reemplaza en el MVP |
| DP-6 | Precio del tier Pro para el mercado objetivo | Post-MVP | Precio local diferenciado o licencia perpetua; 3–5 USD/mes es alto para el mercado descrito |

---

## 13. Glosario

| Término | Definición |
|---|---|
| Unidad mínima | Céntimo. Todos los montos son enteros en esta unidad |
| Moneda base | Moneda de consolidación del sistema, definida en `settings` |
| Moneda nativa | Moneda propia de una cuenta; inmutable con movimientos |
| Tasa congelada | Tasa persistida en la transacción al crearla; no se recalcula |
| Lienzo de feedback | Franja de *pills* sobre el teclado con el estado antes de guardar |
| *Pill* | Token visual de un parámetro confirmado, eliminable con un toque |
| Sesión de ejecución | Estado efímero que recorre ítems de una lista y produce una transacción |
| Desviación | `ejecutado − estimado` de un ítem o lista |
| Saldo derivado | Saldo calculado desde movimientos, nunca almacenado |
| Instantánea | Caché reconstruible de saldo a una fecha |

---

> **Nota de archivo:** la evidencia que respalda los cambios de la 1.1 — con ruta y
> línea del código de plataforma que se comprobó — está en
> `reconciliacion-plataforma.md`, en esta misma carpeta. Consúltalo antes de
> reabrir cualquiera de esas decisiones.
