<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsDataTable from "@/components/Inventory/OpsDataTable.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import { useInventoryOps, type InventoryItem, type SittingValue, type Waste, type Session } from "@/composables/useInventoryOps";
import { useServerStorage } from "@/composables/useServerStorage";

type ReportTab = "variance" | "low-stock" | "dead" | "breakages";
const tabs: { key: ReportTab; label: string; icon: string }[] = [
    { key: "variance", label: "Variance", icon: "trending_up" },
    { key: "low-stock", label: "Low Stock", icon: "inventory" },
    { key: "dead", label: "Dead Inventory", icon: "block" },
    { key: "breakages", label: "Breakages", icon: "broken_image" },
];

const ops = useInventoryOps();
const posDataStorage = useServerStorage<{ ingredient_id: number; quantity: number }[]>("bartrack_pos_data");
const activeTab = ref<ReportTab>("variance");
const sessions = ref<Session[]>([]);
const lowStock = ref<InventoryItem[]>([]);
const valuation = ref<SittingValue | null>(null);
const wasteLogs = ref<Waste[]>([]);
const selectedSession = ref<number | null>(null);
const posConsumption = ref<Record<number, number>>({});

onMounted(async () => {
    await ops.run(async () => {
        await ops.loadNames();
        const [sessResult, lowResult, valResult, wasteResult, posRaw] = await Promise.all([
            ops.listSessions(),
            ops.getInventory(),
            ops.getValuation(),
            ops.listWaste(),
            posDataStorage.load(),
        ]);
        sessions.value = sessResult.data;
        lowStock.value = lowResult.data;
        valuation.value = valResult.data;
        wasteLogs.value = wasteResult.data;
        posConsumption.value = buildPosMap(posRaw);
        if (closedSessions.value.length > 0) {
            selectedSession.value = closedSessions.value[0].id;
        }
    });
});

const closedSessions = computed(() =>
    sessions.value.filter((s) => s.status === "closed").sort((a, b) => new Date(b.closed_at!).getTime() - new Date(a.closed_at!).getTime()),
);

const activeSession = computed(() => closedSessions.value.find((s) => s.id === selectedSession.value) ?? closedSessions.value[0]);

interface VarianceRow {
    id: number;
    name: string;
    opening: number;
    closing: number;
    consumed: number;
    expected: number;
    varianceQty: number;
    variancePct: number;
    varianceLabel: string;
    trend: "under" | "over" | "match";
    trendIcon: string;
    statusClass: string;
    units: string;
    barWidth: number;
    barColor: string;
}

function buildPosMap(data: { ingredient_id: number; quantity: number }[] | null): Record<number, number> {
    if (!data || !Array.isArray(data)) return {};
    const map: Record<number, number> = {};
    for (const row of data) {
        const id = Number((row as any).ingredient_id ?? (row as any).id);
        const qty = Number((row as any).quantity ?? (row as any).consumed ?? 0);
        if (id && qty) map[id] = (map[id] ?? 0) + qty;
    }
    return map;
}

const varianceRows = computed((): VarianceRow[] => {
    if (!activeSession.value) return [];
    const posData = posConsumption.value;
    const rows: VarianceRow[] = [];
    for (const item of activeSession.value.items) {
        if (!item.closing) continue;
        const openQty = item.opening.quantity;
        const closeQty = item.closing.quantity;
        const consumed = posData[item.ingredient_id] ?? 0;
        const expected = Math.max(0, openQty - consumed);
        const varianceQty = closeQty - expected;
        const variancePct = expected !== 0 ? (varianceQty / expected) * 100 : closeQty > 0 ? 100 : 0;
        const trend: "under" | "over" | "match" = varianceQty < -0.5 ? "under" : varianceQty > 0.5 ? "over" : "match";
        const trendIcon = trend === "under" ? "trending_down" : trend === "over" ? "trending_up" : "trending_flat";
        const absMax = Math.max(Math.abs(variancePct), 1);
        rows.push({
            id: item.ingredient_id,
            name: ops.nameOf(item.ingredient_id),
            opening: openQty,
            closing: closeQty,
            consumed,
            expected,
            varianceQty,
            variancePct,
            varianceLabel: `${variancePct >= 0 ? "+" : ""}${variancePct.toFixed(1)}%`,
            trend,
            trendIcon,
            statusClass: trend === "under" ? "critical" : trend === "over" ? "over" : "ok",
            units: item.opening.units ?? "ml",
            barWidth: Math.min(Math.abs(variancePct), 100),
            barColor: trend === "under" ? "var(--ops-critical)" : trend === "over" ? "var(--ops-warning, #e8a735)" : "var(--ops-ok)",
        });
    }
    rows.sort((a, b) => Math.abs(b.variancePct) - Math.abs(a.variancePct));
    return rows;
});

const trendSummary = computed(() => {
    const under = varianceRows.value.filter((r) => r.trend === "under");
    const over = varianceRows.value.filter((r) => r.trend === "over");
    const match = varianceRows.value.filter((r) => r.trend === "match");
    const worstUnder = under.length > 0 ? under.reduce((a, b) => (a.variancePct < b.variancePct ? a : b)) : null;
    const worstOver = over.length > 0 ? over.reduce((a, b) => (a.variancePct > b.variancePct ? a : b)) : null;
    return { under, over, match, worstUnder, worstOver, total: varianceRows.value.length };
});

const ingredientTrends = computed(() => {
    const posData = posConsumption.value;
    const map = new Map<number, { name: string; sessions: { date: string; variancePct: number; trend: string }[] }>();
    for (const session of closedSessions.value) {
        const date = session.closed_at?.slice(0, 10) ?? session.started_at.slice(0, 10);
        for (const item of session.items) {
            if (!item.closing) continue;
            const open = item.opening.quantity;
            const close = item.closing.quantity;
            const consumed = posData[item.ingredient_id] ?? 0;
            const expected = Math.max(0, open - consumed);
            const diff = close - expected;
            const pct = expected !== 0 ? (diff / expected) * 100 : close > 0 ? 100 : 0;
            if (!map.has(item.ingredient_id)) {
                map.set(item.ingredient_id, { name: ops.nameOf(item.ingredient_id), sessions: [] });
            }
            map.get(item.ingredient_id)!.sessions.push({
                date,
                variancePct: pct,
                trend: diff < -0.5 ? "under" : diff > 0.5 ? "over" : "match",
            });
        }
    }
    return Array.from(map.entries())
        .map(([id, data]) => ({ id, ...data }))
        .filter((item) => item.sessions.some((s) => s.trend !== "match"))
        .sort((a, b) => {
            const aMax = Math.max(...a.sessions.map((s) => Math.abs(s.variancePct)));
            const bMax = Math.max(...b.sessions.map((s) => Math.abs(s.variancePct)));
            return bMax - aMax;
        })
        .slice(0, 10);
});

const lowStockRows = computed(() =>
    lowStock.value.map((item) => ({
        id: item.ingredient_id,
        name: ops.nameOf(item.ingredient_id),
        current: item.stock_level?.quantity ?? 0,
        reorder: item.par_level?.reorder_point ?? 0,
        units: item.stock_level?.units ?? "ml",
        status: item.is_low ? "Low" : "OK",
        statusClass: item.is_low ? "critical" : "ok",
    })),
);

const deadRows = computed(() => {
    if (!valuation.value) return [];
    return valuation.value.items
        .filter((item) => item.stock_level.quantity === 0)
        .map((item) => ({
            id: item.ingredient_id,
            name: ops.nameOf(item.ingredient_id),
            quantity: 0,
            value: item.line_value.formatted,
            priced: item.priced ? "Yes" : "No",
        }));
});

const breakageRows = computed(() =>
    wasteLogs.value
        .filter((w) => w.category === "breakage")
        .map((w) => ({
            id: w.id,
            name: ops.nameOf(w.ingredient_id),
            quantity: `${w.quantity} ${w.units}`,
            date: w.created_at.slice(0, 10),
            reason: w.reason,
        })),
);

const kpiLowCount = computed(() => lowStock.value.filter((i) => i.is_low).length);
const kpiDeadCount = computed(() => deadRows.value.length);
const kpiBreakageCount = computed(() => breakageRows.value.length);
const kpiTotalReports = computed(() => 4);

function exportCsv() {
    let headers: string[] = [];
    let data: Record<string, unknown>[] = [];
    const tab = activeTab.value;

    if (tab === "variance") {
        headers = ["Ingredient", "Opening", "Closing", "Expected", "Variance %", "Trend", "Units"];
        data = varianceRows.value.map((r) => ({
            Ingredient: r.name, Opening: r.opening, Closing: r.closing,
            Expected: r.expected, "Variance %": r.variancePct.toFixed(1),
            Trend: r.trend, Units: r.units,
        }));
    } else if (tab === "low-stock") {
        headers = ["Ingredient", "Current Qty", "Units", "Reorder Point", "Status"];
        data = lowStockRows.value.map((r) => ({
            Ingredient: r.name, "Current Qty": r.current, Units: r.units,
            "Reorder Point": r.reorder, Status: r.status,
        }));
    } else if (tab === "dead") {
        headers = ["Ingredient", "Quantity", "Value", "Priced"];
        data = deadRows.value.map((r) => ({
            Ingredient: r.name, Quantity: r.quantity, Value: r.value, Priced: r.priced,
        }));
    } else {
        headers = ["Date", "Ingredient", "Qty Wasted", "Reason"];
        data = breakageRows.value.map((r) => ({
            Date: r.date, Ingredient: r.name, "Qty Wasted": r.quantity, Reason: r.reason,
        }));
    }

    if (data.length === 0) return;
    const escape = (v: unknown) => `"${String(v ?? "").replace(/"/g, '""')}"`;
    const csv = [headers.join(","), ...data.map((row) => headers.map((h) => escape(row[h])).join(","))].join("\n");
    const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `report-${tab}-${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
}

function printReport() {
    window.print();
}

const varianceColumns = [
    { key: "name", label: "Ingredient", sortable: true },
    { key: "opening", label: "Opening", sortable: true },
    { key: "closing", label: "Closing", sortable: true },
    { key: "expected", label: "Expected" },
    { key: "varianceLabel", label: "Variance", sortable: true },
    { key: "trend", label: "Trend" },
];
const lowStockColumns = [
    { key: "name", label: "Ingredient", sortable: true },
    { key: "current", label: "Current Qty", sortable: true },
    { key: "units", label: "Units" },
    { key: "reorder", label: "Reorder Point", sortable: true },
    { key: "status", label: "Status" },
];
const deadColumns = [
    { key: "name", label: "Ingredient", sortable: true },
    { key: "quantity", label: "Quantity" },
    { key: "value", label: "Value" },
    { key: "priced", label: "Priced" },
];
const breakageColumns = [
    { key: "date", label: "Date", sortable: true },
    { key: "name", label: "Ingredient", sortable: true },
    { key: "quantity", label: "Qty Wasted" },
    { key: "reason", label: "Reason" },
];
</script>

<template>
    <OpsPage title="Reports Engine">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <div class="rpt-kpi-row">
            <OpsKpiCard materialIcon="trending_down" label="Under Expectation" :value="trendSummary.under.length" accent="critical">
                <div class="rpt-kpi-sub">
                    <div class="rpt-kpi-sub__item" v-if="trendSummary.worstUnder">
                        <span class="rpt-kpi-sub__label">Worst</span>
                        <span class="rpt-kpi-sub__value rpt-kpi-sub__value--alert">{{ trendSummary.worstUnder.name }}</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="trending_up" label="Over Expectation" :value="trendSummary.over.length" accent="low">
                <div class="rpt-kpi-sub">
                    <div class="rpt-kpi-sub__item" v-if="trendSummary.worstOver">
                        <span class="rpt-kpi-sub__label">Highest</span>
                        <span class="rpt-kpi-sub__value" style="color: var(--ops-warning, #e8a735)">{{ trendSummary.worstOver.name }}</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="check_circle" label="On Track" :value="trendSummary.match.length" accent="ok">
                <div class="rpt-kpi-sub">
                    <div class="rpt-kpi-sub__item">
                        <span class="rpt-kpi-sub__label">Status</span>
                        <span class="rpt-kpi-sub__value">Within tolerance</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="broken_image" label="Breakages" :value="kpiBreakageCount" :accent="kpiBreakageCount > 0 ? 'critical' : 'ok'">
                <div class="rpt-kpi-sub">
                    <div class="rpt-kpi-sub__item">
                        <span class="rpt-kpi-sub__label">Total</span>
                        <span class="rpt-kpi-sub__value">{{ kpiBreakageCount }} logged</span>
                    </div>
                </div>
            </OpsKpiCard>
        </div>

        <div class="rpt-tabs">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                class="rpt-tab"
                :class="{ 'rpt-tab--active': activeTab === tab.key }"
                @click="activeTab = tab.key"
            >
                <span class="material-icon rpt-tab__icon">{{ tab.icon }}</span>
                {{ tab.label }}
            </button>
        </div>

        <section class="rpt-section">
            <div class="rpt-section__header">
                <h2 class="rpt-section__title">
                    <span class="material-icon">{{ tabs.find((t) => t.key === activeTab)?.icon }}</span>
                    {{ tabs.find((t) => t.key === activeTab)?.label }} Report
                </h2>
                <div class="rpt-section__actions">
                    <span class="rpt-section__meta">
                        {{ activeTab === 'variance' ? varianceRows.length :
                           activeTab === 'low-stock' ? lowStockRows.length :
                           activeTab === 'dead' ? deadRows.length :
                           breakageRows.length }} records
                    </span>
                    <button type="button" class="rpt-action-btn" title="Export CSV" @click="exportCsv">
                        <span class="material-icon">download</span>
                        Export
                    </button>
                    <button type="button" class="rpt-action-btn rpt-action-btn--secondary" title="Print report" @click="printReport">
                        <span class="material-icon">print</span>
                        Print
                    </button>
                </div>
            </div>

            <div v-if="activeTab === 'variance'">
                <div v-if="closedSessions.length > 1" class="rpt-session-picker">
                    <label class="rpt-session-picker__label">Session:</label>
                    <select v-model="selectedSession" class="rpt-session-picker__select">
                        <option v-for="s in closedSessions" :key="s.id" :value="s.id">
                            {{ s.name || `Session #${s.id}` }} — {{ s.closed_at?.slice(0, 10) }}
                        </option>
                    </select>
                </div>

                <div v-if="ops.loading.value" class="rpt-empty">
                    <span class="material-icon rpt-empty__icon">hourglass_empty</span>
                    <p>Loading variance data…</p>
                </div>
                <div v-else-if="varianceRows.length === 0" class="rpt-empty">
                    <span class="material-icon rpt-empty__icon">trending_flat</span>
                    <p>No variance data yet. Close a counting session to generate variance reports.</p>
                </div>
                <template v-else>
                    <div class="vt-cards">
                        <div v-for="row in varianceRows" :key="row.id" class="vt-card" :class="`vt-card--${row.trend}`">
                            <div class="vt-card__header">
                                <span class="vt-card__name">{{ row.name }}</span>
                                <span class="material-icon vt-card__trend-icon" :class="`vt-card__trend-icon--${row.trend}`">{{ row.trendIcon }}</span>
                            </div>
                            <div class="vt-card__metrics">
                                <div class="vt-card__metric">
                                    <span class="vt-card__metric-label">Opening</span>
                                    <span class="vt-card__metric-value">{{ row.opening.toFixed(0) }} {{ row.units }}</span>
                                </div>
                                <span class="material-icon vt-card__arrow">arrow_forward</span>
                                <div class="vt-card__metric">
                                    <span class="vt-card__metric-label">Expected</span>
                                    <span class="vt-card__metric-value">{{ row.expected.toFixed(0) }} {{ row.units }}</span>
                                </div>
                                <span class="material-icon vt-card__arrow">arrow_forward</span>
                                <div class="vt-card__metric">
                                    <span class="vt-card__metric-label">Closing</span>
                                    <span class="vt-card__metric-value vt-card__metric-value--actual">{{ row.closing.toFixed(0) }} {{ row.units }}</span>
                                </div>
                            </div>
                            <div class="vt-card__bar-wrap">
                                <div class="vt-card__bar" :style="{ width: row.barWidth + '%', background: row.barColor }"></div>
                            </div>
                            <div class="vt-card__footer">
                                <span class="vt-card__badge" :class="`vt-card__badge--${row.trend}`">
                                    <span class="material-icon">{{ row.trendIcon }}</span>
                                    {{ row.trend === 'under' ? 'Under Expectation' : row.trend === 'over' ? 'Over Expectation' : 'On Track' }}
                                </span>
                                <span class="vt-card__pct" :class="`vt-card__pct--${row.trend}`">{{ row.varianceLabel }}</span>
                            </div>
                        </div>
                    </div>

                    <div v-if="ingredientTrends.length > 0" class="vt-trend-section">
                        <h3 class="vt-trend-section__title">
                            <span class="material-icon">insights</span>
                            Cross-Session Trend Analysis
                        </h3>
                        <div class="vt-trend-list">
                            <div v-for="item in ingredientTrends" :key="item.id" class="vt-trend-row">
                                <span class="vt-trend-row__name">{{ item.name }}</span>
                                <div class="vt-trend-row__dots">
                                    <span
                                        v-for="(s, i) in item.sessions"
                                        :key="i"
                                        class="vt-trend-dot"
                                        :class="`vt-trend-dot--${s.trend}`"
                                        :title="`${s.date}: ${s.variancePct >= 0 ? '+' : ''}${s.variancePct.toFixed(1)}%`"
                                    >
                                        <span class="material-icon">{{ s.trend === 'under' ? 'arrow_downward' : s.trend === 'over' ? 'arrow_upward' : 'remove' }}</span>
                                    </span>
                                </div>
                                <span class="vt-trend-row__summary" :class="{
                                    'vt-trend-row__summary--under': item.sessions.every(s => s.trend === 'under'),
                                    'vt-trend-row__summary--over': item.sessions.every(s => s.trend === 'over'),
                                }">
                                    {{ item.sessions.every(s => s.trend === 'under') ? 'Consistent shrinkage' :
                                       item.sessions.every(s => s.trend === 'over') ? 'Consistent surplus' : 'Variable' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <div v-if="activeTab === 'low-stock'">
                <div v-if="ops.loading.value" class="rpt-empty">
                    <span class="material-icon rpt-empty__icon">hourglass_empty</span>
                    <p>Loading stock data…</p>
                </div>
                <div v-else-if="lowStockRows.length === 0" class="rpt-empty">
                    <span class="material-icon rpt-empty__icon">check_circle</span>
                    <p>All items are above reorder levels.</p>
                </div>
                <OpsDataTable v-else :columns="lowStockColumns" :rows="lowStockRows" :page-size="10">
                    <template #cell-status="{ row }">
                        <span class="ops-badge" :class="`ops-badge--${row.statusClass}`">{{ row.status }}</span>
                    </template>
                </OpsDataTable>
            </div>

            <div v-if="activeTab === 'dead'">
                <div v-if="ops.loading.value" class="rpt-empty">
                    <span class="material-icon rpt-empty__icon">hourglass_empty</span>
                    <p>Loading inventory data…</p>
                </div>
                <div v-else-if="deadRows.length === 0" class="rpt-empty">
                    <span class="material-icon rpt-empty__icon">verified</span>
                    <p>No dead inventory detected. All items have stock.</p>
                </div>
                <OpsDataTable v-else :columns="deadColumns" :rows="deadRows" :page-size="10" />
            </div>

            <div v-if="activeTab === 'breakages'">
                <div v-if="ops.loading.value" class="rpt-empty">
                    <span class="material-icon rpt-empty__icon">hourglass_empty</span>
                    <p>Loading breakage data…</p>
                </div>
                <div v-else-if="breakageRows.length === 0" class="rpt-empty">
                    <span class="material-icon rpt-empty__icon">thumb_up</span>
                    <p>No breakage incidents recorded.</p>
                </div>
                <OpsDataTable v-else :columns="breakageColumns" :rows="breakageRows" :page-size="10" />
            </div>
        </section>
    </OpsPage>
</template>

<style scoped>
.rpt-kpi-row {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: repeat(4, 1fr);
    margin-bottom: calc(var(--ops-gutter) * 2);
}
@media (max-width: 1023px) {
    .rpt-kpi-row { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 500px) {
    .rpt-kpi-row { grid-template-columns: 1fr; }
}

.rpt-kpi-sub {
    display: flex;
    gap: 1rem;
    padding-top: 0.625rem;
    margin-top: 0.625rem;
    border-top: 1px solid var(--ops-border);
}
.rpt-kpi-sub__item {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}
.rpt-kpi-sub__label {
    font-family: var(--ops-font-data);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
}
.rpt-kpi-sub__value {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}
.rpt-kpi-sub__value--alert {
    color: var(--ops-critical);
}

.rpt-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.375rem;
    margin-bottom: 1.5rem;
}
.rpt-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    border: 1px solid var(--ops-border);
    background: transparent;
    color: var(--ops-text-muted);
    border-radius: var(--ops-radius-full);
    padding: 0.4rem 1rem;
    cursor: pointer;
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 500;
    transition: all 0.15s ease;
}
.rpt-tab__icon {
    font-size: 0.875rem;
}
.rpt-tab:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
}
.rpt-tab--active {
    background: linear-gradient(135deg, var(--ops-primary), var(--ops-primary-container));
    border-color: var(--ops-primary);
    color: var(--ops-on-primary);
    box-shadow: var(--ops-shadow-elevated);
}

.rpt-section {
    margin-bottom: calc(var(--ops-gutter) * 2);
}
.rpt-section__header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--ops-secondary), rgba(197,160,39,0.3), transparent) 1;
}
.rpt-section__title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0 !important;
}
.rpt-section__title .material-icon {
    font-size: 1.25rem;
    color: var(--ops-primary);
}
.rpt-section__meta {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--ops-text-muted);
}

.rpt-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 3rem 1rem;
    text-align: center;
    color: var(--ops-text-muted);
    background: var(--ops-card);
    border: 1px dashed var(--ops-border);
    border-radius: var(--ops-radius-xl);
}
.rpt-empty__icon {
    font-size: 2.5rem;
    margin-bottom: 0.75rem;
    opacity: 0.5;
}
.rpt-empty p {
    font-family: var(--ops-font-body);
    font-size: 0.9375rem;
    margin: 0;
}

/* Session picker */
.rpt-session-picker {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1rem;
}
.rpt-session-picker__label {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
}
.rpt-session-picker__select {
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    padding: 0.375rem 0.75rem;
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius);
    background: var(--ops-card);
    color: var(--ops-text);
}

/* Variance trend cards */
.vt-cards {
    display: grid;
    gap: 0.75rem;
    grid-template-columns: 1fr;
}
.vt-card {
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1rem 1.25rem;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.vt-card--under { border-left: 3px solid var(--ops-critical); }
.vt-card--over { border-left: 3px solid var(--ops-warning, #e8a735); }
.vt-card--match { border-left: 3px solid var(--ops-ok); }
.vt-card__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.625rem;
}
.vt-card__name {
    font-family: var(--ops-font-heading);
    font-size: 0.9375rem;
    font-weight: 600;
    color: var(--ops-text);
}
.vt-card__trend-icon {
    font-size: 1.5rem;
    animation: vt-pulse 2s ease-in-out infinite;
}
.vt-card__trend-icon--under { color: var(--ops-critical); }
.vt-card__trend-icon--over { color: var(--ops-warning, #e8a735); }
.vt-card__trend-icon--match { color: var(--ops-ok); }
@keyframes vt-pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}
.vt-card__metrics {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.625rem;
}
.vt-card__metric {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
    flex: 1;
}
.vt-card__metric-label {
    font-family: var(--ops-font-data);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
}
.vt-card__metric-value {
    font-family: var(--ops-font-data);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}
.vt-card__metric-value--actual {
    font-weight: 700;
}
.vt-card__arrow {
    font-size: 0.875rem;
    color: var(--ops-text-muted);
    margin-top: 0.75rem;
}
.vt-card__bar-wrap {
    height: 4px;
    background: var(--ops-border);
    border-radius: 2px;
    margin-bottom: 0.625rem;
    overflow: hidden;
}
.vt-card__bar {
    height: 100%;
    border-radius: 2px;
    transition: width 0.6s ease;
}
.vt-card__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.vt-card__badge {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.2rem 0.625rem;
    border-radius: var(--ops-radius-full);
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.vt-card__badge .material-icon { font-size: 0.75rem; }
.vt-card__badge--under {
    background: var(--ops-critical-container);
    color: var(--ops-critical);
}
.vt-card__badge--over {
    background: var(--ops-low-container);
    color: var(--ops-low);
}
.vt-card__badge--match {
    background: var(--ops-ok-container);
    color: var(--ops-ok);
}
.vt-card__pct {
    font-family: var(--ops-font-data);
    font-size: 1.125rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
.vt-card__pct--under { color: var(--ops-critical); }
.vt-card__pct--over { color: var(--ops-warning, #e8a735); }
.vt-card__pct--match { color: var(--ops-ok); }

/* Cross-session trend section */
.vt-trend-section {
    margin-top: 2rem;
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1.25rem;
}
.vt-trend-section__title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
    font-size: 1rem;
    font-weight: 700;
    color: var(--ops-text);
    margin: 0 0 1rem !important;
}
.vt-trend-section__title .material-icon {
    color: var(--ops-primary);
    font-size: 1.125rem;
}
.vt-trend-list {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}
.vt-trend-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.5rem 0.75rem;
    border-radius: var(--ops-radius);
    background: var(--ops-surface, var(--ops-bg));
}
.vt-trend-row__name {
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
    min-width: 10rem;
}
.vt-trend-row__dots {
    display: flex;
    gap: 0.375rem;
    flex: 1;
}
.vt-trend-dot {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1.5rem;
    height: 1.5rem;
    border-radius: 50%;
}
.vt-trend-dot .material-icon { font-size: 0.75rem; }
.vt-trend-dot--under {
    background: var(--ops-critical-container);
    color: var(--ops-critical);
}
.vt-trend-dot--over {
    background: var(--ops-low-container);
    color: var(--ops-low);
}
.vt-trend-dot--match {
    background: var(--ops-ok-container);
    color: var(--ops-ok);
}
.vt-trend-row__summary {
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--ops-text-muted);
    min-width: 7rem;
    text-align: right;
}
.vt-trend-row__summary--under { color: var(--ops-critical); }
.vt-trend-row__summary--over { color: var(--ops-warning, #e8a735); }

@media (max-width: 767px) {
    .rpt-section :deep(.ops-table) {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .rpt-section :deep(table) {
        min-width: 36rem;
    }
    .rpt-tabs {
        overflow-x: auto;
        flex-wrap: nowrap;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 0.25rem;
    }
    .rpt-tab {
        white-space: nowrap;
        flex-shrink: 0;
    }
    .rpt-section__title {
        font-size: 1rem;
    }
    .vt-card__metrics {
        flex-wrap: wrap;
    }
    .vt-card__arrow { display: none; }
    .vt-trend-row {
        flex-wrap: wrap;
    }
    .vt-trend-row__name {
        min-width: unset;
        width: 100%;
    }
    .rpt-section__actions { flex-wrap: wrap; }
}

/* Action buttons */
.rpt-section__actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.rpt-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.4rem 0.85rem;
    border: 1px solid var(--ops-primary);
    border-radius: var(--ops-radius-full, 999px);
    background: var(--ops-primary);
    color: var(--ops-on-primary, #fff);
    font-family: var(--ops-font-body);
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.03em;
    cursor: pointer;
    transition: background 0.2s, box-shadow 0.2s;
}
.rpt-action-btn .material-icon { font-size: 0.875rem; }
.rpt-action-btn:hover {
    background: var(--ops-primary-dark);
    box-shadow: var(--ops-shadow-elevated);
}
.rpt-action-btn--secondary {
    background: transparent;
    color: var(--ops-primary);
}
.rpt-action-btn--secondary:hover {
    background: var(--ops-surface-container, #ffe8f3);
}

/* Print styles */
@media print {
    body * { visibility: hidden; }
    .rpt-section, .rpt-section * { visibility: visible; }
    .rpt-section { position: absolute; left: 0; top: 0; width: 100%; }
    .rpt-tabs, .rpt-section__actions, .ops-page__sidebar, nav { display: none !important; }
}
</style>
