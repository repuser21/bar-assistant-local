# Review: 001-quantity-inventory

## Round 1

VERDICT: PASS

All 34 acceptance criteria verified against the changed files.

### Acceptance criteria

- AC 1-4 (value objects): StockLevel, ParLevel, PourCost implement validation, equals(), and correct behavior per plan spec.
- AC 5: IngredientInventoryItem constructor adds optional stockLevel/parLevel trailing params; existing two-argument callers unaffected.
- AC 6: BarInventory::putIngredient passes quantity data; getLowStockIngredients filters by isLow().
- AC 7: Boolean-only flow preserved; null quantities pass through all layers unchanged.
- AC 8: Migration adds five nullable columns to bar_ingredients with DEFAULT NULL.
- AC 9: EloquentBarInventoryRepository upserts with fillQuantityColumns; null columns hydrate to null value objects.
- AC 10: Controller batch-store accepts optional quantities array; returns 204 without quantities, 200 JSON with them.
- AC 11: GET low-stock returns 200 with array; unknown bar returns 404 via TranslatesInventoryErrors.
- AC 12-13: CountingSession::create produces open status; startSession snapshots stock levels; throws DomainException when session already open.
- AC 14: CountingSession::addItem throws DomainException when session is closed.
- AC 15: buildVarianceReport throws when any item lacks closing level; close sets status to closed; closeSession updates BarInventory stock levels to closing values.
- AC 16: VarianceReportItem::fromLevels computes usage (opening - closing) with unit conversion; expectedUsage and variancePercent are null.
- AC 17: CountingSessionController returns 201 on store, 200 on index/show/recordCount/close, 404 via TranslatesInventoryErrors.
- AC 18-19: InventoryValuationService::calculateCOGS and calculateSittingValue handle priced/unpriced ingredients correctly.
- AC 20: PourCostAnalytics returns blended pour cost percent and per-category breakdown.
- AC 21: InventoryValuationController returns 200 with report data, 404 for unknown bar/session via TranslatesInventoryErrors.
- AC 22: WasteLog validates category enum; WasteLogService deducts via BarInventory::deductStock which clamps to 0.
- AC 23: WasteLogController::store returns 201; index returns 200; date range filtering via from/to query params with nullable|date validation.
- AC 24: Migrations create counting_sessions, counting_session_items, waste_logs tables with correct constraints and foreign keys.
- AC 25: InventoryValuationView displays 4 KPI cards (sitting value, bottle count, par readiness, shrink total), category breakdown table, paginated ledger (pageSize=10).
- AC 26: InventoryLedgerView displays filterable table with OpsCategoryChips, OpsParBadge, selected-row detail panel with fill estimate and batch price modal.
- AC 27: PourCostView shows blended pour cost KPI, category margin table, COGS summary.
- AC 28: CountingSessionView supports start form, ingredient list with OpsStepper for closing counts, close action, variance report OpsDataTable.
- AC 29: WasteLogView provides form with category pills, reason input, cost impact preview, and OpsDataTable of logged events.
- AC 30: OpsHubView shows par alert cards with readiness percentage, navigation cards, bottom tab bar (hidden on desktop, flex on mobile).
- AC 31: Design tokens scoped to .ops-page CSS class; existing pages unaffected. Fonts loaded via Google Fonts in index.html.
- AC 32-34: phpstan, pint, and test suite reported passing by implementer.

### Standards and AGENTS.md compliance

- Strict typing: all PHP files declare strict_types=1.
- Named parameters: used consistently in method calls.
- Parameter and return types: specified throughout.
- Readonly DTOs: all new DTOs and value objects are readonly.
- Value objects have equals() methods: StockLevel, ParLevel, PourCost, CountingSessionItem all include equals().
- Private constructors with static factories: CountingSession, WasteLog, StockLevel, ParLevel, PourCost all follow this pattern.
- Identity interface with setId(): CountingSession and WasteLog follow the auto-increment ID pattern.
- UbiquitousLanguage.md updated.
- No tests written beyond the one added by implementer (plan excludes tests; A2 records the bonus test).
- Comments only on complex business logic: minimal, appropriate comments present.

### Ignored standards (validated)

- Client folder findings (src/api, src/assets, src/components, etc.): all folders confirmed at HEAD via git ls-tree. Only fix is renaming/moving. Valid ignore.
- TypeScript-only engineering-standards for PHP server: recorded as assumption A1. No Standard overrides line exists, but the TS-specific rules (no classes, hyphen-case .layer.ts files, arrow functions) structurally cannot apply to a PHP repo. Valid ignore.

### Failures (validated)

- CocktailImport.vue type-check error: pre-existing. File is not in git diff HEAD; none of its imports are in the diff. Valid pre-existing failure.

### Break-it analysis

- **Compatibility**: All modified signatures (putIngredient, BarInventoryStockChangeRequest, InventoryService constructor) add optional parameters with null defaults. Existing callers in tests and production code pass only the original arguments. EloquentBarInventoryRepository::save() rewritten to upsert handles null quantity columns correctly (mapStockLevel/mapParLevel return null for null DB values). No working read or write starts failing.
- **Identifiers**: Session IDs, ingredient IDs, and bar IDs are integers from route parameters or database auto-increment. barPath() in useInventoryOps.ts uses state.bar.id (integer). No string-delimited identifiers are constructed from user input. No ambiguity risk.
- **Parity**: closeSession writes stock levels via putIngredient (same path as batch-store); logWaste deducts via deductStock then saves via the same barInventoryRepository.save(). Both paths enforce StockLevel validation (quantity >= 0). Same data rules apply.
- **Callers**: No functions removed or reshaped in a breaking way. All extensions are additive with optional params. No dead paths created.
