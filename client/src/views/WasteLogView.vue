<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsDataTable from "@/components/Inventory/OpsDataTable.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import { useInventoryOps, type SittingItem, type Waste } from "@/composables/useInventoryOps";

const categories = ["spillage", "breakage", "spoilage", "overpouring", "other"];
const categoryIcons: Record<string, string> = {
    spillage: "water_drop",
    breakage: "broken_image",
    spoilage: "compost",
    overpouring: "local_bar",
    other: "more_horiz",
};
const ops = useInventoryOps();
const stocked = ref<SittingItem[]>([]);
const logs = ref<Waste[]>([]);
const ingredientId = ref<number | null>(null);
const quantity = ref(0);
const units = ref("ml");
const category = ref("spillage");
const reason = ref("");
const notes = ref("");
const dateFrom = ref("");
const dateTo = ref("");

async function refresh() {
    logs.value = (await ops.listWaste()).data;
}

onMounted(async () => {
    await ops.run(async () => {
        stocked.value = (await ops.getValuation()).data.items;
        await ops.loadNames();
        await refresh();
    });
});

const selected = computed(() => stocked.value.find((item) => item.ingredient_id === ingredientId.value));
const impact = computed(() => {
    if (!selected.value || !selected.value.priced || selected.value.stock_level.quantity === 0) {
        return null;
    }
    const perUnit = selected.value.line_value.amount / selected.value.stock_level.quantity;
    return `${(perUnit * quantity.value).toFixed(2)} ${selected.value.line_value.currency}`;
});

const totalWaste = computed(() => logs.value.length);
const todayWaste = computed(() => {
    const today = new Date().toISOString().slice(0, 10);
    return logs.value.filter((l) => l.created_at.slice(0, 10) === today).length;
});
const topCategory = computed(() => {
    const counts: Record<string, number> = {};
    logs.value.forEach((l) => { counts[l.category] = (counts[l.category] || 0) + 1; });
    return Object.entries(counts).sort((a, b) => b[1] - a[1])[0]?.[0] ?? "—";
});

function pickIngredient() {
    if (selected.value) {
        units.value = selected.value.stock_level.units;
    }
}

async function submit() {
    await ops.run(async () => {
        await ops.logWaste({
            ingredient_id: ingredientId.value,
            quantity: quantity.value,
            units: units.value,
            category: category.value,
            reason: reason.value,
            notes: notes.value || null,
        });
        reason.value = "";
        notes.value = "";
        quantity.value = 0;
        await refresh();
    });
}

async function deleteIncident(id: number) {
    await ops.run(async () => {
        await ops.deleteWaste(id);
        await refresh();
    });
}

const rows = computed(() => {
    let items = logs.value;
    if (dateFrom.value) items = items.filter((l) => l.created_at.slice(0, 10) >= dateFrom.value);
    if (dateTo.value) items = items.filter((l) => l.created_at.slice(0, 10) <= dateTo.value);
    return items.map((log) => ({
        id: log.id,
        ingredient: ops.nameOf(log.ingredient_id),
        quantity: `${log.quantity} ${log.units}`,
        category: log.category,
        reason: log.reason,
        created_at: log.created_at.slice(0, 10),
    }));
});
</script>

<template>
    <OpsPage title="Waste Log">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <div class="ops-kpi-grid">
            <OpsKpiCard materialIcon="delete_sweep" label="Total Incidents" :value="totalWaste" accent="primary">
                <div class="waste-kpi-sub">
                    <div class="waste-kpi-sub__item">
                        <span class="waste-kpi-sub__label">All Time</span>
                        <span class="waste-kpi-sub__value">{{ totalWaste }} logged</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="today" label="Today" :value="todayWaste" accent="secondary">
                <div class="waste-kpi-sub">
                    <div class="waste-kpi-sub__item">
                        <span class="waste-kpi-sub__label">Status</span>
                        <span class="waste-kpi-sub__value" :class="{ 'waste-kpi-sub__value--ok': todayWaste === 0 }">
                            {{ todayWaste === 0 ? 'Clean day' : 'Active' }}
                        </span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="leaderboard" label="Top Category" :value="topCategory" accent="low">
                <div class="waste-kpi-sub">
                    <div class="waste-kpi-sub__item">
                        <span class="waste-kpi-sub__label">Focus</span>
                        <span class="waste-kpi-sub__value">Reduce {{ topCategory }}</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="savings" label="Cost Impact" :value="impact ?? 'n/a'" accent="critical">
                <div class="waste-kpi-sub">
                    <div class="waste-kpi-sub__item">
                        <span class="waste-kpi-sub__label">Selected</span>
                        <span class="waste-kpi-sub__value">{{ selected ? ops.nameOf(selected.ingredient_id) : 'None' }}</span>
                    </div>
                </div>
            </OpsKpiCard>
        </div>

        <div class="waste-layout">
            <form class="ops-card waste-form" @submit.prevent="submit">
                <div class="waste-form__header">
                    <span class="material-icon waste-form__icon">edit_note</span>
                    <h2 class="waste-form__heading">Record Incident</h2>
                </div>

                <div class="waste-form__field">
                    <label class="ops-section-label">Ingredient</label>
                    <select v-model="ingredientId" class="ops-input" required @change="pickIngredient">
                        <option :value="null" disabled>Select an ingredient</option>
                        <option v-for="item in stocked" :key="item.ingredient_id" :value="item.ingredient_id">
                            {{ ops.nameOf(item.ingredient_id) }}
                        </option>
                    </select>
                </div>

                <div class="waste-form__row">
                    <div class="waste-form__field">
                        <label class="ops-section-label">Quantity</label>
                        <input v-model.number="quantity" type="number" class="ops-input" min="0" step="0.1" aria-label="Quantity" />
                    </div>
                    <div class="waste-form__field">
                        <label class="ops-section-label">Units</label>
                        <input v-model="units" class="ops-input" aria-label="Units" />
                    </div>
                </div>

                <div class="waste-form__field">
                    <label class="ops-section-label">Category</label>
                    <div class="waste-chips">
                        <button
                            v-for="option in categories"
                            :key="option"
                            type="button"
                            class="waste-chip"
                            :class="{ 'waste-chip--active': category === option }"
                            @click="category = option"
                        >
                            <span class="material-icon waste-chip__icon">{{ categoryIcons[option] }}</span>
                            {{ option }}
                        </button>
                    </div>
                </div>

                <div class="waste-form__field">
                    <label class="ops-section-label">Reason</label>
                    <input v-model="reason" class="ops-input" placeholder="Why was it wasted?" required />
                </div>

                <div class="waste-form__field">
                    <label class="ops-section-label">Notes</label>
                    <textarea v-model="notes" class="ops-input waste-textarea" placeholder="Additional details (optional)" />
                </div>

                <div v-if="impact" class="waste-impact-banner">
                    <span class="material-icon">attach_money</span>
                    <span>Estimated cost impact: <strong>{{ impact }}</strong></span>
                </div>

                <button type="submit" class="ops-button waste-submit" :disabled="ops.loading.value || !ingredientId || quantity <= 0 || !reason">
                    <span class="material-icon">add_circle</span>
                    Log Incident
                </button>
            </form>

            <div class="waste-table-wrap">
                <div class="waste-table-header">
                    <h2 class="waste-table-title">
                        <span class="material-icon">history</span>
                        Recent Incidents
                    </h2>
                    <div class="waste-date-filter">
                        <input v-model="dateFrom" type="date" class="ops-input waste-date-input" title="From date" />
                        <span class="waste-date-sep">to</span>
                        <input v-model="dateTo" type="date" class="ops-input waste-date-input" title="To date" />
                        <button v-if="dateFrom || dateTo" type="button" class="waste-date-clear" @click="dateFrom = ''; dateTo = ''">
                            <span class="material-icon">close</span>
                        </button>
                    </div>
                    <span class="waste-table-meta">{{ rows.length }} records</span>
                </div>
                <OpsDataTable
                    :columns="[
                        { key: 'created_at', label: 'Date', sortable: true },
                        { key: 'ingredient', label: 'Ingredient', sortable: true },
                        { key: 'quantity', label: 'Qty' },
                        { key: 'category', label: 'Category', sortable: true },
                        { key: 'reason', label: 'Reason' },
                        { key: 'actions', label: '' },
                    ]"
                    :rows="rows"
                >
                    <template #cell-category="{ row }">
                        <span class="waste-cat-badge" :class="`waste-cat-badge--${row.category}`">
                            <span class="material-icon waste-cat-badge__icon">{{ categoryIcons[row.category] ?? 'label' }}</span>
                            {{ row.category }}
                        </span>
                    </template>
                    <template #cell-actions="{ row }">
                        <button class="waste-delete-btn" title="Delete incident" @click="deleteIncident(row.id)">
                            <span class="material-icon">delete_outline</span>
                        </button>
                    </template>
                </OpsDataTable>
            </div>
        </div>
    </OpsPage>
</template>

<style scoped>
.waste-layout {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: 1fr;
}
@media (min-width: 900px) {
    .waste-layout {
        grid-template-columns: 380px 1fr;
        align-items: start;
    }
}

.waste-kpi-sub {
    display: flex;
    gap: 1rem;
    padding-top: 0.625rem;
    margin-top: 0.625rem;
    border-top: 1px solid var(--ops-border);
}
.waste-kpi-sub__item {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}
.waste-kpi-sub__label {
    font-family: var(--ops-font-data);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
}
.waste-kpi-sub__value {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}
.waste-kpi-sub__value--ok {
    color: var(--ops-ok);
}

.waste-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    position: relative;
    overflow: hidden;
}
.waste-form::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container), transparent);
    opacity: 1;
}
.waste-form__header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.waste-form__icon {
    font-size: 1.5rem;
    color: var(--ops-primary);
}
.waste-form__heading {
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0 !important;
}
.waste-form__field {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}
.waste-form__row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
}

.waste-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 0.375rem;
}
.waste-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    border: 1px solid var(--ops-border);
    background: transparent;
    color: var(--ops-text-muted);
    border-radius: var(--ops-radius-full);
    padding: 0.3rem 0.9rem;
    cursor: pointer;
    text-transform: capitalize;
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 500;
    transition: all 0.15s ease;
}
.waste-chip__icon {
    font-size: 0.875rem;
}
.waste-chip:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
}
.waste-chip--active {
    background: linear-gradient(135deg, var(--ops-primary), var(--ops-primary-container));
    border-color: var(--ops-primary);
    color: var(--ops-on-primary);
    box-shadow: var(--ops-shadow-elevated);
}

.waste-textarea {
    min-height: 4rem;
    resize: vertical;
}

.waste-impact-banner {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    background: var(--ops-critical-container);
    border-radius: var(--ops-radius-md);
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    color: var(--ops-critical);
    border-left: 3px solid transparent;
    border-image: linear-gradient(180deg, var(--ops-critical), rgba(186, 26, 26, 0.3)) 1;
}
.waste-impact-banner .material-icon {
    font-size: 1.125rem;
}

.waste-submit {
    width: 100%;
    padding: 0.75rem;
    font-size: 0.9375rem;
    margin-top: 0.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.375rem;
}

.waste-table-wrap {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}
.waste-table-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--ops-secondary), rgba(197,160,39,0.3), transparent) 1;
}
.waste-table-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 600;
    margin: 0 !important;
}
.waste-table-title .material-icon {
    color: var(--ops-primary);
    font-size: 1.25rem;
}
.waste-table-meta {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--ops-text-muted);
}

.waste-cat-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.125rem 0.5rem;
    border-radius: var(--ops-radius-full);
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.waste-cat-badge__icon {
    font-size: 0.75rem;
}
.waste-cat-badge--spillage { background: rgba(35, 122, 87, 0.12); color: var(--ops-ok); }
.waste-cat-badge--breakage { background: rgba(166, 38, 57, 0.12); color: var(--ops-critical); }
.waste-cat-badge--spoilage { background: rgba(199, 138, 0, 0.12); color: var(--ops-low); }
.waste-cat-badge--overpouring { background: rgba(122, 46, 84, 0.12); color: var(--ops-primary); }
.waste-cat-badge--other { background: rgba(45, 27, 37, 0.08); color: var(--ops-text-muted); }

.waste-date-filter {
    display: flex;
    align-items: center;
    gap: 0.375rem;
}
.waste-date-input {
    font-family: var(--ops-font-data) !important;
    font-size: 0.75rem !important;
    padding: 0.25rem 0.5rem !important;
    border: 1px solid var(--ops-border) !important;
    border-radius: var(--ops-radius-sm) !important;
    background: var(--ops-surface) !important;
    color: var(--ops-text) !important;
    width: 130px;
}
.waste-date-input:focus {
    border-color: var(--ops-primary) !important;
    outline: none;
}
.waste-date-sep {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
}
.waste-date-clear {
    display: flex;
    align-items: center;
    justify-content: center;
    background: none;
    border: none;
    cursor: pointer;
    color: var(--ops-text-muted);
    padding: 0.125rem;
    border-radius: var(--ops-radius-full);
    transition: color 0.2s ease;
}
.waste-date-clear:hover {
    color: var(--ops-critical);
}
.waste-date-clear .material-icon {
    font-size: 0.875rem;
}
.waste-delete-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    background: none;
    border: 1px solid transparent;
    cursor: pointer;
    color: var(--ops-text-muted);
    padding: 0.25rem;
    border-radius: var(--ops-radius-sm);
    transition: all 0.2s ease;
}
.waste-delete-btn:hover {
    color: var(--ops-critical);
    border-color: var(--ops-critical);
    background: rgba(186, 26, 26, 0.08);
}
.waste-delete-btn .material-icon {
    font-size: 1rem;
}
</style>
