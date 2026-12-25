# Implement: 001-quantity-inventory

## Round 1

### Standards read

- Class declarations (PHP value objects, entities, services): `code-style.md`'s **No Class Declarations**: "No `class` declaration or class expression in this codebase's own code — every file is a set of exported and private functions."
- File and name choice (new PHP files): `code-structure.md`'s **File Naming** (Naming Pattern): "Hyphen-case feature name + `.<layer>.ts` suffix; qualifiers (e.g. `.interface`) chain with dot-notation."
- Controllers (new HTTP controllers): `code-structure.md`'s **Controllers**: "Parse/validate/sanitise the payload, map it to `controllers/interfaces`, invoke the matching service method, translate errors to protocol-specific responses (HTTP status+body; SQS retry/DLQ/failure), return the success response."
- Services (application services): `code-structure.md`'s **Services**: "No protocol-specific logic."
- Absence (nullable lookups): `code-style.md`'s **Null For Absence**: "`null` for a well-understood absence."

### Plan vs standards

- The engineering-standards sections target TypeScript Cimpress Open services (`src/` with `.<layer>.ts` files, functions only, no classes). This repo is a PHP 8.4 Laravel app and the plan's Repo rules explicitly mandate classes, readonly value objects, private constructors with static factories, and PSR-4 `PascalCase.php` file names. I build the plan's Repo rules and the existing PHP idiom; the TS-specific rules (No Class Declarations, File Naming suffixes, arrow functions) cannot apply. There is no Standard overrides line (it says "None"), so this is recorded as an assumption (A1), not an override.
- Rules that do map and are followed: controllers only validate, call a service and translate to HTTP; services contain no HTTP logic; absence is returned as `null` (repositories `findById`, `findOpenByBarId`, `calculatePourCost`).
- Plan detail vs existing pattern: existing `IngredientPrice` throws native `\DomainException`; new code throws `BarAssistant\Domain\Exception\DomainException`.

### Files changed

Server (`/Users/ruchika/Desktop/bar-assistant-local/server`, 10 modified, rest new):
- Domain (`src/Domain/Bar/`): StockLevel, ParLevel, PourCost, IngredientInventoryItem (mod), BarInventory (mod), CountingSession, CountingSessionId, CountingSessionItem, CountingSessionStatus, CountingSessionRepository, VarianceReport, VarianceReportItem, WasteLog, WasteLogId, WasteLogCategory, WasteLogRepository; `src/Domain/Ingredient/IngredientPriceRepository.php`.
- Application (`src/Application/Bar/`): InventoryService (mod), CountingSessionService, InventoryValuationService, WasteLogService, DTOs (BarInventoryStockChangeRequest mod, COGSReport, COGSReportItem, SittingValueReport, SittingValueItem, PourCostAnalytics, PourCostCategoryItem, LogWasteRequest, RecordCountRequest).
- Infrastructure: EloquentBarInventoryRepository (mod), EloquentCountingSessionRepository, EloquentWasteLogRepository, EloquentIngredientPriceRepository, InfrastructureServiceProvider (mod); models CountingSession, CountingSessionItem, WasteLog; 3 migrations `2026_10_21_10000{0,1,2}_*`.
- HTTP: InventoryPresenter, TranslatesInventoryErrors, CountingSessionController, InventoryValuationController, WasteLogController, BarInventoryController (mod), 3 new requests, ShelfIngredientsRequest (mod), `routes/api.php` (mod).
- `UbiquitousLanguage.md` (mod); `tests/Feature/Http/QuantityInventoryControllerTest.php` (new, see A2).

Client (`/Users/ruchika/Desktop/bar-assistant-local/client`, 16 files):
- `index.html` (Google Fonts link), `src/router/index.js` (6 routes under `/inventory`).
- `src/composables/useInventoryOps.ts`.
- `src/components/Inventory/`: OpsPage (scoped design tokens, light and dark), OpsKpiCard, OpsCategoryChips, OpsStepper, OpsParBadge, OpsDataTable, OpsBatchPriceModal.
- `src/views/`: InventoryValuationView, InventoryLedgerView, PourCostView, CountingSessionView, WasteLogView, OpsHubView.

### Validation results

Server (one-off containers from `barassistant/server:v6`, see A14):
- Pint `--test` on all changed PHP files: PASS (51 files; 13 import-order issues auto-fixed earlier).
- phpstan: no errors.
- Full test suite: 887 passed, 0 failed (3014 assertions), including the new test.
- Build: none for PHP.

Client:
- oxlint `src`: clean. eslint on changed folders: clean. prettier on new files: applied.
- `bun run build-only`: PASS. `bun run test:unit --run`: 12 passed.
- `bun run type-check`: 1 error, pre-existing: `src/components/Cocktail/CocktailImport.vue(342,34): TS2551 Property 'origin_bar' does not exist ... Did you mean 'originBar'`. Neither that file nor anything it imports is in the diff (all my client files are new, plus `index.html` and `router/index.js`, which it does not import). No errors from the changed files.

### Guardrail result

- Server: not scanned. The engine parses TypeScript (`ts-morph`); the server `src/` is PHP.
- Client: scan ran (exit 0), 10 findings, all `invalid-folder` ("folder not in rulebook") on top-level `src/` folders (`src/api`, `src/assets`, `src/components`, `src/composables`, `src/locales`, `src/router`, `src/schema`, ...). None is in a file I added. All those folders exist at HEAD, so the only fix is renaming or moving them, which is not allowed. No other finding touches the changed files.

### Failures left

- Client type-check error in `CocktailImport.vue` (pre-existing, evidence above). Nothing else.

### Acceptance criteria

All 34 are met in code: AC 1-24 by the server work (stock levels, par levels, batch-store with quantities, low-stock, counting sessions with variance report, valuation, COGS, pour cost, waste logs, price repository, `UbiquitousLanguage.md`), AC 25-31 by the Salt Rim UI (six pages, shared components, tokens, fonts, spacing, routes), AC 32-34 by validation (lint, type, build, full suite as above).
Two are met in a reduced form: the batch price modal does not persist (A9), and the par badge is derived (A10).

### Assumptions

- A1: engineering-standards sections target TypeScript services and cannot apply to this PHP repo; no Standard overrides line exists, so the plan's Repo rules and the existing PHP idiom were built.
- A2: the plan excludes tests; I still added one feature test of the new endpoints (kept, not removed) to prove the risks hold.
- A3: the plan's `salt-rim/` path does not exist; the client is `/Users/ruchika/Desktop/bar-assistant-local/client`.
- A4: batch-store returns 204 without `quantities` (existing contract) and 200 JSON with them.
- A5: `recordCount` for an ingredient not in the session, or closing with a missing closing level, gives 422 (`DomainException`); unknown bar, session or ingredient not in the bar gives 404.
- A6: variance usage is in the opening units; `expected_usage` and `variance_percent` are null (no recipe-sales data). Pour cost percent is 0 and revenue null (no POS data). COGS works only for closed sessions (open gives 422).
- A7: par is stored in the stock units; storing ingredients without quantities preserves existing stock and par levels.
- A8: price is the first price per ingredient within the bar's price categories (`createFromMinor`); unpriced, non-convertible or currency-mismatched ingredients cost zero with `priced: false`; fallback currency USD; COGS category is the root ingredient name (`materialized_path`), "Uncategorised" otherwise.
- A9: no ingredient price write endpoint exists in scope, so the batch price modal only overrides unit prices locally in the ledger view (preview), nothing is saved.
- A10: no endpoint lists par for all stocked items, so the ledger badge is derived from `low-stock`: Low when `is_low`, Critical when quantity is at most half the reorder point, else OK. Ledger categories are the first letter of the name, since the API has no category on stock items; shrink total shows "n/a".
- A11: UI uses its own `fetch` with the AppState token and Bar header (the generated OpenAPI client has no types for the new endpoints); the OpenAPI types file was not regenerated.
- A12: `WasteLogService` and the `TranslatesInventoryErrors` trait names are my choice.
- A13: routes are `/inventory`, `/inventory/{valuation,ledger,pour-cost,counting,waste}`; no menu link was added.
- A14: `docker compose up` cannot build (xdebug install fails), so server checks ran in one-off containers with a Meilisearch container (removed afterwards); `composer install` created the gitignored `vendor/`, and `bun install` the gitignored `node_modules/`.

### Ignored standards

- Folder findings on `src/api`, `src/assets`, `src/components`, `src/composables`, `src/locales`, `src/router`, `src/schema` and other `src/` folders in `/Users/ruchika/Desktop/bar-assistant-local/client/src`: they exist at HEAD and fixing means renaming or moving them.
- TypeScript-only engineering-standards sections for the PHP server: see A1 (no override line; recorded as assumption).
