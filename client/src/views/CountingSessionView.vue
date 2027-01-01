<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsDataTable from "@/components/Inventory/OpsDataTable.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import BottleFillGauge from "@/components/Inventory/BottleFillGauge.vue";
import { useInventoryOps, type Session, type Variance } from "@/composables/useInventoryOps";

const ops = useInventoryOps();
const name = ref("");
const session = ref<Session | null>(null);
const variance = ref<Variance | null>(null);
const closing = ref<Record<number, number>>({});
const activeIndex = ref(0);

onMounted(async () => {
    await ops.run(async () => {
        await ops.loadNames();
        const open = (await ops.listSessions()).data.find((entry) => entry.status === "open");
        if (open) {
            load(open);
        }
    });
});

function load(value: Session) {
    session.value = value;
    for (const item of value.items) {
        closing.value[item.ingredient_id] = item.closing?.quantity ?? item.opening.quantity;
    }
}

async function start() {
    await ops.run(async () => load((await ops.startSession(name.value)).data));
}

async function save(ingredientId: number, units: string) {
    if (!session.value) return;
    const id = session.value.id;
    await ops.run(() => ops.recordCount(id, ingredientId, { quantity: closing.value[ingredientId], units, bottle_count: null }));
}

async function close() {
    if (!session.value) return;
    const id = session.value.id;
    await ops.run(async () => {
        for (const item of session.value?.items ?? []) {
            await ops.recordCount(id, item.ingredient_id, {
                quantity: closing.value[item.ingredient_id],
                units: item.opening.units,
                bottle_count: item.opening.bottle_count,
            });
        }
        variance.value = (await ops.closeSession(id)).data;
        session.value = null;
    });
}

async function discard() {
    if (!session.value) return;
    if (!confirm("Discard this counting session? All recorded counts will be lost.")) return;
    const id = session.value.id;
    await ops.run(async () => {
        await ops.deleteSession(id);
        session.value = null;
        closing.value = {};
        activeIndex.value = 0;
    });
}

const activeItem = computed(() => session.value?.items[activeIndex.value] ?? null);

const counted = computed(() => {
    if (!session.value) return 0;
    return session.value.items.filter((i) => closing.value[i.ingredient_id] !== i.opening.quantity).length;
});
const totalItems = computed(() => session.value?.items.length ?? 0);
const progress = computed(() => totalItems.value ? Math.round((counted.value / totalItems.value) * 100) : 0);

function navTo(idx: number) {
    if (session.value && idx >= 0 && idx < session.value.items.length) {
        activeIndex.value = idx;
    }
}

const varianceRows = computed(() =>
    (variance.value?.items ?? []).map((item) => ({
        id: item.ingredient_id,
        name: ops.nameOf(item.ingredient_id),
        opening: item.opening.quantity,
        closing: item.closing.quantity,
        usage: item.usage,
        units: item.opening.units,
        variance: item.variance_percent === null ? "n/a" : `${item.variance_percent}%`,
    })),
);

const varianceSummary = computed(() => {
    if (!variance.value) return null;
    const items = variance.value.items;
    const over = items.filter((i) => i.variance_percent !== null && i.variance_percent > 5).length;
    const under = items.filter((i) => i.variance_percent !== null && i.variance_percent < -5).length;
    return { total: items.length, over, under };
});
</script>

<template>
    <OpsPage title="Station Audit Terminal">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <!-- Start new session -->
        <div v-if="!session && !variance" class="audit-start">
            <div class="ops-card audit-start__card">
                <span class="material-icon audit-start__icon">assignment</span>
                <h2>Start a Stock Count</h2>
                <p class="audit-start__desc">Create a new counting session to verify your inventory against expected levels.</p>
                <form class="audit-start__form" @submit.prevent="start">
                    <input v-model="name" class="ops-input" placeholder="Session name (e.g. Weekly Bar Count)" required />
                    <button type="submit" class="ops-button" :disabled="ops.loading.value || !name">Begin Count</button>
                </form>
            </div>
        </div>

        <!-- Active session -->
        <template v-if="session">
            <div class="ops-kpi-grid">
                <OpsKpiCard materialIcon="inventory_2" label="Items to Count" :value="totalItems" accent="primary" />
                <OpsKpiCard materialIcon="check_circle" label="Counted" :value="counted" accent="ok">
                    <div class="audit-kpi-sub">
                        <span class="audit-kpi-sub__label">Remaining</span>
                        <span class="audit-kpi-sub__value">{{ totalItems - counted }}</span>
                    </div>
                </OpsKpiCard>
                <OpsKpiCard materialIcon="speed" label="Progress" :value="`${progress}%`" accent="secondary" :progress="progress">
                    <div class="audit-kpi-sub">
                        <span class="audit-kpi-sub__label">Status</span>
                        <span class="audit-kpi-sub__value" :class="{ 'audit-kpi-sub__value--ok': progress >= 100 }">
                            {{ progress >= 100 ? 'Complete' : 'In Progress' }}
                        </span>
                    </div>
                </OpsKpiCard>
            </div>

            <!-- Speed Rail Queue -->
            <section class="audit-section">
                <div class="audit-section__header">
                    <h2 class="audit-section__title">
                        <span class="material-icon">view_carousel</span>
                        Speed Rail Queue
                    </h2>
                    <span class="audit-section__meta">{{ session.name }}</span>
                    <span class="ops-badge ops-badge--ok">Active</span>
                </div>

                <div class="audit-rail">
                    <button class="audit-rail__arrow" :disabled="activeIndex <= 0" @click="navTo(activeIndex - 1)">
                        <span class="material-icon">chevron_left</span>
                    </button>
                    <div class="audit-rail__track">
                        <div
                            v-for="(item, idx) in session.items"
                            :key="item.ingredient_id"
                            class="audit-rail__bin"
                            :class="{
                                'audit-rail__bin--active': idx === activeIndex,
                                'audit-rail__bin--counted': closing[item.ingredient_id] !== item.opening.quantity,
                            }"
                            @click="navTo(idx)"
                        >
                            <span class="material-icon audit-rail__bin-icon">liquor</span>
                            <span class="audit-rail__bin-name">{{ ops.nameOf(item.ingredient_id) }}</span>
                            <span class="audit-rail__bin-qty">{{ closing[item.ingredient_id] }} {{ item.opening.units }}</span>
                        </div>
                    </div>
                    <button class="audit-rail__arrow" :disabled="activeIndex >= session.items.length - 1" @click="navTo(activeIndex + 1)">
                        <span class="material-icon">chevron_right</span>
                    </button>
                </div>
            </section>

            <!-- Active Item Detail -->
            <section v-if="activeItem" class="audit-detail">
                <div class="audit-detail__layout">
                    <div class="audit-detail__gauge-wrap">
                        <h3 class="audit-detail__name">{{ ops.nameOf(activeItem.ingredient_id) }}</h3>
                        <BottleFillGauge
                            v-model="closing[activeItem.ingredient_id]"
                            :max="activeItem.opening.quantity * 2 || 100"
                            :units="activeItem.opening.units"
                            @update:model-value="save(activeItem.ingredient_id, activeItem.opening.units)"
                        />
                    </div>

                    <div class="audit-detail__info">
                        <div class="audit-detail__stats">
                            <div class="ops-stat-row">
                                <span class="ops-stat-label">Opening</span>
                                <span class="ops-stat-value">{{ activeItem.opening.quantity }} {{ activeItem.opening.units }}</span>
                            </div>
                            <div class="ops-stat-row">
                                <span class="ops-stat-label">Current Count</span>
                                <span class="ops-stat-value">{{ closing[activeItem.ingredient_id] }} {{ activeItem.opening.units }}</span>
                            </div>
                            <div class="ops-stat-row">
                                <span class="ops-stat-label">Difference</span>
                                <span class="ops-stat-value" :class="{
                                    'audit-diff--neg': closing[activeItem.ingredient_id] - activeItem.opening.quantity < 0,
                                    'audit-diff--pos': closing[activeItem.ingredient_id] - activeItem.opening.quantity > 0,
                                }">
                                    {{ closing[activeItem.ingredient_id] - activeItem.opening.quantity !== 0
                                        ? (closing[activeItem.ingredient_id] - activeItem.opening.quantity > 0 ? '+' : '')
                                          + (closing[activeItem.ingredient_id] - activeItem.opening.quantity)
                                        : '—' }}
                                </span>
                            </div>
                        </div>

                        <div class="audit-nav-buttons">
                            <button class="ops-button ops-button--secondary" :disabled="activeIndex <= 0" @click="navTo(activeIndex - 1)">
                                <span class="material-icon">arrow_back</span> Previous
                            </button>
                            <button class="ops-button" :disabled="activeIndex >= session.items.length - 1" @click="navTo(activeIndex + 1)">
                                Next <span class="material-icon">arrow_forward</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Progress bar -->
            <div class="ops-card audit-progress-card">
                <div class="audit-progress-header">
                    <span class="audit-progress-label">{{ counted }} of {{ totalItems }} items counted</span>
                </div>
                <div class="ops-progress-bar">
                    <div class="ops-progress-bar__fill" :style="{ width: `${progress}%`, background: `var(--ops-${progress >= 100 ? 'ok' : progress >= 50 ? 'secondary' : 'primary'})` }" />
                </div>
            </div>

            <div class="audit-action-buttons">
                <button type="button" class="ops-button ops-button--secondary audit-discard-btn" :disabled="ops.loading.value" @click="discard">
                    <span class="material-icon">delete_outline</span>
                    Discard Session
                </button>
                <button type="button" class="ops-button audit-close-btn" :disabled="ops.loading.value" @click="close">
                    <span class="material-icon">fact_check</span>
                    Close Session & Generate Report
                </button>
            </div>
        </template>

        <!-- Variance report -->
        <template v-if="variance">
            <div class="ops-kpi-grid">
                <OpsKpiCard materialIcon="assignment_turned_in" label="Items Counted" :value="varianceSummary?.total ?? 0" accent="primary">
                    <div class="audit-kpi-sub">
                        <span class="audit-kpi-sub__label">Session</span>
                        <span class="audit-kpi-sub__value">Complete</span>
                    </div>
                </OpsKpiCard>
                <OpsKpiCard materialIcon="trending_up" label="Over Expected" :value="varianceSummary?.over ?? 0" accent="low">
                    <div class="audit-kpi-sub">
                        <span class="audit-kpi-sub__label">Threshold</span>
                        <span class="audit-kpi-sub__value">&gt; 5%</span>
                    </div>
                </OpsKpiCard>
                <OpsKpiCard materialIcon="trending_down" label="Under Expected" :value="varianceSummary?.under ?? 0" accent="critical">
                    <div class="audit-kpi-sub">
                        <span class="audit-kpi-sub__label">Threshold</span>
                        <span class="audit-kpi-sub__value">&lt; -5%</span>
                    </div>
                </OpsKpiCard>
            </div>

            <section class="audit-section">
                <div class="audit-section__header">
                    <h2 class="audit-section__title">
                        <span class="material-icon">analytics</span>
                        Variance Report
                    </h2>
                    <span class="audit-section__meta">{{ varianceSummary?.total ?? 0 }} items</span>
                </div>
                <OpsDataTable
                    :columns="[
                        { key: 'name', label: 'Ingredient', sortable: true },
                        { key: 'opening', label: 'Opening' },
                        { key: 'closing', label: 'Closing' },
                        { key: 'usage', label: 'Usage', sortable: true },
                        { key: 'units', label: 'Units' },
                        { key: 'variance', label: 'Variance', sortable: true },
                    ]"
                    :rows="varianceRows"
                >
                    <template #cell-variance="{ row }">
                        <span class="audit-variance" :class="{
                            'audit-variance--ok': row.variance === 'n/a' || (parseFloat(row.variance) >= -5 && parseFloat(row.variance) <= 5),
                            'audit-variance--warn': (parseFloat(row.variance) > 5 && parseFloat(row.variance) <= 15) || (parseFloat(row.variance) < -5 && parseFloat(row.variance) >= -15),
                            'audit-variance--bad': parseFloat(row.variance) > 15 || parseFloat(row.variance) < -15,
                        }">
                            {{ row.variance }}
                        </span>
                    </template>
                </OpsDataTable>
            </section>
        </template>
    </OpsPage>
</template>

<style scoped>
.audit-start {
    display: flex;
    justify-content: center;
    padding: 3rem 0;
}
.audit-start__card {
    max-width: 420px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.audit-start__card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container), transparent);
    opacity: 1;
}
.audit-start__icon {
    font-size: 3rem;
    color: var(--ops-primary);
    margin-bottom: 0.5rem;
    display: block;
}
.audit-start__card h2 {
    font-family: var(--ops-font-heading);
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
}
.audit-start__desc {
    color: var(--ops-text-muted);
    font-size: 0.875rem;
    margin-bottom: 1.25rem;
    line-height: 1.5;
}
.audit-start__form {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.audit-kpi-sub {
    display: flex;
    gap: 1rem;
    padding-top: 0.625rem;
    margin-top: 0.625rem;
    border-top: 1px solid var(--ops-border);
}
.audit-kpi-sub__label {
    font-family: var(--ops-font-data);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
}
.audit-kpi-sub__value {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}
.audit-kpi-sub__value--ok {
    color: var(--ops-ok);
}

.audit-section {
    margin-bottom: calc(var(--ops-gutter) * 2);
}
.audit-section__header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--ops-secondary), rgba(197,160,39,0.3), transparent) 1;
}
.audit-section__title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0 !important;
    flex: 1;
}
.audit-section__title .material-icon {
    font-size: 1.25rem;
    color: var(--ops-primary);
}
.audit-section__meta {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--ops-text-muted);
}

/* Speed Rail */
.audit-rail {
    display: flex;
    align-items: stretch;
    gap: 0.5rem;
}
.audit-rail__arrow {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 2.5rem;
    flex-shrink: 0;
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-md);
    background: var(--ops-card);
    color: var(--ops-text-muted);
    cursor: pointer;
    transition: all 0.15s ease;
}
.audit-rail__arrow:hover:not(:disabled) {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
}
.audit-rail__arrow:disabled {
    opacity: 0.3;
    cursor: not-allowed;
}
.audit-rail__track {
    display: flex;
    gap: 0.5rem;
    overflow-x: auto;
    flex: 1;
    padding: 0.25rem 0;
    scroll-snap-type: x mandatory;
}
.audit-rail__bin {
    flex: 0 0 140px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.25rem;
    padding: 0.75rem 0.5rem;
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    background: var(--ops-card);
    cursor: pointer;
    transition: all 0.2s ease;
    scroll-snap-align: start;
    box-shadow: var(--ops-shadow-pearl);
}
.audit-rail__bin:hover {
    box-shadow: var(--ops-shadow-elevated);
    transform: translateY(-2px);
}
.audit-rail__bin--active {
    border-color: var(--ops-primary);
    background: var(--ops-primary-tint);
    box-shadow: var(--ops-shadow-elevated);
    position: relative;
    overflow: hidden;
}
.audit-rail__bin--active::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container));
    opacity: 1;
}
.audit-rail__bin--counted {
    border-color: var(--ops-ok);
}
.audit-rail__bin--counted .audit-rail__bin-icon {
    color: var(--ops-ok);
}
.audit-rail__bin-icon {
    font-size: 1.5rem;
    color: var(--ops-text-muted);
}
.audit-rail__bin-name {
    font-family: var(--ops-font-body);
    font-size: 0.6875rem;
    font-weight: 600;
    color: var(--ops-text);
    text-align: center;
    line-height: 1.2;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
}
.audit-rail__bin-qty {
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 500;
    color: var(--ops-text-muted);
    font-variant-numeric: tabular-nums;
}

/* Detail Panel */
.audit-detail {
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1.5rem;
    margin-bottom: var(--ops-gutter);
    box-shadow: var(--ops-shadow-elevated);
    position: relative;
    overflow: hidden;
}
.audit-detail::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container), transparent);
    opacity: 1;
}
.audit-detail__layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    align-items: start;
}
@media (max-width: 767px) {
    .audit-detail__layout {
        grid-template-columns: 1fr;
    }
}
.audit-detail__gauge-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
}
.audit-detail__name {
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0;
    text-align: center;
}
.audit-detail__info {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.audit-detail__stats {
    background: var(--ops-surface-container);
    border-radius: var(--ops-radius-lg);
    padding: 1rem;
}
.audit-nav-buttons {
    display: flex;
    gap: 0.75rem;
}
.audit-nav-buttons .ops-button {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.375rem;
}

.audit-diff--neg { color: var(--ops-critical); }
.audit-diff--pos { color: var(--ops-ok); }

.audit-progress-card {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    position: relative;
    overflow: hidden;
}
.audit-progress-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-ok), var(--ops-primary), transparent);
    opacity: 1;
}
.audit-progress-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.audit-progress-label {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
}

.audit-action-buttons {
    display: flex;
    gap: 0.75rem;
    position: sticky;
    bottom: 1rem;
    z-index: 10;
    margin-top: 0.5rem;
}
.audit-discard-btn {
    flex: 0 0 auto;
    padding: 0.875rem 1.25rem;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--ops-critical);
    border-color: var(--ops-critical);
}
.audit-close-btn {
    flex: 1;
    padding: 0.875rem;
    font-size: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    background: var(--ops-primary);
    box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.15);
}

.audit-variance {
    font-family: var(--ops-font-data);
    font-weight: 600;
    font-size: 0.8125rem;
    padding: 0.125rem 0.5rem;
    border-radius: var(--ops-radius-full);
}
.audit-variance--ok { background: rgba(35, 122, 87, 0.12); color: var(--ops-ok); }
.audit-variance--warn { background: rgba(199, 138, 0, 0.12); color: var(--ops-low); }
.audit-variance--bad { background: rgba(166, 38, 57, 0.12); color: var(--ops-critical); }
</style>
