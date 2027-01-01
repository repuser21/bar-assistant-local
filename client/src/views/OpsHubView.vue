<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsParBadge from "@/components/Inventory/OpsParBadge.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import { parStatus, useInventoryOps, type InventoryItem } from "@/composables/useInventoryOps";

const ops = useInventoryOps();
const low = ref<InventoryItem[]>([]);
const total = ref(0);

const links = [
    { to: "/inventory/counting", label: "Counting", materialIcon: "receipt_long", desc: "Run a stock count", pinned: true },
    { to: "/inventory/waste", label: "Waste Log", materialIcon: "delete_sweep", desc: "Track spillage & breakage", pinned: true },
    { to: "/inventory/valuation", label: "Valuation", materialIcon: "payments", desc: "Portfolio & zone values" },
    { to: "/inventory/ledger", label: "Ledger", materialIcon: "inventory_2", desc: "Full transaction history" },
    { to: "/inventory/pour-cost", label: "Pour Cost", materialIcon: "bar_chart", desc: "Margin & cost analysis" },
    { to: "/inventory/reports", label: "Reports", materialIcon: "assessment", desc: "Variance, low stock & dead inventory", pinned: true },
    { to: "/inventory/bar-sections", label: "Bar Sections", materialIcon: "shelves", desc: "Configure shelf layout & sections" },
    { to: "/inventory/photo-proof", label: "Photo Proof", materialIcon: "photo_camera", desc: "Capture bottle inventory photos" },
    { to: "/inventory/pos-upload", label: "POS Upload", materialIcon: "upload_file", desc: "Import POS consumption reports" },
    { to: "/inventory/membership", label: "Membership", materialIcon: "card_membership", desc: "Multi-bar bottle memberships", pinned: true },
    { to: "/inventory/notifications", label: "Notifications", materialIcon: "notifications", desc: "WhatsApp alerts & stock notifications", pinned: true },
];

const pinnedLinks = computed(() => links.filter(l => l.pinned));

onMounted(async () => {
    await ops.run(async () => {
        low.value = (await ops.getInventory()).data;
        const val = (await ops.getValuation()).data;
        total.value = val.total_items ?? val.items.length;
        await ops.loadNames();
    });
});

const readiness = computed(() => (total.value === 0 ? 100 : Math.round(((total.value - low.value.length) / total.value) * 100)));
const criticalCount = computed(() => low.value.filter(i => parStatus(i) === "critical").length);
const lowCount = computed(() => low.value.filter(i => parStatus(i) === "low").length);
</script>

<template>
    <OpsPage title="Operations Hub">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <div class="ops-hub__banner">
            <div class="ops-hub__banner-bar" aria-hidden="true"></div>
            <div class="ops-hub__banner-content">
                <div class="ops-hub__banner-left">
                    <span class="ops-hub__banner-icon"><span class="material-icon">speed</span></span>
                    <div>
                        <span class="ops-section-label">Par Readiness</span>
                        <span class="ops-hub__banner-desc">Stock health overview</span>
                    </div>
                </div>
                <span class="ops-hub__readiness-value">{{ readiness }}%</span>
            </div>
            <div class="ops-hub__progress-track">
                <div class="ops-hub__progress-fill" :style="{ width: readiness + '%' }" :class="{ 'ops-hub__progress-fill--warn': readiness < 80 }"></div>
            </div>
        </div>

        <div class="ops-kpi-grid">
            <OpsKpiCard label="SKUs in Stock" :value="total" materialIcon="inventory_2" accent="primary" />
            <OpsKpiCard label="Low Stock" :value="lowCount" materialIcon="warning" accent="low" />
            <OpsKpiCard label="Critical" :value="criticalCount" materialIcon="error" accent="critical" />
            <OpsKpiCard label="At Par" :value="total - low.length" materialIcon="check_circle" accent="ok" />
        </div>

        <div class="ops-hub__section-header">
            <h2 class="ops-hub__heading">Par Alerts</h2>
            <span class="ops-hub__section-count">{{ low.length }} items</span>
        </div>
        <div v-if="ops.loading.value" class="ops-hub__empty">
            <span class="material-icon ops-hub__empty-icon">hourglass_empty</span>
            <span>Loading inventory data…</span>
        </div>
        <div v-else-if="low.length === 0" class="ops-hub__empty">
            <span class="material-icon ops-hub__empty-icon">check_circle</span>
            <span>All ingredients are at par.</span>
        </div>
        <div v-for="item in low" :key="item.ingredient_id" class="ops-hub__alert-card ops-card">
            <div class="ops-hub__alert-left">
                <span class="ops-hub__alert-indicator" :class="parStatus(item) === 'critical' ? 'ops-hub__alert-indicator--critical' : ''"></span>
                <div class="ops-hub__alert-info">
                    <span class="ops-hub__alert-name">{{ ops.nameOf(item.ingredient_id) }}</span>
                    <span class="ops-hub__alert-qty ops-mono">{{ item.stock_level?.quantity }} / {{ item.par_level?.reorder_point }} {{ item.par_level?.units }}</span>
                </div>
            </div>
            <OpsParBadge :status="parStatus(item)" />
        </div>

        <div class="ops-hub__section-header">
            <h2 class="ops-hub__heading">Quick Access</h2>
        </div>
        <div class="ops-hub__menu">
            <RouterLink v-for="link in links" :key="link.to" :to="link.to" class="ops-hub__menu-item">
                <span class="ops-hub__menu-icon"><span class="material-icon">{{ link.materialIcon }}</span></span>
                <span class="ops-hub__menu-text">
                    <span class="ops-hub__menu-label">{{ link.label }}</span>
                    <span class="ops-hub__menu-desc">{{ link.desc }}</span>
                </span>
                <span class="material-icon ops-hub__menu-arrow">chevron_right</span>
            </RouterLink>
        </div>

        <nav class="ops-hub__tabs" aria-label="Operations">
            <RouterLink v-for="link in pinnedLinks" :key="link.to" :to="link.to" class="ops-hub__tab">
                <span class="ops-hub__tab-icon"><span class="material-icon">{{ link.materialIcon }}</span></span>
                <span class="ops-hub__tab-label">{{ link.label }}</span>
            </RouterLink>
        </nav>
    </OpsPage>
</template>

<style scoped>
/* Banner — premium card with gradient top bar */
.ops-hub__banner {
    position: relative; overflow: hidden;
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1.5rem 1.75rem 1.25rem;
    margin-bottom: var(--ops-gutter);
    box-shadow: var(--ops-shadow-elevated);
}
.ops-hub__banner-bar {
    position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-secondary), var(--ops-primary));
}
.ops-hub__banner-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1rem;
}
.ops-hub__banner-left {
    display: flex; align-items: center; gap: 0.75rem;
}
.ops-hub__banner-icon {
    display: flex; align-items: center; justify-content: center;
    width: 3rem; height: 3rem; border-radius: var(--ops-radius-lg);
    background: linear-gradient(135deg, var(--ops-primary-tint), rgba(122,46,84,0.15));
    box-shadow: 0 2px 8px rgba(94,23,61,0.1);
}
.ops-hub__banner-icon .material-icon { font-size: 1.5rem; color: var(--ops-primary); }
.ops-hub__banner-desc {
    display: block;
    font-family: var(--ops-font-body); font-size: 0.75rem;
    color: var(--ops-text-muted); margin-top: 0.125rem;
}
.ops-hub__readiness-value {
    font-family: var(--ops-font-data);
    font-size: 2.5rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: var(--ops-primary);
    letter-spacing: -0.02em;
}
.ops-hub__progress-track {
    height: 0.5rem;
    background: var(--ops-surface-container-high);
    border-radius: var(--ops-radius-full);
    overflow: hidden;
}
.ops-hub__progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--ops-ok), #4CAF7A);
    border-radius: var(--ops-radius-full);
    transition: width 0.6s ease;
    box-shadow: 0 0 8px rgba(35, 122, 87, 0.35);
}
.ops-hub__progress-fill--warn {
    background: linear-gradient(90deg, var(--ops-low), #e6c040);
    box-shadow: 0 0 8px rgba(199, 138, 0, 0.35);
}

/* Section headers with gold accent */
.ops-hub__section-header {
    display: flex; align-items: baseline; justify-content: space-between;
    margin: 1.75rem 0 0.875rem; padding-bottom: 0.5rem;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--ops-secondary), rgba(197,160,39,0.3), transparent) 1;
}
.ops-hub__heading {
    font-family: var(--ops-font-heading);
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--ops-text);
    margin: 0;
}
.ops-hub__section-count {
    font-family: var(--ops-font-data); font-size: 0.6875rem;
    font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em;
    color: var(--ops-text-muted);
    padding: 0.125rem 0.5rem;
    background: var(--ops-primary-tint);
    border-radius: var(--ops-radius-full);
}

/* Empty state */
.ops-hub__empty {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    padding: 1.25rem 1.5rem;
    background: linear-gradient(135deg, rgba(35,122,87,0.08), rgba(76,175,122,0.04));
    border: 1px solid rgba(35,122,87,0.15);
    border-radius: var(--ops-radius-lg);
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    color: var(--ops-ok);
}
.ops-hub__empty-icon {
    font-size: 1.5rem;
}

/* Alert cards — improved with indicator bar */
.ops-hub__alert-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.875rem 1.25rem;
    margin-bottom: 0.5rem;
    border-left: none;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.ops-hub__alert-card:hover {
    transform: translateX(2px);
    box-shadow: var(--ops-shadow-elevated);
}
.ops-hub__alert-left {
    display: flex; align-items: center; gap: 0.75rem;
}
.ops-hub__alert-indicator {
    width: 4px; height: 2rem; border-radius: var(--ops-radius-full);
    background: linear-gradient(180deg, var(--ops-low), #e6c040);
    flex-shrink: 0;
}
.ops-hub__alert-indicator--critical {
    background: linear-gradient(180deg, var(--ops-critical), #d44040);
}
.ops-hub__alert-info {
    display: flex; flex-direction: column; gap: 0.125rem;
}
.ops-hub__alert-name {
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--ops-text);
}
.ops-hub__alert-qty {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    font-variant-numeric: tabular-nums;
    color: var(--ops-text-muted);
}

/* Quick Access menu — glassmorphism cards */
.ops-hub__menu {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(14rem, 1fr));
    gap: 0.75rem;
    margin-bottom: var(--ops-gutter);
}
.ops-hub__menu-item {
    position: relative; overflow: hidden;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1.125rem 1.25rem;
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    box-shadow: var(--ops-shadow-pearl);
    text-decoration: none;
    color: var(--ops-text);
    transition: all 0.2s ease;
    backdrop-filter: blur(8px);
}
.ops-hub__menu-item::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-secondary));
    opacity: 0; transition: opacity 0.2s ease;
}
.ops-hub__menu-item:hover {
    border-color: var(--ops-primary);
    box-shadow: var(--ops-shadow-elevated);
    transform: translateY(-2px);
}
.ops-hub__menu-item:hover::before { opacity: 1; }
.ops-hub__menu-item:active {
    transform: scale(0.98) translateY(0);
}
.ops-hub__menu-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 2.75rem;
    height: 2.75rem;
    background: linear-gradient(135deg, var(--ops-primary-tint), rgba(122,46,84,0.12));
    border-radius: var(--ops-radius-lg);
    font-size: 1.25rem;
    flex-shrink: 0;
    transition: background 0.2s ease;
}
.ops-hub__menu-item:hover .ops-hub__menu-icon {
    background: linear-gradient(135deg, rgba(122,46,84,0.15), rgba(122,46,84,0.08));
}
.ops-hub__menu-icon .material-icon { color: var(--ops-primary); }
.ops-hub__menu-text {
    display: flex;
    flex-direction: column;
    flex: 1;
}
.ops-hub__menu-label {
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    font-weight: 600;
}
.ops-hub__menu-desc {
    font-family: var(--ops-font-body);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
    margin-top: 0.125rem;
}
.ops-hub__menu-arrow {
    font-size: 1.25rem;
    color: var(--ops-text-muted);
    transition: transform 0.2s ease, color 0.2s ease;
}
.ops-hub__menu-item:hover .ops-hub__menu-arrow {
    transform: translateX(2px);
    color: var(--ops-primary);
}

/* Mobile bottom tab bar */
.ops-hub__tabs {
    display: none;
}
@media (max-width: 767px) {
    .ops-hub__tabs {
        display: flex;
        justify-content: space-around;
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        height: 5rem;
        padding: 0.5rem 0 0.75rem;
        background: color-mix(in srgb, var(--ops-surface) 92%, transparent);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-top: 1px solid var(--ops-border);
        z-index: 50;
    }
    .ops-hub__tab {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.25rem;
        text-decoration: none;
        color: var(--ops-text-muted);
        font-family: var(--ops-font-data);
        font-size: 0.625rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        transition: color 0.15s ease;
    }
    .ops-hub__tab:hover,
    .ops-hub__tab.router-link-active {
        color: var(--ops-primary);
    }
    .ops-hub__tab-icon {
        font-size: 1.25rem;
    }
    .ops-hub__tab-label {
        line-height: 1;
    }
    .ops-hub__menu {
        grid-template-columns: 1fr;
        padding-bottom: 5.5rem;
    }
    .ops-hub__banner { padding: 1.25rem 1rem 1rem; }
    .ops-hub__readiness-value { font-size: 2rem; }
}
</style>
