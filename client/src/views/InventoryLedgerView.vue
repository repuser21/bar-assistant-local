<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import OpsDataTable from "@/components/Inventory/OpsDataTable.vue";
import OpsParBadge from "@/components/Inventory/OpsParBadge.vue";
import OpsCategoryChips from "@/components/Inventory/OpsCategoryChips.vue";
import OpsBatchPriceModal from "@/components/Inventory/OpsBatchPriceModal.vue";
import BottleFillGauge from "@/components/Inventory/BottleFillGauge.vue";
import { parStatus, type ParStatus, useInventoryOps, type InventoryItem, type SittingValue } from "@/composables/useInventoryOps";
import { useServerStorage } from "@/composables/useServerStorage";

const ops = useInventoryOps();
const priceStorage = useServerStorage<Record<number, number>>("ledger-price-overrides");
const valuation = ref<SittingValue | null>(null);
const low = ref<InventoryItem[]>([]);
const chip = ref<string | null>(null);
const selectedId = ref<number | null>(null);
const modalOpen = ref(false);
const priceOverrides = ref<Record<number, number>>({});
const search = ref("");
const viewMode = ref<"table" | "grid">("table");

onMounted(async () => {
    priceOverrides.value = await priceStorage.load() ?? {};
    await ops.run(async () => {
        valuation.value = (await ops.getValuation()).data;
        low.value = (await ops.getInventory()).data;
        await ops.loadNames();
    });
});

const rows = computed(() =>
    (valuation.value?.items ?? []).map((item) => {
        const unit = priceOverrides.value[item.ingredient_id] ?? item.unit_price.amount;
        const lowItem = low.value.find((entry) => entry.ingredient_id === item.ingredient_id);
        return {
            id: item.ingredient_id,
            name: ops.nameOf(item.ingredient_id),
            category: ops.categoryOf(item.ingredient_id),
            quantity: item.stock_level.quantity,
            units: item.stock_level.units,
            bottles: item.stock_level.bottle_count ?? 0,
            par: parStatus(lowItem),
            unit_price: unit,
            line_value: item.stock_level.quantity * unit,
            priced: item.priced,
        };
    }),
);

const categories = computed(() => [...new Set(rows.value.map((row) => row.category))].sort());

const filtered = computed(() =>
    rows.value.filter((row) => {
        if (chip.value !== null && row.category !== chip.value) return false;
        if (search.value) {
            const q = search.value.toLowerCase();
            return row.name.toLowerCase().includes(q);
        }
        return true;
    }),
);

const selected = computed(() => rows.value.find((row) => row.id === selectedId.value));

const fill = computed(() => {
    const par = low.value.find((entry) => entry.ingredient_id === selectedId.value)?.par_level;
    return par && selected.value && par.target_level > 0 ? Math.min(100, Math.round((selected.value.quantity / par.target_level) * 100)) : null;
});

const totalItems = computed(() => rows.value.length);
const totalValue = computed(() => rows.value.reduce((sum, r) => sum + r.line_value, 0).toFixed(2));
const lowCount = computed(() => rows.value.filter((r) => r.par === "low" || r.par === "critical").length);
const pricedCount = computed(() => rows.value.filter((r) => r.priced).length);

watch(priceOverrides, (v) => priceStorage.save(v), { deep: true });

function applyPrices(ids: number[], price: number) {
    for (const id of ids) {
        priceOverrides.value[id] = price;
    }
    modalOpen.value = false;
}

function closePanel() {
    selectedId.value = null;
}
</script>

<template>
    <OpsPage title="Master Cellar Ledger">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <div class="ops-kpi-grid">
            <OpsKpiCard materialIcon="inventory_2" label="Ledger Items" :value="totalItems" accent="primary">
                <div class="ldg-sub">
                    <span class="ldg-sub__item">Priced: {{ pricedCount }}</span>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="category" label="Categories" :value="categories.length" accent="secondary" />
            <OpsKpiCard materialIcon="trending_down" label="Below Par" :value="lowCount" accent="critical" />
            <OpsKpiCard materialIcon="account_balance_wallet" label="Total Value" :value="totalValue" accent="ok" />
        </div>

        <div class="ldg__toolbar">
            <div class="ldg__search-wrap">
                <span class="material-icon ldg__search-icon">search</span>
                <input
                    v-model="search"
                    type="text"
                    class="ops-input ldg__search"
                    placeholder="Search products..."
                />
            </div>
            <OpsCategoryChips v-model="chip" :categories="categories" />
            <div class="ldg__toolbar-actions">
                <div class="ldg__view-toggle">
                    <button
                        type="button"
                        class="ops-icon-btn"
                        :class="{ 'ldg__view-btn--active': viewMode === 'table' }"
                        @click="viewMode = 'table'"
                        aria-label="Table view"
                    >
                        <span class="material-icon">table_rows</span>
                    </button>
                    <button
                        type="button"
                        class="ops-icon-btn"
                        :class="{ 'ldg__view-btn--active': viewMode === 'grid' }"
                        @click="viewMode = 'grid'"
                        aria-label="Grid view"
                    >
                        <span class="material-icon">grid_view</span>
                    </button>
                </div>
                <button type="button" class="ops-button" @click="modalOpen = true">
                    <span class="material-icon" style="font-size: 1rem;">edit</span>
                    Batch price
                </button>
            </div>
        </div>

        <div class="ldg__content" :class="{ 'ldg__content--with-panel': selected }">
            <div class="ldg__main">
                <template v-if="viewMode === 'table'">
                    <OpsDataTable
                        :columns="[
                            { key: 'name', label: 'Name', sortable: true },
                            { key: 'category', label: 'Category', sortable: true },
                            { key: 'quantity', label: 'Quantity', sortable: true },
                            { key: 'units', label: 'Units' },
                            { key: 'bottles', label: 'Bottles', sortable: true },
                            { key: 'par', label: 'Par' },
                            { key: 'unit_price', label: 'Unit price', sortable: true },
                            { key: 'line_value', label: 'Line value', sortable: true },
                        ]"
                        :rows="filtered"
                        selectable
                        @select="(row) => (selectedId = row.id as number)"
                    >
                        <template #cell-par="{ row }"><OpsParBadge :status="row.par as ParStatus" /></template>
                        <template #cell-unit_price="{ row }">{{ (row.unit_price as number).toFixed(2) }}</template>
                        <template #cell-line_value="{ row }">{{ (row.line_value as number).toFixed(2) }}</template>
                    </OpsDataTable>
                </template>

                <template v-else>
                    <div class="ldg__grid">
                        <div
                            v-for="row in filtered"
                            :key="row.id"
                            class="ldg__grid-card ops-card ops-card--interactive"
                            :class="{ 'ldg__grid-card--selected': row.id === selectedId }"
                            @click="selectedId = row.id"
                        >
                            <div class="ldg__grid-card-top">
                                <span class="material-icon ldg__grid-card-icon">liquor</span>
                                <OpsParBadge :status="row.par as ParStatus" />
                            </div>
                            <h3 class="ldg__grid-card-name">{{ row.name }}</h3>
                            <div class="ldg__grid-card-stats">
                                <span>{{ row.quantity }} {{ row.units }}</span>
                                <span class="ldg__grid-card-value">{{ row.line_value.toFixed(2) }}</span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <transition name="ldg-panel">
                <div v-if="selected" class="ldg__panel ops-detail-panel">
                    <div class="ldg__panel-header">
                        <div>
                            <h2 class="ldg__panel-name">{{ selected.name }}</h2>
                            <OpsParBadge :status="selected.par as ParStatus" />
                        </div>
                        <button type="button" class="ops-icon-btn" @click="closePanel" aria-label="Close panel">
                            <span class="material-icon">close</span>
                        </button>
                    </div>

                    <div class="ldg__panel-section">
                        <span class="ops-section-label">
                            <span class="material-icon" style="font-size: 0.875rem;">local_bar</span>
                            Fill Level
                        </span>
                        <div v-if="fill !== null" class="ldg__panel-fill">
                            <BottleFillGauge :model-value="selected.quantity" :max="selected.quantity / (fill / 100)" read-only />
                        </div>
                        <span v-else class="ldg__panel-na">No par level set</span>
                    </div>

                    <div class="ops-divider"></div>

                    <div class="ldg__panel-section">
                        <span class="ops-section-label">
                            <span class="material-icon" style="font-size: 0.875rem;">paid</span>
                            Financial
                        </span>
                        <div class="ops-stat-row">
                            <span class="ops-stat-label">Unit Price</span>
                            <span class="ops-stat-value">{{ selected.unit_price.toFixed(2) }}</span>
                        </div>
                        <div class="ops-stat-row">
                            <span class="ops-stat-label">Quantity</span>
                            <span class="ops-stat-value">{{ selected.quantity }} {{ selected.units }}</span>
                        </div>
                        <div class="ops-stat-row">
                            <span class="ops-stat-label">Bottles</span>
                            <span class="ops-stat-value">{{ selected.bottles }}</span>
                        </div>
                        <div class="ops-stat-row">
                            <span class="ops-stat-label">Line Value</span>
                            <span class="ops-stat-value" style="font-weight: 700;">{{ selected.line_value.toFixed(2) }}</span>
                        </div>
                        <div v-if="!selected.priced" class="ldg__unpriced-notice">
                            <span class="material-icon">info</span>
                            This item has no price set
                        </div>
                    </div>

                    <div class="ops-divider"></div>

                    <div class="ldg__panel-actions">
                        <button type="button" class="ops-button" @click="modalOpen = true">
                            <span class="material-icon" style="font-size: 1rem;">edit</span> Set Price
                        </button>
                        <button type="button" class="ops-button ops-button--secondary">
                            <span class="material-icon" style="font-size: 1rem;">history</span> History
                        </button>
                    </div>
                </div>
            </transition>
        </div>

        <OpsBatchPriceModal :open="modalOpen" :options="rows.map((row) => ({ id: row.id, name: row.name }))" @close="modalOpen = false" @apply="applyPrices" />
    </OpsPage>
</template>

<style scoped>
.ldg__toolbar {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
    flex-wrap: wrap;
}

.ldg__search-wrap {
    position: relative;
    flex: 1;
    min-width: 200px;
    max-width: 320px;
}

.ldg__search-icon {
    position: absolute;
    left: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    font-size: 1.125rem;
    color: var(--ops-text-muted);
    pointer-events: none;
}

.ldg__search {
    padding-left: 2.5rem !important;
}

.ldg__toolbar-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-left: auto;
}

.ldg__view-toggle {
    display: flex;
    gap: 0.25rem;
    padding: 0.125rem;
    background: var(--ops-surface-container);
    border-radius: var(--ops-radius-md);
}

.ldg__view-btn--active {
    background: linear-gradient(135deg, var(--ops-primary), var(--ops-primary-container)) !important;
    color: var(--ops-on-primary) !important;
    border-color: var(--ops-primary-container) !important;
}

.dark-theme .ldg__view-btn--active {
    color: var(--ops-primary) !important;
}

.ldg__content {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: 1fr;
    transition: grid-template-columns 0.3s ease;
}

.ldg__content--with-panel {
    grid-template-columns: 1fr 360px;
}

@media (max-width: 1023px) {
    .ldg__content--with-panel {
        grid-template-columns: 1fr;
    }
}

.ldg__grid {
    display: grid;
    gap: 0.75rem;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
}

.ldg__grid-card {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    cursor: pointer;
    transition: box-shadow 0.2s ease, transform 0.15s ease;
    position: relative;
    overflow: hidden;
}
.ldg__grid-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container), transparent);
    opacity: 0;
    transition: opacity 0.3s ease;
}
.ldg__grid-card:hover {
    box-shadow: var(--ops-shadow-elevated);
    transform: translateY(-1px);
}
.ldg__grid-card:hover::before {
    opacity: 1;
}

.ldg__grid-card--selected {
    border-color: var(--ops-primary);
    box-shadow: 0 0 0 2px var(--ops-primary-tint);
}

.ldg__grid-card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.ldg__grid-card-icon {
    font-size: 1.5rem;
    color: var(--ops-primary);
}

.ldg__grid-card-name {
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--ops-text);
    margin: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.ldg__grid-card-stats {
    display: flex;
    justify-content: space-between;
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
}

.ldg__grid-card-value {
    font-weight: 700;
    color: var(--ops-text);
}

.ldg__panel {
    position: sticky;
    top: 1rem;
    max-height: calc(100vh - 2rem);
    overflow-y: auto;
    overflow-x: hidden;
}
.ldg__panel::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container), transparent);
    opacity: 1;
    z-index: 1;
}

.ldg__panel-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 1rem;
}

.ldg__panel-name {
    font-family: var(--ops-font-heading);
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--ops-text);
    margin: 0 0 0.375rem;
}

.ldg__panel-section {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.ldg__panel-section .ops-section-label {
    display: flex;
    align-items: center;
    gap: 0.375rem;
}

.ldg__panel-fill {
    padding: 0.5rem 0;
}

.ldg__panel-na {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    color: var(--ops-text-muted);
}

.ldg__unpriced-notice {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.5rem 0.75rem;
    background: var(--ops-low-container);
    color: var(--ops-low);
    border-radius: var(--ops-radius-md);
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    font-weight: 600;
    margin-top: 0.25rem;
}

.ldg__unpriced-notice .material-icon {
    font-size: 1rem;
}

.ldg__panel-actions {
    display: flex;
    gap: 0.5rem;
}

.ldg__panel-actions .ops-button {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    flex: 1;
    justify-content: center;
}

.ldg-sub {
    margin-top: 0.375rem;
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    color: var(--ops-text-muted);
}

.ldg-sub__item {
    font-variant-numeric: tabular-nums;
}

.ldg-panel-enter-active,
.ldg-panel-leave-active {
    transition: opacity 0.2s ease, transform 0.2s ease;
}

.ldg-panel-enter-from,
.ldg-panel-leave-to {
    opacity: 0;
    transform: translateX(1rem);
}
</style>
