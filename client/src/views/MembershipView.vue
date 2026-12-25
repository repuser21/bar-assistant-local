<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsDataTable from "@/components/Inventory/OpsDataTable.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import { useInventoryOps, type SittingValue } from "@/composables/useInventoryOps";
import { useServerStorage } from "@/composables/useServerStorage";

type Pour = {
    id: string;
    bar_name: string;
    quantity_ml: number;
    date: string;
    served_by: string;
};

type BottleMembership = {
    id: string;
    customer_name: string;
    phone: string;
    ingredient_id: number;
    bottle_size_ml: number;
    remaining_ml: number;
    purchase_bar: string;
    purchase_date: string;
    expiry_date: string;
    status: "active" | "expired" | "finished";
    pours: Pour[];
    total_price: number;
    paid_amount: number;
};

const storage = useServerStorage<BottleMembership[]>("bottle-memberships");
const BOTTLE_SIZES = [180, 375, 750, 1000];
const DURATIONS = [
    { label: "30 days", days: 30 },
    { label: "60 days", days: 60 },
    { label: "90 days", days: 90 },
    { label: "Custom", days: -1 },
];
const POUR_PRESETS = [30, 60, 90];
const BAR_NAMES = ["Main Bar", "Rooftop Bar", "Pool Bar", "Lounge Bar", "VIP Bar"];

const ops = useInventoryOps();
const stocked = ref<SittingValue | null>(null);
const memberships = ref<BottleMembership[]>([]);
const selectedId = ref<string | null>(null);
const expandedId = ref<string | null>(null);
const showPourModal = ref(false);

const newName = ref("");
const newPhone = ref("");
const newIngredientId = ref<number | null>(null);
const newBottleSize = ref(750);
const newPurchaseBar = ref("");
const newDuration = ref(30);
const newNoExpiry = ref(false);
const newCustomDays = ref<number | null>(null);
const newTotalPrice = ref<number | null>(null);
const newPaidAmount = ref<number | null>(null);

const pourBar = ref("");
const pourQty = ref(30);
const pourCustomQty = ref<number | null>(null);
const pourServedBy = ref("");
const useCustomQty = ref(false);
const searchQuery = ref("");

async function loadMemberships(): Promise<void> {
    const list = await storage.load() ?? [];
    memberships.value = list.map((m: any) => ({
        ...m,
        total_price: m.total_price ?? 0,
        paid_amount: m.paid_amount ?? 0,
    }));
}

async function saveMemberships(): Promise<void> {
    await storage.save(memberships.value);
}

async function autoExpire(): Promise<void> {
    const now = new Date().toISOString().slice(0, 10);
    let changed = false;
    for (const m of memberships.value) {
        if (m.status === "active" && m.expiry_date && m.expiry_date < now) {
            m.status = "expired";
            changed = true;
        }
    }
    if (changed) await saveMemberships();
}

function generateId(): string {
    return Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
}

onMounted(async () => {
    await loadMemberships();
    await autoExpire();
    await ops.run(async () => {
        stocked.value = (await ops.getValuation()).data;
        await ops.loadNames();
    });
});

function createMembership(): void {
    if (!newName.value || !newPhone.value || !newIngredientId.value || !newPurchaseBar.value) return;
    const now = new Date();
    let expiryStr = "";
    if (!newNoExpiry.value) {
        const days = newDuration.value === -1 ? (newCustomDays.value ?? 30) : newDuration.value;
        const expiry = new Date(now);
        expiry.setDate(expiry.getDate() + days);
        expiryStr = expiry.toISOString().slice(0, 10);
    }

    const membership: BottleMembership = {
        id: generateId(),
        customer_name: newName.value,
        phone: newPhone.value,
        ingredient_id: newIngredientId.value,
        bottle_size_ml: newBottleSize.value,
        remaining_ml: newBottleSize.value,
        purchase_bar: newPurchaseBar.value,
        purchase_date: now.toISOString().slice(0, 10),
        expiry_date: expiryStr,
        status: "active",
        pours: [],
        total_price: newTotalPrice.value ?? 0,
        paid_amount: newPaidAmount.value ?? 0,
    };
    memberships.value.unshift(membership);
    saveMemberships();

    newName.value = "";
    newPhone.value = "";
    newIngredientId.value = null;
    newBottleSize.value = 750;
    newPurchaseBar.value = "";
    newDuration.value = 30;
    newNoExpiry.value = false;
    newCustomDays.value = null;
    newTotalPrice.value = null;
    newPaidAmount.value = null;
}

function openPourModal(id: string): void {
    selectedId.value = id;
    pourBar.value = "";
    pourQty.value = 30;
    pourCustomQty.value = null;
    pourServedBy.value = "";
    useCustomQty.value = false;
    showPourModal.value = true;
}

function closePourModal(): void {
    showPourModal.value = false;
    selectedId.value = null;
}

function recordPour(): void {
    const m = memberships.value.find((x) => x.id === selectedId.value);
    if (!m || m.status !== "active") return;
    const qty = useCustomQty.value ? (pourCustomQty.value ?? 0) : pourQty.value;
    if (qty <= 0 || qty > m.remaining_ml) return;

    m.pours.push({
        id: generateId(),
        bar_name: pourBar.value,
        quantity_ml: qty,
        date: new Date().toISOString(),
        served_by: pourServedBy.value,
    });
    m.remaining_ml -= qty;
    if (m.remaining_ml <= 0) {
        m.remaining_ml = 0;
        m.status = "finished";
    }
    saveMemberships();
    closePourModal();
}

function toggleExpand(id: string): void {
    expandedId.value = expandedId.value === id ? null : id;
}

const selectedMembership = computed(() => memberships.value.find((x) => x.id === selectedId.value) ?? null);

const activeMemberships = computed(() => memberships.value.filter((m) => m.status === "active").length);
const totalBottles = computed(() => memberships.value.length);
const totalRevenue = computed(() => memberships.value.reduce((s, m) => s + m.total_price, 0));
const totalCollected = computed(() => memberships.value.reduce((s, m) => s + m.paid_amount, 0));
const totalOutstanding = computed(() => totalRevenue.value - totalCollected.value);
const poursToday = computed(() => {
    const today = new Date().toISOString().slice(0, 10);
    return memberships.value.reduce((sum, m) => sum + m.pours.filter((p) => p.date.slice(0, 10) === today).length, 0);
});

function costPerMl(m: BottleMembership): number {
    if (!m.total_price || !m.bottle_size_ml) return 0;
    return m.total_price / m.bottle_size_ml;
}

function pourCost(m: BottleMembership, qty: number): number {
    return costPerMl(m) * qty;
}

function formatCurrency(val: number): string {
    return "₹" + val.toLocaleString("en-IN", { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

function formatExpiry(expiry: string): string {
    if (!expiry) return "No Expiry";
    return expiry;
}

function daysUntilExpiry(expiry: string): number {
    if (!expiry) return 999;
    return Math.ceil((new Date(expiry).getTime() - Date.now()) / 86400000);
}

function statusClass(status: string, expiry: string): string {
    if (status === "expired" || status === "finished") return "mbr-badge--expired";
    if (expiry && daysUntilExpiry(expiry) <= 7) return "mbr-badge--warning";
    return "mbr-badge--active";
}

const rows = computed(() =>
    memberships.value.map((m) => ({
        id: m.id,
        customer: m.customer_name,
        phone: m.phone,
        bottle: ops.nameOf(m.ingredient_id),
        size: `${m.bottle_size_ml}ml`,
        remaining: `${m.remaining_ml}ml`,
        remainingPct: Math.round((m.remaining_ml / m.bottle_size_ml) * 100),
        status: m.status,
        expiry: m.expiry_date,
        purchase_bar: m.purchase_bar,
        pours: m.pours,
        total_price: m.total_price,
        paid_amount: m.paid_amount,
        balance: m.total_price - m.paid_amount,
        cost_per_ml: costPerMl(m),
    })),
);

const expandedRow = computed(() => rows.value.find((r) => r.id === expandedId.value) ?? null);

const filteredRows = computed(() => {
    const q = searchQuery.value.toLowerCase().trim();
    if (!q) return rows.value;
    return rows.value.filter(
        (r) =>
            r.customer.toLowerCase().includes(q) ||
            r.phone.toLowerCase().includes(q) ||
            r.bottle.toLowerCase().includes(q) ||
            r.status.includes(q) ||
            r.purchase_bar.toLowerCase().includes(q),
    );
});

function renewMembership(id: string): void {
    const m = memberships.value.find((x) => x.id === id);
    if (!m || m.status !== "expired") return;
    const now = new Date();
    const expiry = new Date(now);
    expiry.setDate(expiry.getDate() + 30);
    m.status = "active";
    m.expiry_date = expiry.toISOString().slice(0, 10);
    saveMemberships();
}

function deletePour(membershipId: string, pourId: string): void {
    const m = memberships.value.find((x) => x.id === membershipId);
    if (!m) return;
    const pourIdx = m.pours.findIndex((p) => p.id === pourId);
    if (pourIdx === -1) return;
    const pour = m.pours[pourIdx];
    m.remaining_ml = Math.min(m.remaining_ml + pour.quantity_ml, m.bottle_size_ml);
    m.pours.splice(pourIdx, 1);
    if (m.status === "finished" && m.remaining_ml > 0) m.status = "active";
    saveMemberships();
}
</script>

<template>
    <OpsPage title="Multi-Bar Bottle Membership">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <div class="ops-kpi-grid">
            <OpsKpiCard materialIcon="card_membership" label="Active Memberships" :value="activeMemberships" accent="primary">
                <div class="mbr-kpi-sub">
                    <div class="mbr-kpi-sub__item">
                        <span class="mbr-kpi-sub__label">Status</span>
                        <span class="mbr-kpi-sub__value" :class="{ 'mbr-kpi-sub__value--ok': activeMemberships > 0 }">
                            {{ activeMemberships > 0 ? 'Active' : 'None' }}
                        </span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="liquor" label="Total Bottles" :value="totalBottles" accent="secondary">
                <div class="mbr-kpi-sub">
                    <div class="mbr-kpi-sub__item">
                        <span class="mbr-kpi-sub__label">All Time</span>
                        <span class="mbr-kpi-sub__value">{{ totalBottles }} registered</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="account_balance_wallet" label="Total Revenue" :value="formatCurrency(totalRevenue)" accent="low">
                <div class="mbr-kpi-sub">
                    <div class="mbr-kpi-sub__item">
                        <span class="mbr-kpi-sub__label">Collected</span>
                        <span class="mbr-kpi-sub__value mbr-kpi-sub__value--ok">{{ formatCurrency(totalCollected) }}</span>
                    </div>
                    <div class="mbr-kpi-sub__item">
                        <span class="mbr-kpi-sub__label">Outstanding</span>
                        <span class="mbr-kpi-sub__value" :class="{ 'mbr-kpi-sub__value--critical': totalOutstanding > 0 }">{{ formatCurrency(totalOutstanding) }}</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="local_bar" label="Pours Today" :value="poursToday" accent="ok">
                <div class="mbr-kpi-sub">
                    <div class="mbr-kpi-sub__item">
                        <span class="mbr-kpi-sub__label">Activity</span>
                        <span class="mbr-kpi-sub__value">{{ poursToday }} served</span>
                    </div>
                </div>
            </OpsKpiCard>
        </div>

        <div class="mbr-layout">
            <div class="mbr-forms">
                <form class="ops-card mbr-form" @submit.prevent="createMembership">
                    <div class="mbr-form__header">
                        <span class="material-icon mbr-form__icon">person_add</span>
                        <h2 class="mbr-form__heading">New Membership</h2>
                    </div>

                    <div class="mbr-form__field">
                        <label class="ops-section-label">Customer Name</label>
                        <input v-model="newName" class="ops-input" placeholder="Full name" required />
                    </div>

                    <div class="mbr-form__field">
                        <label class="ops-section-label">Phone</label>
                        <input v-model="newPhone" class="ops-input" placeholder="+91 xxxxxxxxxx" required />
                    </div>

                    <div class="mbr-form__field">
                        <label class="ops-section-label">Bottle (Ingredient)</label>
                        <select v-model="newIngredientId" class="ops-input" required>
                            <option :value="null" disabled>Select a bottle</option>
                            <option v-for="item in stocked?.items ?? []" :key="item.ingredient_id" :value="item.ingredient_id">
                                {{ ops.nameOf(item.ingredient_id) }}
                            </option>
                        </select>
                    </div>

                    <div class="mbr-form__row">
                        <div class="mbr-form__field">
                            <label class="ops-section-label">Bottle Size</label>
                            <select v-model="newBottleSize" class="ops-input">
                                <option v-for="size in BOTTLE_SIZES" :key="size" :value="size">{{ size }}ml</option>
                            </select>
                        </div>
                        <div class="mbr-form__field">
                            <label class="ops-section-label">Purchase Bar</label>
                            <select v-model="newPurchaseBar" class="ops-input" required>
                                <option value="" disabled>Select bar</option>
                                <option v-for="bar in BAR_NAMES" :key="bar" :value="bar">{{ bar }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="mbr-form__divider" />

                    <div class="mbr-form__header mbr-form__header--sub">
                        <span class="material-icon mbr-form__icon">schedule</span>
                        <h3 class="mbr-form__subheading">Validity</h3>
                    </div>

                    <label class="mbr-toggle">
                        <input type="checkbox" v-model="newNoExpiry" />
                        <span class="mbr-toggle__track"><span class="mbr-toggle__thumb" /></span>
                        <span class="mbr-toggle__label">No Expiry (lifetime membership)</span>
                    </label>

                    <template v-if="!newNoExpiry">
                        <div class="mbr-form__field">
                            <label class="ops-section-label">Duration</label>
                            <select v-model="newDuration" class="ops-input">
                                <option v-for="d in DURATIONS" :key="d.days" :value="d.days">{{ d.label }}</option>
                            </select>
                        </div>
                        <div v-if="newDuration === -1" class="mbr-form__field">
                            <label class="ops-section-label">Custom Days</label>
                            <div class="mbr-duration-row">
                                <input v-model.number="newCustomDays" type="number" min="1" class="ops-input" placeholder="Number of days" />
                                <span class="mbr-duration-row__suffix">days</span>
                            </div>
                        </div>
                    </template>

                    <div class="mbr-form__divider" />

                    <div class="mbr-form__header mbr-form__header--sub">
                        <span class="material-icon mbr-form__icon">payments</span>
                        <h3 class="mbr-form__subheading">Pricing</h3>
                    </div>

                    <div class="mbr-form__row">
                        <div class="mbr-form__field">
                            <label class="ops-section-label">Total Price</label>
                            <div class="mbr-input-prefix">
                                <span class="mbr-input-prefix__symbol">₹</span>
                                <input v-model.number="newTotalPrice" type="number" min="0" class="ops-input mbr-input-prefix__input" placeholder="0" />
                            </div>
                        </div>
                        <div class="mbr-form__field">
                            <label class="ops-section-label">Paid Amount</label>
                            <div class="mbr-input-prefix">
                                <span class="mbr-input-prefix__symbol">₹</span>
                                <input v-model.number="newPaidAmount" type="number" min="0" class="ops-input mbr-input-prefix__input" placeholder="0" />
                            </div>
                        </div>
                    </div>

                    <div v-if="newTotalPrice && newTotalPrice > 0" class="mbr-price-preview">
                        <div class="mbr-price-preview__row">
                            <span>Cost per ml</span>
                            <span class="mbr-price-preview__val">{{ formatCurrency(Math.round(newTotalPrice / newBottleSize)) }}/ml</span>
                        </div>
                        <div v-if="newPaidAmount != null && newPaidAmount < newTotalPrice" class="mbr-price-preview__row mbr-price-preview__row--due">
                            <span>Balance Due</span>
                            <span class="mbr-price-preview__val">{{ formatCurrency(newTotalPrice - (newPaidAmount ?? 0)) }}</span>
                        </div>
                    </div>

                    <button type="submit" class="ops-button mbr-submit" :disabled="!newName || !newPhone || !newIngredientId || !newPurchaseBar">
                        <span class="material-icon">add_circle</span>
                        Create Membership
                    </button>
                </form>
            </div>

            <div class="mbr-table-wrap">
                <div class="mbr-table-header">
                    <h2 class="mbr-table-title">
                        <span class="material-icon">groups</span>
                        Memberships
                    </h2>
                    <div class="mbr-search">
                        <span class="material-icon mbr-search__icon">search</span>
                        <input v-model="searchQuery" class="ops-input mbr-search__input" placeholder="Search by name, phone, bottle, bar..." />
                    </div>
                    <span class="mbr-table-meta">{{ filteredRows.length }} of {{ memberships.length }} records</span>
                </div>

                <OpsDataTable
                    :columns="[
                        { key: 'customer', label: 'Customer', sortable: true },
                        { key: 'bottle', label: 'Bottle', sortable: true },
                        { key: 'remaining', label: 'Remaining' },
                        { key: 'price', label: 'Price' },
                        { key: 'status', label: 'Status', sortable: true },
                        { key: 'expiry', label: 'Expiry', sortable: true },
                        { key: 'actions', label: '' },
                    ]"
                    :rows="filteredRows"
                >
                    <template #cell-remaining="{ row }">
                        <div class="mbr-cell-remaining">
                            <div class="mbr-cell-remaining__bar">
                                <div class="mbr-cell-remaining__fill" :style="{ width: row.remainingPct + '%' }" />
                            </div>
                            <span class="mbr-cell-remaining__text">{{ row.remaining }}</span>
                        </div>
                    </template>
                    <template #cell-price="{ row }">
                        <div v-if="row.total_price > 0" class="mbr-cell-price">
                            <span class="mbr-cell-price__total">{{ formatCurrency(row.total_price) }}</span>
                            <span class="mbr-cell-price__paid">Paid {{ formatCurrency(row.paid_amount) }}</span>
                            <span v-if="row.balance > 0" class="mbr-cell-price__due">Due {{ formatCurrency(row.balance) }}</span>
                        </div>
                        <span v-else class="mbr-cell-price__none">-</span>
                    </template>
                    <template #cell-status="{ row }">
                        <span class="mbr-badge" :class="statusClass(row.status, row.expiry)">
                            {{ row.status }}
                            <template v-if="row.status === 'active' && row.expiry && daysUntilExpiry(row.expiry) <= 7">
                                ({{ daysUntilExpiry(row.expiry) }}d)
                            </template>
                        </span>
                    </template>
                    <template #cell-expiry="{ row }">
                        <span :class="{ 'mbr-no-expiry': !row.expiry }">{{ formatExpiry(row.expiry) }}</span>
                    </template>
                    <template #cell-actions="{ row }">
                        <div class="mbr-actions">
                            <button
                                v-if="row.status === 'active'"
                                class="mbr-action-btn"
                                title="Record pour"
                                @click="openPourModal(row.id)"
                            >
                                <span class="material-icon">local_drink</span>
                            </button>
                            <button
                                v-if="row.status === 'expired'"
                                class="mbr-action-btn mbr-action-btn--renew"
                                title="Renew for 30 days"
                                @click="renewMembership(row.id)"
                            >
                                <span class="material-icon">autorenew</span>
                            </button>
                            <button
                                class="mbr-action-btn"
                                title="Pour history"
                                @click="toggleExpand(row.id)"
                            >
                                <span class="material-icon">{{ expandedId === row.id ? 'expand_less' : 'expand_more' }}</span>
                            </button>
                        </div>
                    </template>
                </OpsDataTable>

                <div v-if="expandedRow" class="mbr-pour-history">
                    <div class="mbr-pour-history__header">
                        <span class="material-icon">history</span>
                        Pour History for {{ expandedRow.customer }} &middot; {{ expandedRow.pours.length }} pours
                        <button class="mbr-action-btn" style="margin-left:auto" @click="expandedId = null">
                            <span class="material-icon">close</span>
                        </button>
                    </div>
                    <div v-if="expandedRow.pours.length === 0" class="mbr-pour-history__empty">No pours recorded yet.</div>
                    <div v-for="pour in expandedRow.pours" :key="pour.id" class="mbr-pour-entry">
                        <span class="mbr-pour-entry__qty">{{ pour.quantity_ml }}ml</span>
                        <span v-if="expandedRow.cost_per_ml > 0" class="mbr-pour-entry__cost">{{ formatCurrency(Math.round(pour.quantity_ml * expandedRow.cost_per_ml)) }}</span>
                        <span class="mbr-pour-entry__bar">{{ pour.bar_name }}</span>
                        <span class="mbr-pour-entry__by">by {{ pour.served_by }}</span>
                        <span class="mbr-pour-entry__date">{{ pour.date.slice(0, 10) }}</span>
                        <button class="mbr-action-btn mbr-action-btn--delete" title="Undo pour" @click="deletePour(expandedRow.id, pour.id)">
                            <span class="material-icon">undo</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <Transition name="mbr-modal">
            <div v-if="showPourModal && selectedMembership" class="mbr-modal-overlay" @click.self="closePourModal">
                    <div class="mbr-modal-dialog">
                        <div class="mbr-modal-dialog__header">
                            <span class="material-icon">local_drink</span>
                            <h2>Record Pour</h2>
                            <button class="mbr-action-btn" style="margin-left:auto" @click="closePourModal">
                                <span class="material-icon">close</span>
                            </button>
                        </div>

                        <div class="mbr-pour-info">
                            <div class="mbr-pour-info__name">{{ selectedMembership.customer_name }}</div>
                            <div class="mbr-pour-info__bottle">
                                {{ ops.nameOf(selectedMembership.ingredient_id) }} &middot; {{ selectedMembership.bottle_size_ml }}ml
                            </div>
                            <div v-if="selectedMembership.total_price > 0" class="mbr-pour-info__price">
                                {{ formatCurrency(selectedMembership.total_price) }} total
                                &middot; {{ formatCurrency(Math.round(costPerMl(selectedMembership))) }}/ml
                            </div>
                        </div>

                        <div class="mbr-remaining-bar">
                            <div class="mbr-remaining-bar__track">
                                <div class="mbr-remaining-bar__fill" :style="{ width: Math.round((selectedMembership.remaining_ml / selectedMembership.bottle_size_ml) * 100) + '%' }" />
                            </div>
                            <span class="mbr-remaining-bar__label">{{ selectedMembership.remaining_ml }}ml of {{ selectedMembership.bottle_size_ml }}ml remaining</span>
                        </div>

                        <form class="mbr-modal-form" @submit.prevent="recordPour">
                            <div class="mbr-form__field">
                                <label class="ops-section-label">Quantity</label>
                                <div class="mbr-pour-presets">
                                    <button
                                        v-for="p in POUR_PRESETS"
                                        :key="p"
                                        type="button"
                                        class="mbr-pour-chip"
                                        :class="{ 'mbr-pour-chip--active': !useCustomQty && pourQty === p }"
                                        @click="pourQty = p; useCustomQty = false"
                                    >{{ p }}ml</button>
                                    <button
                                        type="button"
                                        class="mbr-pour-chip"
                                        :class="{ 'mbr-pour-chip--active': useCustomQty }"
                                        @click="useCustomQty = true"
                                    >Custom</button>
                                </div>
                                <input v-if="useCustomQty" v-model.number="pourCustomQty" type="number" min="1" :max="selectedMembership.remaining_ml" class="ops-input" placeholder="ml" />
                            </div>

                            <div v-if="selectedMembership.total_price > 0" class="mbr-pour-cost-preview">
                                <span class="material-icon">receipt</span>
                                Pour cost: <strong>{{ formatCurrency(Math.round(pourCost(selectedMembership, useCustomQty ? (pourCustomQty ?? 0) : pourQty))) }}</strong>
                            </div>

                            <div class="mbr-form__field">
                                <label class="ops-section-label">Bar</label>
                                <select v-model="pourBar" class="ops-input" required>
                                    <option value="" disabled>Select bar</option>
                                    <option v-for="bar in BAR_NAMES" :key="bar" :value="bar">{{ bar }}</option>
                                </select>
                            </div>

                            <div class="mbr-form__field">
                                <label class="ops-section-label">Served By</label>
                                <input v-model="pourServedBy" class="ops-input" placeholder="Staff name" required />
                            </div>

                            <div class="mbr-modal-form__actions">
                                <button type="button" class="mbr-cancel" @click="closePourModal">Cancel</button>
                                <button type="submit" class="ops-button" :disabled="!pourBar || !pourServedBy || (useCustomQty ? !pourCustomQty : false)">
                                    <span class="material-icon">local_drink</span>
                                    Record Pour
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
        </Transition>
    </OpsPage>
</template>

<style scoped>
.ops-kpi-grid {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: repeat(4, 1fr);
    margin-bottom: calc(var(--ops-gutter) * 2);
}
@media (max-width: 1023px) {
    .ops-kpi-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 500px) {
    .ops-kpi-grid { grid-template-columns: 1fr; }
}

.mbr-kpi-sub {
    display: flex;
    gap: 1rem;
    padding-top: 0.625rem;
    margin-top: 0.625rem;
    border-top: 1px solid var(--ops-border);
}
.mbr-kpi-sub__item {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}
.mbr-kpi-sub__label {
    font-family: var(--ops-font-data);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
}
.mbr-kpi-sub__value {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}
.mbr-kpi-sub__value--ok {
    color: var(--ops-ok);
}
.mbr-kpi-sub__value--critical {
    color: var(--ops-critical);
}

.mbr-layout {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: 1fr;
}
@media (min-width: 900px) {
    .mbr-layout {
        grid-template-columns: 380px 1fr;
        align-items: start;
    }
}

.mbr-forms {
    display: flex;
    flex-direction: column;
    gap: var(--ops-gutter);
}

.mbr-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    position: relative;
    overflow: hidden;
}
.mbr-form::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container), transparent);
}
.mbr-form__header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.mbr-form__header--sub {
    margin-top: 0.25rem;
}
.mbr-form__icon {
    font-size: 1.5rem;
    color: var(--ops-primary);
}
.mbr-form__heading {
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0 !important;
}
.mbr-form__subheading {
    font-family: var(--ops-font-heading);
    font-size: 1rem;
    font-weight: 600;
    margin: 0 !important;
    color: var(--ops-text);
}
.mbr-form__field {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}
.mbr-form__row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
}
.mbr-form__divider {
    height: 1px;
    background: var(--ops-border);
    margin: 0.25rem 0;
}

.mbr-toggle {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    cursor: pointer;
    user-select: none;
}
.mbr-toggle input {
    display: none;
}
.mbr-toggle__track {
    position: relative;
    width: 2.5rem;
    height: 1.375rem;
    border-radius: 999px;
    background: var(--ops-border);
    transition: background 0.2s ease;
    flex-shrink: 0;
}
.mbr-toggle input:checked + .mbr-toggle__track {
    background: var(--ops-primary);
}
.mbr-toggle__thumb {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 1.125rem;
    height: 1.125rem;
    border-radius: 50%;
    background: white;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    transition: transform 0.2s ease;
}
.mbr-toggle input:checked + .mbr-toggle__track .mbr-toggle__thumb {
    transform: translateX(1.125rem);
}
.mbr-toggle__label {
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    color: var(--ops-text);
}

.mbr-duration-row {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.mbr-duration-row__suffix {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    color: var(--ops-text-muted);
    white-space: nowrap;
}

.mbr-input-prefix {
    display: flex;
    align-items: center;
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-md);
    overflow: hidden;
    background: var(--ops-surface);
    transition: border-color 0.2s ease;
}
.mbr-input-prefix:focus-within {
    border-color: var(--ops-primary);
}
.mbr-input-prefix__symbol {
    padding: 0 0.625rem;
    font-family: var(--ops-font-data);
    font-weight: 600;
    font-size: 0.875rem;
    color: var(--ops-text-muted);
    background: var(--ops-surface-container);
    line-height: 2.25rem;
}
.mbr-input-prefix__input {
    border: none !important;
    border-radius: 0 !important;
    flex: 1;
}

.mbr-price-preview {
    padding: 0.625rem 0.75rem;
    background: var(--ops-surface-container-lowest);
    border-radius: var(--ops-radius-md);
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
}
.mbr-price-preview__row {
    display: flex;
    justify-content: space-between;
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    color: var(--ops-text-muted);
}
.mbr-price-preview__row--due {
    color: var(--ops-critical);
    font-weight: 600;
}
.mbr-price-preview__val {
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

.mbr-submit {
    width: 100%;
    padding: 0.75rem;
    font-size: 0.9375rem;
    margin-top: 0.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.375rem;
}

.mbr-cancel {
    width: 100%;
    padding: 0.5rem;
    background: transparent;
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-md);
    color: var(--ops-text-muted);
    cursor: pointer;
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
}
.mbr-cancel:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
}

.mbr-pour-info {
    padding: 0.75rem;
    background: var(--ops-surface-container-lowest);
    border-radius: var(--ops-radius-md);
}
.mbr-pour-info__name {
    font-family: var(--ops-font-heading);
    font-weight: 700;
    font-size: 1rem;
    color: var(--ops-text);
}
.mbr-pour-info__bottle {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    color: var(--ops-text-muted);
    margin-top: 0.125rem;
}
.mbr-pour-info__price {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    color: var(--ops-secondary);
    margin-top: 0.25rem;
    font-weight: 600;
}

.mbr-remaining-bar {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}
.mbr-remaining-bar__track {
    height: 0.5rem;
    border-radius: var(--ops-radius-full);
    background: var(--ops-surface-container-lowest);
    overflow: hidden;
}
.mbr-remaining-bar__fill {
    height: 100%;
    border-radius: var(--ops-radius-full);
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-secondary));
    transition: width 0.4s ease;
}
.mbr-remaining-bar__label {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
    font-variant-numeric: tabular-nums;
}

.mbr-pour-presets {
    display: flex;
    flex-wrap: wrap;
    gap: 0.375rem;
    margin-bottom: 0.25rem;
}
.mbr-pour-chip {
    display: inline-flex;
    align-items: center;
    border: 1px solid var(--ops-border);
    background: transparent;
    color: var(--ops-text-muted);
    border-radius: var(--ops-radius-full);
    padding: 0.3rem 0.9rem;
    cursor: pointer;
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 500;
    transition: all 0.15s ease;
}
.mbr-pour-chip:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
}
.mbr-pour-chip--active {
    background: linear-gradient(135deg, var(--ops-primary), var(--ops-primary-container));
    border-color: var(--ops-primary);
    color: #f8f4ee;
    box-shadow: 0 2px 8px rgba(122, 46, 84, 0.25);
}

.mbr-pour-cost-preview {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.5rem 0.75rem;
    background: rgba(119, 90, 0, 0.08);
    border-radius: var(--ops-radius-md);
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    color: var(--ops-secondary);
}
.mbr-pour-cost-preview .material-icon {
    font-size: 1rem;
}

.mbr-table-wrap {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}
.mbr-table-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--ops-secondary), rgba(197,160,39,0.3), transparent) 1;
}
.mbr-table-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 600;
    margin: 0 !important;
}
.mbr-table-title .material-icon {
    color: var(--ops-primary);
    font-size: 1.25rem;
}
.mbr-search {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    background: var(--ops-surface);
    border: 1px solid var(--ops-border);
    border-radius: 999px;
    padding: 0.25rem 0.75rem;
    flex: 0 1 280px;
    transition: border-color 0.2s ease;
}
.mbr-search:focus-within {
    border-color: var(--ops-primary);
}
.mbr-search__icon {
    font-size: 1rem;
    color: var(--ops-text-muted);
}
.mbr-search__input {
    border: none !important;
    background: transparent !important;
    padding: 0.2rem 0 !important;
    font-size: 0.8rem;
    flex: 1;
    outline: none;
}
.mbr-table-meta {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--ops-text-muted);
}

.mbr-cell-remaining {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.mbr-cell-remaining__bar {
    width: 3.5rem;
    height: 0.375rem;
    border-radius: var(--ops-radius-full);
    background: var(--ops-surface-container-lowest);
    overflow: hidden;
    flex-shrink: 0;
}
.mbr-cell-remaining__fill {
    height: 100%;
    border-radius: var(--ops-radius-full);
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-secondary));
    transition: width 0.3s ease;
}
.mbr-cell-remaining__text {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-variant-numeric: tabular-nums;
}

.mbr-cell-price {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}
.mbr-cell-price__total {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}
.mbr-cell-price__paid {
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    color: var(--ops-ok);
}
.mbr-cell-price__due {
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    color: var(--ops-critical);
    font-weight: 600;
}
.mbr-cell-price__none {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    color: var(--ops-text-muted);
}

.mbr-no-expiry {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    color: var(--ops-ok);
    font-weight: 600;
    font-style: italic;
}

.mbr-badge {
    display: inline-block;
    padding: 0.125rem 0.5rem;
    border-radius: var(--ops-radius-full);
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.mbr-badge--active {
    background: rgba(35, 122, 87, 0.12);
    color: var(--ops-ok);
}
.mbr-badge--warning {
    background: rgba(199, 138, 0, 0.12);
    color: var(--ops-low);
}
.mbr-badge--expired {
    background: rgba(166, 38, 57, 0.12);
    color: var(--ops-critical);
}

.mbr-actions {
    display: flex;
    gap: 0.25rem;
}
.mbr-action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-md);
    background: transparent;
    color: var(--ops-text-muted);
    cursor: pointer;
    transition: all 0.15s ease;
}
.mbr-action-btn:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
    background: rgba(122, 46, 84, 0.06);
}
.mbr-action-btn .material-icon {
    font-size: 1rem;
}
.mbr-action-btn--renew {
    border-color: var(--ops-ok);
    color: var(--ops-ok);
}
.mbr-action-btn--renew:hover {
    background: rgba(35, 122, 87, 0.1);
    border-color: var(--ops-ok);
    color: var(--ops-ok);
}
.mbr-action-btn--delete {
    border-color: var(--ops-critical);
    color: var(--ops-critical);
}
.mbr-action-btn--delete:hover {
    background: rgba(186, 26, 26, 0.1);
    border-color: var(--ops-critical);
    color: var(--ops-critical);
}

.mbr-expand-row td {
    padding: 0 !important;
    border: none !important;
}

.mbr-pour-history {
    padding: 0.75rem 1rem;
    background: var(--ops-surface-container-lowest);
    border-radius: var(--ops-radius-md);
    margin: 0.25rem 0.5rem 0.5rem;
}
.mbr-pour-history__header {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    font-family: var(--ops-font-heading);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--ops-text);
    margin-bottom: 0.5rem;
}
.mbr-pour-history__header .material-icon {
    font-size: 1rem;
    color: var(--ops-primary);
}
.mbr-pour-history__empty {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    color: var(--ops-text-muted);
    padding: 0.5rem 0;
}

.mbr-pour-entry {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.375rem 0;
    border-bottom: 1px solid var(--ops-border);
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
}
.mbr-pour-entry:last-child {
    border-bottom: none;
}
.mbr-pour-entry__qty {
    font-weight: 700;
    color: var(--ops-primary);
    min-width: 3rem;
    font-variant-numeric: tabular-nums;
}
.mbr-pour-entry__cost {
    font-weight: 600;
    color: var(--ops-secondary);
    font-variant-numeric: tabular-nums;
    min-width: 3.5rem;
}
.mbr-pour-entry__bar {
    color: var(--ops-text);
    font-weight: 500;
}
.mbr-pour-entry__by {
    color: var(--ops-text-muted);
    flex: 1;
}
.mbr-pour-entry__date {
    color: var(--ops-text-muted);
    font-variant-numeric: tabular-nums;
}

/* Pour Modal */
.mbr-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(38, 23, 33, 0.55);
    backdrop-filter: blur(4px);
}

.mbr-modal-dialog {
    background: var(--ops-surface);
    border-radius: var(--ops-radius-lg, 1rem);
    box-shadow: 0 20px 60px rgba(94, 23, 61, 0.25), 0 0 0 1px rgba(94, 23, 61, 0.08);
    width: min(28rem, 92vw);
    max-height: 90vh;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    padding: 1.5rem;
}

.mbr-modal-dialog__header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
}
.mbr-modal-dialog__header .material-icon {
    font-size: 1.5rem;
    color: var(--ops-primary);
}
.mbr-modal-dialog__header h2 {
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0 !important;
}

.mbr-modal-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mbr-modal-form__actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
    margin-top: 0.25rem;
}

/* Modal transitions */
.mbr-modal-enter-active {
    transition: opacity 0.2s ease;
}
.mbr-modal-enter-active .mbr-modal-dialog {
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.2s ease;
}
.mbr-modal-leave-active {
    transition: opacity 0.15s ease;
}
.mbr-modal-leave-active .mbr-modal-dialog {
    transition: transform 0.15s ease, opacity 0.15s ease;
}
.mbr-modal-enter-from {
    opacity: 0;
}
.mbr-modal-enter-from .mbr-modal-dialog {
    opacity: 0;
    transform: scale(0.95) translateY(10px);
}
.mbr-modal-leave-to {
    opacity: 0;
}
.mbr-modal-leave-to .mbr-modal-dialog {
    opacity: 0;
    transform: scale(0.95) translateY(10px);
}
</style>
