<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import OpsDataTable from "@/components/Inventory/OpsDataTable.vue";
import { useInventoryOps, type InventoryItem, type SittingValue } from "@/composables/useInventoryOps";

const ops = useInventoryOps();
const valuation = ref<SittingValue | null>(null);
const low = ref<InventoryItem[]>([]);

onMounted(async () => {
    await ops.run(async () => {
        valuation.value = (await ops.getValuation()).data;
        low.value = (await ops.getInventory()).data;
        await ops.loadNames();
    });
});

const total = computed(() => valuation.value?.items.length ?? 0);
const readiness = computed(() => (total.value === 0 ? 100 : Math.round(((total.value - low.value.length) / total.value) * 100)));
const totalBottles = computed(() => valuation.value?.total_bottles ?? 0);
const totalValue = computed(() => valuation.value?.total_value.formatted ?? "-");
const currency = computed(() => valuation.value?.total_value.currency ?? "USD");
const lowItems = computed(() => low.value.length);

const rows = computed(() =>
    (valuation.value?.items ?? []).map((item) => ({
        id: item.ingredient_id,
        name: ops.nameOf(item.ingredient_id),
        quantity: item.stock_level.quantity,
        units: item.stock_level.units,
        bottles: item.stock_level.bottle_count ?? 0,
        unitPrice: item.unit_price.amount.toFixed(2),
        lineValue: item.line_value.amount.toFixed(2),
        lineFormatted: item.line_value.formatted,
        priced: item.priced,
    })),
);

const categoryData = computed(() => {
    const totals: Record<string, { amount: number; count: number }> = {};
    const grandTotal = (valuation.value?.items ?? []).reduce((s, i) => s + i.line_value.amount, 0);
    for (const item of valuation.value?.items ?? []) {
        const cat = ops.categoryOf(item.ingredient_id);
        if (!totals[cat]) totals[cat] = { amount: 0, count: 0 };
        totals[cat].amount += item.line_value.amount;
        totals[cat].count += 1;
    }
    const all = Object.entries(totals).map(([k, v]) => ({ category: k, amount: v.amount, count: v.count }));
    all.sort((a, b) => b.amount - a.amount);
    const max = all[0]?.amount ?? 1;
    return all.map((c, i) => ({
        ...c,
        pct: Math.round((c.amount / max) * 100),
        pctOfTotal: grandTotal > 0 ? ((c.amount / grandTotal) * 100).toFixed(1) : "0",
        color: catColors[i % catColors.length],
    }));
});

const catColors = ["#7A2E54", "#C59B27", "#237A57", "#3B82F6", "#E6C887", "#A62639", "#4CAF7A", "#6366F1"];

const valuedTotal = computed(() => {
    const sum = (valuation.value?.items ?? []).reduce((s, i) => s + i.line_value.amount, 0);
    return sum.toFixed(2);
});

const avgBottleValue = computed(() => {
    if (totalBottles.value === 0) return "0.00";
    const sum = (valuation.value?.items ?? []).reduce((s, i) => s + i.line_value.amount, 0);
    return (sum / totalBottles.value).toFixed(2);
});

const pricedCount = computed(() => (valuation.value?.items ?? []).filter((i) => i.priced).length);
const unpricedCount = computed(() => total.value - pricedCount.value);
</script>

<template>
    <OpsPage title="Master Cellar Inventory & Asset Valuation">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <div class="val-kpi-row">
            <OpsKpiCard materialIcon="diamond" label="Total Sitting Value" :value="totalValue" accent="secondary">
                <div class="val-sub-metrics">
                    <div class="val-sub-metric">
                        <span class="val-sub-metric__label">Avg / Bottle</span>
                        <span class="val-sub-metric__value">{{ currency }} {{ avgBottleValue }}</span>
                    </div>
                    <div class="val-sub-metric">
                        <span class="val-sub-metric__label">SKUs Tracked</span>
                        <span class="val-sub-metric__value">{{ total }}</span>
                    </div>
                </div>
            </OpsKpiCard>

            <OpsKpiCard materialIcon="liquor" label="Total Bottles" :value="totalBottles" accent="primary">
                <div class="val-sub-metrics">
                    <div class="val-sub-metric">
                        <span class="val-sub-metric__label">Priced</span>
                        <span class="val-sub-metric__value">{{ pricedCount }}</span>
                    </div>
                    <div class="val-sub-metric">
                        <span class="val-sub-metric__label">Unpriced</span>
                        <span class="val-sub-metric__value">{{ unpricedCount }}</span>
                    </div>
                </div>
            </OpsKpiCard>

            <OpsKpiCard materialIcon="speed" label="Par Readiness" :value="`${readiness}%`" :accent="readiness >= 80 ? 'ok' : readiness >= 50 ? 'low' : 'critical'" :progress="readiness">
                <div class="val-sub-metrics">
                    <div class="val-sub-metric">
                        <span class="val-sub-metric__label">Compliant</span>
                        <span class="val-sub-metric__value">{{ total - lowItems }}</span>
                    </div>
                    <div class="val-sub-metric">
                        <span class="val-sub-metric__label">Below Par</span>
                        <span class="val-sub-metric__value val-sub-metric__value--alert">{{ lowItems }}</span>
                    </div>
                </div>
            </OpsKpiCard>

            <OpsKpiCard materialIcon="warning" label="Below Par Items" :value="lowItems" accent="critical">
                <div class="val-sub-metrics">
                    <div class="val-sub-metric">
                        <span class="val-sub-metric__label">Status</span>
                        <span class="val-sub-metric__value" :class="{ 'val-sub-metric__value--alert': lowItems > 0 }">
                            {{ lowItems > 0 ? 'Needs attention' : 'All stocked' }}
                        </span>
                    </div>
                </div>
            </OpsKpiCard>

            <OpsKpiCard materialIcon="category" label="Spirit Classes" :value="categoryData.length" accent="primary">
                <div class="val-sub-metrics">
                    <div class="val-sub-metric">
                        <span class="val-sub-metric__label">Top Class</span>
                        <span class="val-sub-metric__value">{{ categoryData[0]?.category ?? '—' }}</span>
                    </div>
                </div>
            </OpsKpiCard>
        </div>

        <section class="val-section">
            <div class="val-section__header">
                <h2 class="val-section__title">
                    <span class="material-icon">account_balance</span>
                    Portfolio Capital by Spirit Class
                </h2>
                <span class="val-section__meta">{{ currency }}</span>
            </div>
            <div class="val-capital-grid">
                <div v-for="cat in categoryData" :key="cat.category" class="val-capital-item">
                    <div class="val-capital-item__header">
                        <div class="val-capital-item__label-wrap">
                            <span class="val-capital-item__dot" :style="{ background: cat.color }"></span>
                            <span class="val-capital-item__label">{{ cat.category }}</span>
                        </div>
                        <span class="val-capital-item__pct">{{ cat.pctOfTotal }}%</span>
                    </div>
                    <div class="val-capital-item__bar">
                        <div class="val-capital-item__bar-fill" :style="{ width: cat.pct + '%', background: cat.color }" />
                    </div>
                    <div class="val-capital-item__footer">
                        <span class="val-capital-item__value">{{ cat.amount.toFixed(2) }}</span>
                        <span class="val-capital-item__count">{{ cat.count }} items</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="val-section">
            <div class="val-section__header">
                <h2 class="val-section__title">
                    <span class="material-icon">table_chart</span>
                    Actuarial Asset Ledger
                </h2>
                <span class="val-section__meta">{{ total }} items</span>
            </div>
            <OpsDataTable
                :columns="[
                    { key: 'name', label: 'Ingredient', sortable: true },
                    { key: 'quantity', label: 'Qty', sortable: true },
                    { key: 'units', label: 'Units' },
                    { key: 'bottles', label: 'Bottles', sortable: true },
                    { key: 'unitPrice', label: 'Unit Price', sortable: true },
                    { key: 'lineValue', label: 'Line Value', sortable: true },
                    { key: 'status', label: 'Status' },
                ]"
                :rows="rows"
                :page-size="10"
            >
                <template #cell-lineValue="{ row }">
                    <span class="val-line-value">{{ row.lineFormatted }}</span>
                </template>
                <template #cell-status="{ row }">
                    <span v-if="row.priced" class="ops-badge ops-badge--ok">Priced</span>
                    <span v-else class="ops-badge ops-badge--low">Unpriced</span>
                </template>
            </OpsDataTable>
        </section>
    </OpsPage>
</template>

<style scoped>
.val-kpi-row {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: repeat(5, 1fr);
    margin-bottom: calc(var(--ops-gutter) * 2);
}

@media (max-width: 1279px) {
    .val-kpi-row {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 767px) {
    .val-kpi-row {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 400px) {
    .val-kpi-row {
        grid-template-columns: 1fr;
    }
}

.val-sub-metrics {
    display: flex;
    gap: 1rem;
    padding-top: 0.625rem;
    margin-top: 0.625rem;
    border-top: 1px solid var(--ops-border);
}

.val-sub-metric {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}

.val-sub-metric__label {
    font-family: var(--ops-font-data);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
}

.val-sub-metric__value {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}

.val-sub-metric__value--alert {
    color: var(--ops-critical);
}

.val-section {
    margin-bottom: calc(var(--ops-gutter) * 2);
}

.val-section__header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--ops-secondary), rgba(197,160,39,0.3), transparent) 1;
}

.val-section__title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0 !important;
}

.val-section__title .material-icon {
    font-size: 1.25rem;
    color: var(--ops-primary);
}

.val-section__meta {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--ops-text-muted);
}

.val-capital-grid {
    display: grid;
    gap: 0.75rem;
    grid-template-columns: 1fr;
}

@media (min-width: 640px) {
    .val-capital-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (min-width: 1024px) {
    .val-capital-grid { grid-template-columns: repeat(3, 1fr); }
}

@media (min-width: 1280px) {
    .val-capital-grid { grid-template-columns: repeat(4, 1fr); }
}

.val-capital-item {
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1rem 1.25rem;
    box-shadow: var(--ops-shadow-pearl);
    transition: box-shadow 0.2s ease, transform 0.15s ease;
    position: relative;
    overflow: hidden;
}
.val-capital-item::before {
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

.val-capital-item:hover {
    box-shadow: var(--ops-shadow-elevated);
    transform: translateY(-1px);
}
.val-capital-item:hover::before {
    opacity: 1;
}

.val-capital-item__header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.val-capital-item__label-wrap {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.val-capital-item__dot {
    width: 0.5rem;
    height: 0.5rem;
    border-radius: var(--ops-radius-full);
    flex-shrink: 0;
}

.val-capital-item__label {
    font-family: var(--ops-font-body);
    font-weight: 600;
    font-size: 0.9375rem;
    color: var(--ops-text);
}

.val-capital-item__pct {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--ops-text-muted);
    font-variant-numeric: tabular-nums;
}

.val-capital-item__bar {
    height: 0.375rem;
    border-radius: var(--ops-radius-full);
    background: var(--ops-surface-container-lowest);
    overflow: hidden;
    margin-bottom: 0.5rem;
}

.val-capital-item__bar-fill {
    height: 100%;
    border-radius: var(--ops-radius-full);
    transition: width 0.6s ease;
    box-shadow: 0 0 4px rgba(94, 23, 61, 0.2);
}

.val-capital-item__footer {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
}

.val-capital-item__value {
    font-family: var(--ops-font-data);
    font-weight: 700;
    font-size: 1rem;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}

.val-capital-item__count {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
}

.val-line-value {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    font-family: var(--ops-font-data);
    font-variant-numeric: tabular-nums;
}
</style>
