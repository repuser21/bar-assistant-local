<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import OpsDataTable from "@/components/Inventory/OpsDataTable.vue";
import { useInventoryOps, type Cogs, type PourCost } from "@/composables/useInventoryOps";

const ops = useInventoryOps();
const analytics = ref<PourCost | null>(null);
const cogs = ref<Cogs | null>(null);
const period = ref<"mtd" | "prior" | "90d">("mtd");

onMounted(async () => {
    await ops.run(async () => {
        analytics.value = (await ops.getPourCost()).data;
        const closed = (await ops.listSessions()).data.find((session) => session.status === "closed");
        cogs.value = closed ? (await ops.getCogs(closed.id)).data : null;
    });
});

function periodLabel(): string {
    if (period.value === "mtd") return "Month to Date";
    if (period.value === "prior") return "Prior Cycle";
    return "Trailing 90 Days";
}

function exportCsv(): void {
    const lines = ["Category,Cost,Revenue,Pour Cost %,Margin %"];
    for (const r of rows.value) {
        lines.push(`${r.category},${r.cost},${r.revenue},${r.pourCost},${r.margin}`);
    }
    if (cogsRows.value.length) {
        lines.push("", "COGS Ingredient,Category,Usage,Unit Cost,Total Cost");
        for (const c of cogsRows.value) {
            lines.push(`${c.name},${c.category},${c.usage},${c.unitCost},${c.totalCost}`);
        }
    }
    const blob = new Blob([lines.join("\n")], { type: "text/csv" });
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = `pour-cost-${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
    URL.revokeObjectURL(a.href);
}

const rows = computed(() =>
    (analytics.value?.categories ?? []).map((category) => ({
        id: category.category,
        category: category.category,
        cost: category.cost.formatted,
        revenue: category.revenue?.formatted ?? "n/a",
        pourCost: `${category.pour_cost_percent.toFixed(1)}%`,
        margin: category.revenue ? `${(100 - category.pour_cost_percent).toFixed(1)}%` : "n/a",
        marginVal: category.revenue ? 100 - category.pour_cost_percent : null,
    })),
);

const cogsRows = computed(() =>
    (cogs.value?.items ?? []).map((item) => ({
        id: item.ingredient_id,
        name: ops.nameOf(item.ingredient_id) ?? `#${item.ingredient_id}`,
        category: item.category,
        usage: `${item.usage_quantity} ${item.units}`,
        unitCost: item.unit_cost.formatted,
        totalCost: item.total_cost.formatted,
    })),
);

const totalRevenue = computed(() => {
    const cats = analytics.value?.categories ?? [];
    const sum = cats.reduce((s, c) => s + (c.revenue?.amount ?? 0), 0);
    return sum > 0 ? `${sum.toFixed(0)}` : "n/a";
});

const totalCost = computed(() => {
    const cats = analytics.value?.categories ?? [];
    const sum = cats.reduce((s, c) => s + c.cost.amount, 0);
    return sum > 0 ? `${sum.toFixed(0)}` : "n/a";
});

const depletionData = computed(() => {
    const cats = analytics.value?.categories ?? [];
    if (!cats.length) return [];
    const max = Math.max(...cats.map((c) => c.cost.amount));
    const colors = ["#7A2E54", "#C59B27", "#237A57", "#3B82F6", "#E6C887", "#A62639", "#4CAF7A", "#6366F1"];
    return cats.map((c, i) => ({
        label: c.category,
        value: c.cost.amount,
        pct: max > 0 ? Math.round((c.cost.amount / max) * 100) : 0,
        color: colors[i % colors.length],
        formatted: c.cost.formatted,
    }));
});
</script>

<template>
    <OpsPage title="Pour Cost & COGS Analytics">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <!-- Period Selector -->
        <div class="pc-period">
            <button
                v-for="p in ([
                    { key: 'mtd', label: 'MTD' },
                    { key: 'prior', label: 'Prior Cycle' },
                    { key: '90d', label: 'Trailing 90D' },
                ] as const)"
                :key="p.key"
                class="ops-chip"
                :class="{ 'ops-chip--active': period === p.key }"
                @click="period = p.key"
            >
                {{ p.label }}
            </button>
            <span class="pc-period-note">Showing: {{ periodLabel() }} (all inventory data)</span>
            <button class="ops-chip pc-export-btn" @click="exportCsv">
                <span class="material-icon" style="font-size:16px;margin-right:4px">download</span>
                Export CSV
            </button>
        </div>

        <div class="ops-kpi-grid">
            <OpsKpiCard materialIcon="analytics" label="Blended Pour Cost" :value="`${analytics?.blended_pour_cost_percent?.toFixed(1) ?? '0'}%`" accent="primary">
                <div class="pc-kpi-sub">
                    <div class="pc-kpi-sub__item">
                        <span class="pc-kpi-sub__label">Target</span>
                        <span class="pc-kpi-sub__value">&lt; 25%</span>
                    </div>
                    <div class="pc-kpi-sub__item">
                        <span class="pc-kpi-sub__label">Status</span>
                        <span class="pc-kpi-sub__value" :class="{ 'pc-kpi-sub__value--ok': (analytics?.blended_pour_cost_percent ?? 0) < 25, 'pc-kpi-sub__value--alert': (analytics?.blended_pour_cost_percent ?? 0) >= 25 }">
                            {{ (analytics?.blended_pour_cost_percent ?? 0) < 25 ? 'On Target' : 'Above Target' }}
                        </span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="payments" label="Total COGS" :value="cogs?.total_cogs.formatted ?? 'n/a'" accent="secondary">
                <div class="pc-kpi-sub">
                    <div class="pc-kpi-sub__item">
                        <span class="pc-kpi-sub__label">Items</span>
                        <span class="pc-kpi-sub__value">{{ cogs?.items.length ?? 0 }}</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="receipt_long" label="Revenue" :value="totalRevenue" accent="ok">
                <div class="pc-kpi-sub">
                    <div class="pc-kpi-sub__item">
                        <span class="pc-kpi-sub__label">Cost</span>
                        <span class="pc-kpi-sub__value">{{ totalCost }}</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="category" label="Categories" :value="analytics?.categories.length ?? 0" accent="primary">
                <div class="pc-kpi-sub">
                    <div class="pc-kpi-sub__item">
                        <span class="pc-kpi-sub__label">Period</span>
                        <span class="pc-kpi-sub__value">{{ period === 'mtd' ? 'Month to Date' : period === 'prior' ? 'Prior Cycle' : 'Trailing 90D' }}</span>
                    </div>
                </div>
            </OpsKpiCard>
        </div>

        <!-- Margin Profiling -->
        <section class="pc-section">
            <div class="pc-section__header">
                <h2 class="pc-section__title">
                    <span class="material-icon">bar_chart</span>
                    Margin Profiling by Category
                </h2>
                <span class="pc-section__meta">{{ rows.length }} categories</span>
            </div>
            <OpsDataTable
                :columns="[
                    { key: 'category', label: 'Category', sortable: true },
                    { key: 'cost', label: 'Cost' },
                    { key: 'revenue', label: 'Revenue' },
                    { key: 'pourCost', label: 'Pour Cost', sortable: true },
                    { key: 'margin', label: 'Margin', sortable: true },
                ]"
                :rows="rows"
            >
                <template #cell-margin="{ row }">
                    <span class="pc-margin" :class="marginClass(row.margin)">{{ row.margin }}</span>
                </template>
                <template #cell-pourCost="{ row }">
                    <span class="pc-pour-cost" :class="pourCostClass(row.pourCost)">{{ row.pourCost }}</span>
                </template>
            </OpsDataTable>
        </section>

        <!-- Depletion Trend -->
        <section class="pc-section">
            <div class="pc-section__header">
                <h2 class="pc-section__title">
                    <span class="material-icon">trending_down</span>
                    Depletion by Category
                </h2>
            </div>
            <div class="pc-depletion">
                <div v-for="item in depletionData" :key="item.label" class="pc-depletion__row">
                    <span class="pc-depletion__label">{{ item.label }}</span>
                    <div class="pc-depletion__bar-wrap">
                        <div class="pc-depletion__bar" :style="{ width: item.pct + '%', background: item.color }" />
                    </div>
                    <span class="pc-depletion__value">{{ item.formatted }}</span>
                </div>
                <div v-if="ops.loading.value" class="pc-empty-state">
                    <span class="material-icon">hourglass_empty</span>
                    <span>Loading depletion data…</span>
                </div>
                <div v-else-if="!depletionData.length" class="pc-empty-state">
                    <span class="material-icon">info</span>
                    <span>No depletion data available for this period.</span>
                </div>
            </div>
        </section>

        <!-- COGS Summary -->
        <section class="pc-section">
            <div class="pc-section__header">
                <h2 class="pc-section__title">
                    <span class="material-icon">account_balance</span>
                    COGS Summary
                </h2>
                <span class="pc-section__meta">latest closed session</span>
            </div>

            <div v-if="ops.loading.value" class="pc-empty-state ops-card">
                <span class="material-icon">hourglass_empty</span>
                <span>Loading COGS data…</span>
            </div>
            <div v-else-if="!cogs" class="pc-empty-state ops-card">
                <span class="material-icon">assignment</span>
                <span>Close a counting session to see COGS breakdown.</span>
            </div>

            <template v-else>
                <div class="pc-cogs-total ops-card">
                    <span class="pc-cogs-label">Total COGS</span>
                    <span class="pc-cogs-value ops-mono">{{ cogs.total_cogs.formatted }}</span>
                    <span class="pc-cogs-sub">across {{ cogs.items.length }} ingredients</span>
                </div>

                <OpsDataTable
                    :columns="[
                        { key: 'name', label: 'Ingredient', sortable: true },
                        { key: 'category', label: 'Category', sortable: true },
                        { key: 'usage', label: 'Usage' },
                        { key: 'unitCost', label: 'Unit Cost', sortable: true },
                        { key: 'totalCost', label: 'Total Cost', sortable: true },
                    ]"
                    :rows="cogsRows"
                    :page-size="10"
                />
            </template>
        </section>

        <!-- Loss Prevention -->
        <section class="pc-section">
            <div class="pc-section__header">
                <h2 class="pc-section__title">
                    <span class="material-icon">shield</span>
                    Loss Prevention
                </h2>
            </div>
            <div class="pc-loss-grid">
                <div class="ops-card pc-loss-card">
                    <span class="material-icon pc-loss-card__icon">warning</span>
                    <span class="pc-loss-card__label">High Variance Items</span>
                    <span class="pc-loss-card__value">{{ cogs?.items.filter(i => Math.abs(i.total_cost.amount) > 50).length ?? 0 }}</span>
                </div>
                <div class="ops-card pc-loss-card">
                    <span class="material-icon pc-loss-card__icon pc-loss-card__icon--ok">verified</span>
                    <span class="pc-loss-card__label">Controlled Items</span>
                    <span class="pc-loss-card__value">{{ cogs?.items.filter(i => Math.abs(i.total_cost.amount) <= 50).length ?? 0 }}</span>
                </div>
            </div>
        </section>
    </OpsPage>
</template>

<script lang="ts">
function marginClass(margin: string): string {
    if (margin === "n/a") return "";
    const val = parseFloat(margin);
    if (val >= 70) return "pc-margin--high";
    if (val >= 50) return "pc-margin--mid";
    return "pc-margin--low";
}

function pourCostClass(pc: string): string {
    const val = parseFloat(pc);
    if (val <= 20) return "pc-pour-cost--ok";
    if (val <= 30) return "pc-pour-cost--mid";
    return "pc-pour-cost--high";
}
</script>

<style scoped>
.pc-period {
    display: flex;
    gap: 0.5rem;
    margin-bottom: calc(var(--ops-gutter) * 1.5);
    flex-wrap: wrap;
}

.pc-kpi-sub {
    display: flex;
    gap: 1rem;
    padding-top: 0.625rem;
    margin-top: 0.625rem;
    border-top: 1px solid var(--ops-border);
}
.pc-kpi-sub__item {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}
.pc-kpi-sub__label {
    font-family: var(--ops-font-data);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
}
.pc-kpi-sub__value {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}
.pc-kpi-sub__value--ok { color: var(--ops-ok); }
.pc-kpi-sub__value--alert { color: var(--ops-critical); }

.pc-section {
    margin-bottom: calc(var(--ops-gutter) * 2);
}
.pc-section__header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--ops-secondary), rgba(197,160,39,0.3), transparent) 1;
}
.pc-section__title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0 !important;
}
.pc-section__title .material-icon {
    font-size: 1.25rem;
    color: var(--ops-primary);
}
.pc-section__meta {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--ops-text-muted);
}

.pc-margin {
    font-family: var(--ops-font-data);
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    padding: 0.125rem 0.5rem;
    border-radius: var(--ops-radius-full);
}
.pc-margin--high { background: rgba(35, 122, 87, 0.12); color: var(--ops-ok); border: 1px solid rgba(35, 122, 87, 0.18); }
.pc-margin--mid { background: rgba(199, 138, 0, 0.12); color: var(--ops-low); border: 1px solid rgba(199, 138, 0, 0.18); }
.pc-margin--low { background: rgba(166, 38, 57, 0.12); color: var(--ops-critical); border: 1px solid rgba(166, 38, 57, 0.18); }

.pc-pour-cost {
    font-family: var(--ops-font-data);
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    padding: 0.125rem 0.5rem;
    border-radius: var(--ops-radius-full);
}
.pc-pour-cost--ok { background: rgba(35, 122, 87, 0.12); color: var(--ops-ok); border: 1px solid rgba(35, 122, 87, 0.18); }
.pc-pour-cost--mid { background: rgba(199, 138, 0, 0.12); color: var(--ops-low); border: 1px solid rgba(199, 138, 0, 0.18); }
.pc-pour-cost--high { background: rgba(166, 38, 57, 0.12); color: var(--ops-critical); border: 1px solid rgba(166, 38, 57, 0.18); }

/* Depletion chart */
.pc-depletion {
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1.25rem;
    box-shadow: var(--ops-shadow-pearl);
    position: relative;
    overflow: hidden;
}
.pc-depletion::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container), transparent);
    opacity: 1;
}
.pc-depletion__row {
    display: grid;
    grid-template-columns: 100px 1fr 80px;
    align-items: center;
    gap: 0.75rem;
    padding: 0.5rem 0;
    border-bottom: 1px solid var(--ops-border);
}
.pc-depletion__row:last-child {
    border-bottom: none;
}
.pc-depletion__label {
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
    text-transform: capitalize;
}
.pc-depletion__bar-wrap {
    height: 0.5rem;
    background: var(--ops-surface-container-lowest);
    border-radius: var(--ops-radius-full);
    overflow: hidden;
}
.pc-depletion__bar {
    height: 100%;
    border-radius: var(--ops-radius-full);
    transition: width 0.6s ease;
    box-shadow: var(--ops-shadow-pearl);
}
.pc-depletion__value {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
    text-align: right;
    font-variant-numeric: tabular-nums;
}

@media (max-width: 600px) {
    .pc-depletion__row {
        grid-template-columns: 80px 1fr 60px;
    }
}

/* Empty state */
.pc-empty-state {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 1rem 1.25rem;
    background: var(--ops-primary-tint);
    border-radius: var(--ops-radius-lg);
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    color: var(--ops-text-muted);
}
.pc-empty-state .material-icon {
    color: var(--ops-primary);
    font-size: 1.25rem;
}

/* COGS total */
.pc-cogs-total {
    display: flex;
    align-items: baseline;
    gap: 0.75rem;
    padding: 1rem 1.25rem;
    margin-bottom: 1rem;
    position: relative;
    overflow: hidden;
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-lg);
    box-shadow: var(--ops-shadow-pearl);
}
.pc-cogs-total::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-secondary), var(--ops-primary), transparent);
    opacity: 1;
}
.pc-cogs-label {
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.pc-cogs-value {
    font-family: var(--ops-font-data);
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}
.pc-cogs-sub {
    font-family: var(--ops-font-body);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
}

/* Loss prevention */
.pc-loss-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--ops-gutter);
}
.pc-loss-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 0.5rem;
    padding: 1.5rem;
    transition: box-shadow 0.2s ease, transform 0.15s ease;
    position: relative;
    overflow: hidden;
}
.pc-loss-card::before {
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
.pc-loss-card:hover {
    box-shadow: var(--ops-shadow-elevated);
    transform: translateY(-1px);
}
.pc-loss-card:hover::before {
    opacity: 1;
}
.pc-loss-card__icon {
    font-size: 2rem;
    color: var(--ops-low);
}
.pc-loss-card__icon--ok {
    color: var(--ops-ok);
}
.pc-loss-card__label {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--ops-text-muted);
}
.pc-loss-card__value {
    font-family: var(--ops-font-data);
    font-size: 1.75rem;
    font-weight: 700;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}
.pc-period-note {
    font-family: var(--ops-font-body);
    font-size: 0.8rem;
    color: var(--ops-text-muted);
    align-self: center;
    margin-left: 0.5rem;
}
.pc-export-btn {
    margin-left: auto;
    display: inline-flex;
    align-items: center;
    cursor: pointer;
    font-family: var(--ops-font-body);
    font-size: 0.8rem;
    font-weight: 600;
    background: var(--ops-primary);
    color: #fff;
    border: none;
    border-radius: 999px;
    padding: 0.35rem 1rem;
    transition: background 0.2s ease, box-shadow 0.2s ease;
}
.pc-export-btn:hover {
    background: var(--ops-primary-dark);
    box-shadow: var(--ops-shadow-elevated);
}
</style>
