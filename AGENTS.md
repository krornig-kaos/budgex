# AGENTS.md

Budgex — a **NativePHP Mobile v4** app (Laravel 13, PHP 8.5). The UI is real
SwiftUI / Jetpack Compose driven from PHP. It is **not** a web app.

Also read: `CLAUDE.md` (Laravel Boost guidelines) and the skills in
`.claude/skills/` — activate `nativephp-mobile` for any UI work and
`pest-testing` for any test work.

## Spec-Driven Development (non-negotiable)

Order of work for **any new feature or significant change to existing
behaviour**:

1. **Spec first.** Write `specs/YYYY-MM-DD-nombre-corto/spec.md` from
   `specs/TEMPLATE.md`. Specs are markdown, written in **Spanish**. Get it
   approved before writing code.
2. **Failing tests second.** Write Pest tests covering the spec's numbered
   acceptance criteria and requirements. Run them and confirm they fail *for the
   intended reason* — a test that errors on a missing class is not yet proof of
   anything. Do not touch `app/` in this step.
3. **Implement third.** Write the minimum code to turn those tests green. If the
   implementation reveals the spec was wrong, update the spec, then the tests,
   then the code — in that order.

Coverage rule: every numbered ID needs at least one test asserting it, and the
test description cites the ID:
`it('INV-2: transferencias pareadas comparten transfer_group_id', ...)`.
The ID vocabulary is per-spec — the product spec uses `D-n` (decisions),
`INV-n` (invariants), `CA-n.n` (acceptance criteria) and section-numbered
`[DEBE]` / `[NO DEBE]` rules; `specs/TEMPLATE.md` uses `RF-n` / `RN-n` / `CA-n`
for smaller feature specs. Follow whichever the spec you are implementing uses.

`INV-n` invariants are special: each one must be expressible as a single SQL
query, and there is a diagnostics screen (P12) that runs all of them. An
invariant needs both a test and an entry in that screen.

**Do not write a spec for** low-impact generic fixes: typos, formatting, a
one-line null guard, dependency bumps, flaky-test repairs. Those still need a
test, but they must not touch `specs/`.

## Commands

| Task | Command |
|---|---|
| Fresh clone setup | `composer setup` |
| Run tests | `php artisan test --compact` |
| Run one test | `php artisan test --compact --filter='RF-2'` |
| Run one file | `php artisan test --compact tests/Feature/NativeHomeTest.php` |
| Tests + config reset | `composer test` |
| Format (required before finishing) | `vendor/bin/pint --dirty --format agent` |
| Lint EDGE components (unreliable, see below) | `php artisan native:validate` |
| New screen (class + blade) | `php artisan native:make Budgets/Index` |
| New screen test | `php artisan native:make-test Budgets/Index` |
| Delete a screen | `php artisan native:rm Budgets/Index` |
| Add a Google font | `php artisan native:font` |
| Generate icon enums | `php artisan native-ui:generate-icons` |

`./native <cmd>` is a shorthand for `php artisan native:<cmd>`.

**Never run these yourself — tell the user to run them, and ask "iOS or
Android?" first:** `native:run`, `native:watch`, `native:install`,
`native:open`, `native:jump`.

Baseline: 8 tests / 81 assertions, ~0.3s. Keep it green.

## No JS toolchain

There is **no `package.json`, no Vite, no `node_modules`, no `resources/js|css`**.
The Boost/Laravel guidelines mention `npm run build`, `npm run dev` and Vite
manifest errors — **none of that applies here**. Never suggest them, never add a
JS build step. `package-lock.json` is an empty stub.

## Layout

- `app/NativeComponents/` — one class per screen, extends
  `Native\Mobile\Edge\NativeComponent`, must define `render()`.
- `resources/views/native/<name>.blade.php` — the EDGE markup for that screen.
- `routes/web.php` — `Route::native('/', Home::class)`. Screens are registered
  here; there are no HTTP controllers in use.
- `config/native-ui.php` — the entire design system (17 color tokens light/dark,
  radii, font scale, font aliases).
- `app/Providers/NativeServiceProvider.php` — `plugins()` is an allow-list.
  A composer-required plugin does nothing until its provider is added there.
- `nativephp/` — generated native shell (68 MB, Android Gradle project + PHP
  static libs). Fully git-ignored (`nativephp/.gitignore` is `*`). Never edit,
  never commit, never read for context.
- `specs/` — the source of truth for behaviour. `specs/TEMPLATE.md` is the shape.
  `specs/2026-08-07-finanzas-personales-search-first/` is the product spec that
  governs the whole MVP; read its `reconciliacion-plataforma.md` before
  implementing anything from it — that file records where the spec's assumptions
  do not survive contact with NativePHP.

## Where domain code lives

**None of this exists yet** — Phase 0 of the product spec creates it. It is
prescriptive, not a description of the current tree. Put new code where this
says, and if a piece of work has no home here, say so instead of inventing one.

```
app/
  Enums/                     one backed enum per closed value set in spec §4
  Invariants/                one class per INV-n — the only copy of its SQL
  Models/                    one per table; scopes for reusable filters
  NativeComponents/          one per screen Pn; no accounting logic
  Services/                  all business logic (D-8), plain PHP
  Support/Money.php          every bcmath operation in the app
resources/views/native/      one blade per screen
database/migrations/         one per table + a final one for index/view/seeds
tests/Feature/Invariants/    one test per INV-n
tests/Feature/               screen tests, service tests, anything hitting the DB
tests/Unit/                  pure code only (Money) — no Laravel app here
```

**Naming.** Class names, methods, properties and variables are **English** and
follow the column names the spec already fixed in §4 (`amount_minor`,
`is_primary`). Spec files, UI strings and Pest test descriptions are **Spanish**.
Where the spec names a thing in Spanish, translate it: `EstadoCaptura` (§7.1) is
`CaptureState` in code. When prose and schema disagree, the §4 column wins.

**Enums** — `app/Enums/`, backed string enums whose cases are the exact TEXT
values stored: `TransactionType`, `AccountType`, `CategoryKind`,
`TransactionSource`, `ProjectionListKind`, `ProjectionListStatus`,
`ProjectionItemStatus`. Wire them through the model's `casts()`. Any branch on
one of these is a `match` with **no `default` arm**, so an unhandled case raises
`UnhandledMatchError` instead of falling through silently — INV-1 (sign per
type), INV-8 (category kind per type) and the §8.3 state machine depend on it.

**Money** — `app/Support/Money.php`. Static, pure, no container, no Eloquent.
**Every** `bcmul` / `bcdiv` / `bcadd` in the app lives there: the §4.6 conversion
formulas (§6.1 mandates bcmath for the whole chain — 64-bit ints overflow
silently on a hyperinflated amount × a 1e6-scaled rate), `rate_micro` (×1e6),
`quantity_milli` (×1000), rounding. Everything
outside it passes plain `int` minor units. No float anywhere, not even as an
intermediate step (D-1), and no GMP — it is not compiled on device. Being pure,
it is the one thing tested from `tests/Unit/`.

**Services** — `app/Services/`, one cohesive class per capacity D-8 enumerates,
with named methods (`TransferService::create()`, not a `handle()`):
`ConversionService` (incl. resolving the rate for a date), `TransferService`,
`ReconciliationService`, `ProjectionExecutionService`, `BalanceService`,
`SuggestionService`. Services may constructor-inject each other. Each must be
callable from a test **without rendering anything** (CA-0.6). No accounting
logic in a `NativeComponent` or a Blade file.

**How a screen reaches a service** — `app(SomeService::class)->method()` at the
call site. `NativeRouter::createComponent()` does `new $class`, so a screen gets
**no constructor injection**, and event-handler arguments are filled from the
native payload rather than the container. Never add a constructor to a
`NativeComponent`. Tests substitute a service by binding it in the container.

**Queries** — reusable filters are Eloquent scopes on the model
(`Transaction::visible()`, `->forAccount()`). Aggregates are service methods:
balances, the 90-day frequency suggestions, the payee `GROUP BY` catalog. A
screen's `#[Computed(persist: true)]` composes a scope or calls a service; it
never writes the accounting query itself.

**Invariants** — one class per `INV-n` in `app/Invariants/`, exposing its id, its
Spanish title and the single §5 SQL query that must return zero rows.
`tests/Feature/Invariants/` asserts each one and P12 iterates the same registry,
so the query exists **exactly once**. Never retype it in both places.

**Migrations** — one per table in dependency order, plus the extra ones the
circular FK forces (`transaction_lines` without `projection_item_id` →
`projection_items` → the remaining FK), plus a final migration holding the
partial index `idx_tx_date`, the `v_account_balances` view (both via
`DB::statement()`) and the idempotent seeds.

**Deliberate absences — do not create these.** No repository layer, no
`app/Queries/`, no Action classes, no DTO package, no jobs or queues (D-7 forbids
network entirely), no `app/Http/` work — `routes/web.php` only registers screens
and `app/Http/Controllers/Controller.php` is dead starter code. If a task seems
to need one of these, that is a spec change first, not an improvisation.

## UI conventions enforced by tests

- **Every element an assertion targets needs a stable `ref`** (`ref="budget-row"`).
  Tests locate nodes by `ref`, not by text position.
- **Colors come only from theme tokens**: `bg-theme-surface`,
  `text-theme-on-surface-variant`, `border-theme-outline`. No hex literals in
  Blade — `NativeHomeTest.php` asserts rendered colors equal
  `config('native-ui.theme.light|dark')`, so a hardcoded hex fails the suite.
- **Fonts by alias, not filename**: `font="accent"`, `font="lobster"` (defined in
  `config/native-ui.php` `fonts`). Not `font="Archivo+Black-Regular"`.
- **Interactive elements need `a11y-label` and `a11y-hint`** — `assertAccessible()`
  and `accessibilityViolations()` are asserted to be empty.
- Icons use SF Symbol / Material names via `<icon name="...">`. `app/Icons/`
  (typed enums) does not exist yet; run `native-ui:generate-icons` if you want
  the enum style.

## EDGE: verified facts that contradict plausible guesses

SuperNative is beta and barely present in model training data, so inventing tags
and props is the most likely failure mode here. Do not write an element or prop
you cannot point to in installed code.

- **Authoritative tag list (57).** `NativeServiceProvider::registerCoreElements()`
  in `vendor/nativephp/mobile/src/` (26) + `vendor/nativephp/mobile-ui/nativephp.json`
  key `components` (54, overlapping) + `bottom_bar` in `Edge/NativeElementCollector.php`.
  Props live in `vendor/nativephp/mobile-ui/src/Elements/*.php`; what a prop
  actually does is in `vendor/nativephp/mobile-ui/resources/{android,ios}/`.
- **`vendor/nativephp/mobile/docs/EDGE-RUNTIME-ARCHITECTURE.md` is stale.** It is
  an unbuilt proposal describing an mmap + `NPP1` patch runtime; the files it
  references do not exist and `NativeUIBridge.kt` says the watcher was removed.
  Reading it gives a wrong mental model. The real runtime is
  `NativeElementBridge.kt` + `bridge_jni.cpp`.
- **`native:validate` gives false positives.** Its `KNOWN_ELEMENTS` list has 30
  entries and omits `pressable`, `list`, `lazy_grid`, `bottom_bar`, `canvas` and
  the `*_text_input` family. Do not treat its output as authority.
- **`<text-input>` and `<text-field>` are not registered.** Only
  `<outlined-text-input>`, `<filled-text-input>`, `<bare-text-input>`. The
  `nativephp-mobile` skill's `<native:text-input>` example is stale for this install.
- **Every event re-runs `render()` and rebuilds the whole tree.** There is no
  partial-publish API and no per-subtree memo attribute. Consequences that matter:
  `#[Computed]` clears every loop iteration unless declared
  `#[Computed(persist: true)]`, and list rows need a stable `->key()` or the
  native diff fails and the whole list recomposes on every interaction.
- **`<bottom-bar>` silently no-ops** on screens without `<top-bar>` or
  `<bottom-nav>` — `resolveBottomBar()` is only reached from the native-chrome
  branches. Use `<floating-overlay>` or a plain sibling node instead.
- **No focus control.** No `@focus`, no autofocus, no way to suppress the system
  keyboard on a focused field. Custom keypads must avoid text inputs entirely.
- **Haptics are one 200 ms buzz**, no parameters, no impact styles.
- **`bcmath` is compiled in; GMP is not** (`HAVE_BCMATH 1`, `#undef HAVE_GMP`).
  GMP code passes on desktop and fails on device.

## Testing quirks

- Pest 5. `tests/Pest.php` binds `Tests\TestCase` **only to `Feature/`**. Tests in
  `tests/Unit/` have no Laravel application — anything touching `config()`,
  the container, or Eloquent belongs in `tests/Feature/`.
- `RefreshDatabase` is commented out in `tests/Pest.php`. Opt in per file
  (`uses(RefreshDatabase::class)`) when a test hits the DB.
- `phpunit.xml` forces `sqlite` / `:memory:`; the dev DB is
  `database/database.sqlite` (git-ignored).
- Screen tests use `Native::visit('/')` with `assertSee`, `assertElement($tag, fn)`,
  `assertMissingElement`, `tap($ref)`. Bridge calls are asserted with
  `Native::fakeBridge()->respondTo(...)` + `assertCalled` / `assertCallOrder`.
  See `tests/Feature/NativeHomeTest.php` for the full vocabulary.
- `tests/Unit/ArchTest.php` fails any class in `App\NativeComponents` that does
  not extend `NativeComponent` and expose `render()`.

## Database

On device the native shell runs `migrate --force` at boot (and only after the
app bundle is extracted/changed, i.e. install and upgrade) — it never runs
`db:seed`. So **seed data must live inside a migration's `up()`**; a `Seeder`
class may hold the data, but a migration has to invoke it. Seed migrations must
be idempotent-safe on both a fresh install and an upgrade of an existing user's
device DB.

`database/database.sqlite` is the local dev DB and is git-ignored
(`database/.gitignore` = `*.sqlite*`).
