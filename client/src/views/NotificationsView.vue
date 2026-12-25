<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsDataTable from "@/components/Inventory/OpsDataTable.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import { useInventoryOps, type SittingValue, type InventoryItem } from "@/composables/useInventoryOps";
import { useServerStorage } from "@/composables/useServerStorage";

type NotificationSettings = {
    enabled: boolean;
    phone: string;
    apikey: string;
    schedule: "daily" | "weekly" | "on-event";
    alerts: {
        low_stock: boolean;
        variance_threshold: number;
        valuation_summary: boolean;
        breakage_alert: boolean;
        membership_expiry: boolean;
    };
};

type NotificationLog = {
    id: string;
    type: string;
    message: string;
    timestamp: string;
    status: "pending" | "sent" | "failed";
};

const settingsStorage = useServerStorage<NotificationSettings>("notification-settings");
const logsStorage = useServerStorage<NotificationLog[]>("notification-logs");

const defaultSettings: NotificationSettings = {
    enabled: false,
    phone: "",
    apikey: "",
    schedule: "daily",
    alerts: {
        low_stock: true,
        variance_threshold: 10,
        valuation_summary: true,
        breakage_alert: true,
        membership_expiry: false,
    },
};

const ops = useInventoryOps();
const valuation = ref<SittingValue | null>(null);
const lowStock = ref<InventoryItem[]>([]);
const settings = ref<NotificationSettings>({ ...defaultSettings, alerts: { ...defaultSettings.alerts } });
const logs = ref<NotificationLog[]>([]);
const previewMessages = ref<{ type: string; text: string }[]>([]);
const saved = ref(false);

async function loadSettings() {
    const loaded = await settingsStorage.load();
    if (loaded) settings.value = loaded;
}

async function loadLogs() {
    const loaded = await logsStorage.load();
    if (loaded) logs.value = loaded;
}

async function saveSettings() {
    await settingsStorage.save(settings.value);
    saved.value = true;
    setTimeout(() => { saved.value = false; }, 2000);
}

async function addLog(type: string, message: string, status: "pending" | "sent" | "failed" = "pending") {
    const entry: NotificationLog = {
        id: `notif-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
        type,
        message,
        timestamp: new Date().toISOString(),
        status,
    };
    logs.value.unshift(entry);
    await logsStorage.save(logs.value);
}

onMounted(async () => {
    await loadSettings();
    await loadLogs();
    await ops.run(async () => {
        valuation.value = (await ops.getValuation()).data;
        lowStock.value = (await ops.getInventory()).data;
        await ops.loadNames();
    });
});

const scheduleOptions = [
    { value: "daily", label: "Daily", icon: "today" },
    { value: "weekly", label: "Weekly", icon: "date_range" },
    { value: "on-event", label: "On Event", icon: "notification_important" },
] as const;

const alertTypes = [
    { key: "low_stock" as const, label: "Low Stock Alert", icon: "inventory_2", desc: "Get notified when items drop below reorder point" },
    { key: "valuation_summary" as const, label: "Valuation Summary", icon: "payments", desc: "Receive daily/weekly stock valuation report" },
    { key: "breakage_alert" as const, label: "Breakage Alert", icon: "broken_image", desc: "Instant alert on breakage incidents" },
    { key: "membership_expiry" as const, label: "Membership Expiry", icon: "card_membership", desc: "Alert when bottle memberships are expiring" },
];

const sentCount = computed(() => logs.value.filter((l) => l.status === "sent").length);
const activeAlerts = computed(() => {
    if (!settings.value.enabled) return 0;
    let count = 0;
    if (settings.value.alerts.low_stock) count++;
    if (settings.value.alerts.valuation_summary) count++;
    if (settings.value.alerts.breakage_alert) count++;
    if (settings.value.alerts.membership_expiry) count++;
    if (settings.value.alerts.variance_threshold > 0) count++;
    return count;
});
const lastNotification = computed(() => {
    if (logs.value.length === 0) return "Never";
    return logs.value[0].timestamp.slice(0, 10);
});
const pendingCount = computed(() => logs.value.filter((l) => l.status === "pending").length);

const logRows = computed(() =>
    logs.value.map((log) => ({
        id: log.id,
        type: log.type,
        message: log.message.length > 60 ? log.message.slice(0, 57) + "..." : log.message,
        timestamp: log.timestamp.slice(0, 16).replace("T", " "),
        status: log.status,
    })),
);

const sending = ref(false);

async function sendNotification(type: string, message: string): Promise<boolean> {
    if (!settings.value.phone || !settings.value.apikey) return false;
    try {
        const resp = await fetch("http://localhost:8083/whatsapp/send", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                phone: settings.value.phone,
                apikey: settings.value.apikey,
                message,
            }),
        });
        const data = await resp.json();
        return data.ok === true;
    } catch {
        return false;
    }
}

function generatePreview() {
    const msgs: { type: string; text: string }[] = [];
    const totalVal = valuation.value?.total_value.formatted ?? "$0.00";
    const totalItems = valuation.value?.items.length ?? 0;
    const totalBottles = valuation.value?.total_bottles ?? 0;
    const lowCount = lowStock.value.length;

    if (settings.value.alerts.valuation_summary) {
        msgs.push({
            type: "Valuation Summary",
            text: `📊 *Stock Valuation Report*\n\nTotal Value: ${totalVal}\nSKUs Tracked: ${totalItems}\nTotal Bottles: ${totalBottles}\n\n_Generated ${new Date().toLocaleDateString()}_`,
        });
    }

    if (settings.value.alerts.low_stock && lowCount > 0) {
        const names = lowStock.value.slice(0, 5).map((i) => `• ${ops.nameOf(i.ingredient_id)}`).join("\n");
        msgs.push({
            type: "Low Stock Alert",
            text: `⚠️ *Low Stock Alert*\n\n${lowCount} items below reorder point:\n${names}${lowCount > 5 ? `\n...and ${lowCount - 5} more` : ""}\n\n_Action required_`,
        });
    }

    if (settings.value.alerts.breakage_alert) {
        msgs.push({
            type: "Breakage Alert",
            text: `🔴 *Breakage Incident*\n\nItem: [Sample Item]\nQuantity Lost: 750ml\nEstimated Cost: $45.00\n\n_Logged by staff_`,
        });
    }

    if (settings.value.alerts.membership_expiry) {
        msgs.push({
            type: "Membership Expiry",
            text: `🎫 *Membership Expiring*\n\nMember: [Sample Member]\nBottle: Royal Stag 750ml\nRemaining: 2 shots\nExpires: ${new Date(Date.now() + 7 * 86400000).toLocaleDateString()}\n\n_Send renewal reminder_`,
        });
    }

    if (msgs.length === 0) {
        msgs.push({
            type: "Info",
            text: "ℹ️ Enable at least one alert type to see a preview.",
        });
    }

    previewMessages.value = msgs;
}

async function sendAllPreviews() {
    if (!settings.value.phone || !settings.value.apikey) {
        previewMessages.value = [{ type: "Error", text: "Please enter your WhatsApp number and CallMeBot API key first." }];
        return;
    }
    if (previewMessages.value.length === 0) {
        generatePreview();
    }
    sending.value = true;
    for (const msg of previewMessages.value) {
        if (msg.type === "Info" || msg.type === "Error") continue;
        const ok = await sendNotification(msg.type, msg.text);
        addLog(msg.type, msg.text.replace(/\n/g, " ").slice(0, 120), ok ? "sent" : "failed");
    }
    sending.value = false;
}
</script>

<template>
    <OpsPage title="WhatsApp Notifications">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <div class="ops-kpi-grid">
            <OpsKpiCard materialIcon="send" label="Notifications Sent" :value="sentCount" accent="primary">
                <div class="notif-kpi-sub">
                    <div class="notif-kpi-sub__item">
                        <span class="notif-kpi-sub__label">All Time</span>
                        <span class="notif-kpi-sub__value">{{ sentCount }} delivered</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="notifications_active" label="Alerts Active" :value="activeAlerts" accent="secondary">
                <div class="notif-kpi-sub">
                    <div class="notif-kpi-sub__item">
                        <span class="notif-kpi-sub__label">Status</span>
                        <span class="notif-kpi-sub__value" :class="{ 'notif-kpi-sub__value--ok': settings.enabled }">
                            {{ settings.enabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="schedule" label="Last Notification" :value="lastNotification" accent="low">
                <div class="notif-kpi-sub">
                    <div class="notif-kpi-sub__item">
                        <span class="notif-kpi-sub__label">Schedule</span>
                        <span class="notif-kpi-sub__value">{{ settings.schedule }}</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="pending" label="Pending" :value="pendingCount" accent="critical">
                <div class="notif-kpi-sub">
                    <div class="notif-kpi-sub__item">
                        <span class="notif-kpi-sub__label">Queue</span>
                        <span class="notif-kpi-sub__value">{{ pendingCount }} waiting</span>
                    </div>
                </div>
            </OpsKpiCard>
        </div>

        <div class="notif-layout">
            <section class="ops-card notif-settings">
                <div class="notif-settings__header">
                    <span class="material-icon notif-settings__icon">settings</span>
                    <h2 class="notif-settings__heading">Notification Settings</h2>
                </div>

                <div class="notif-toggle-row">
                    <label class="notif-toggle">
                        <input type="checkbox" v-model="settings.enabled" class="notif-toggle__input" />
                        <span class="notif-toggle__slider"></span>
                        <span class="notif-toggle__label">{{ settings.enabled ? 'Notifications Enabled' : 'Notifications Disabled' }}</span>
                    </label>
                </div>

                <div class="notif-field">
                    <label class="ops-section-label">WhatsApp Number</label>
                    <div class="notif-phone-wrap">
                        <span class="material-icon notif-phone-wrap__icon">phone</span>
                        <input
                            v-model="settings.phone"
                            type="tel"
                            class="ops-input notif-phone-wrap__input"
                            placeholder="+91 98765 43210"
                        />
                    </div>
                </div>

                <div class="notif-field">
                    <label class="ops-section-label">CallMeBot API Key</label>
                    <div class="notif-phone-wrap">
                        <span class="material-icon notif-phone-wrap__icon">key</span>
                        <input
                            v-model="settings.apikey"
                            type="text"
                            class="ops-input notif-phone-wrap__input"
                            placeholder="Your CallMeBot API key"
                        />
                    </div>
                    <p class="notif-hint">
                        Send <strong>"I allow callmebot to send me messages"</strong> to
                        <strong>+34 644 71 98 38</strong> on WhatsApp to get your API key.
                    </p>
                </div>

                <div class="notif-field">
                    <label class="ops-section-label">Schedule</label>
                    <div class="notif-chips">
                        <button
                            v-for="opt in scheduleOptions"
                            :key="opt.value"
                            type="button"
                            class="notif-chip"
                            :class="{ 'notif-chip--active': settings.schedule === opt.value }"
                            @click="settings.schedule = opt.value"
                        >
                            <span class="material-icon notif-chip__icon">{{ opt.icon }}</span>
                            {{ opt.label }}
                        </button>
                    </div>
                </div>

                <div class="notif-field">
                    <label class="ops-section-label">Alert Types</label>
                    <div class="notif-alert-list">
                        <label v-for="alert in alertTypes" :key="alert.key" class="notif-alert-item">
                            <div class="notif-alert-item__left">
                                <input
                                    type="checkbox"
                                    v-model="settings.alerts[alert.key]"
                                    class="notif-alert-item__check"
                                />
                                <span class="material-icon notif-alert-item__icon">{{ alert.icon }}</span>
                                <div class="notif-alert-item__text">
                                    <span class="notif-alert-item__label">{{ alert.label }}</span>
                                    <span class="notif-alert-item__desc">{{ alert.desc }}</span>
                                </div>
                            </div>
                        </label>

                        <div class="notif-alert-item notif-alert-item--variance">
                            <div class="notif-alert-item__left">
                                <span class="material-icon notif-alert-item__icon">trending_up</span>
                                <div class="notif-alert-item__text">
                                    <span class="notif-alert-item__label">Variance Alert</span>
                                    <span class="notif-alert-item__desc">Alert when variance exceeds threshold</span>
                                </div>
                            </div>
                            <div class="notif-variance-input">
                                <input
                                    v-model.number="settings.alerts.variance_threshold"
                                    type="number"
                                    min="0"
                                    max="100"
                                    class="ops-input notif-variance-input__field"
                                />
                                <span class="notif-variance-input__suffix">%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="notif-actions">
                    <button class="ops-btn ops-btn--primary" @click="saveSettings">
                        <span class="material-icon">save</span>
                        Save Settings
                    </button>
                    <transition name="fade">
                        <span v-if="saved" class="notif-saved-msg">Settings saved</span>
                    </transition>
                </div>
            </section>

            <section class="ops-card notif-preview-section">
                <div class="notif-settings__header">
                    <span class="material-icon notif-settings__icon">visibility</span>
                    <h2 class="notif-settings__heading">Message Preview</h2>
                </div>
                <p class="notif-preview-hint">Generate a preview based on your current inventory data and alert settings.</p>
                <div class="notif-preview-actions">
                    <button class="ops-btn ops-btn--secondary" @click="generatePreview">
                        <span class="material-icon">auto_awesome</span>
                        Generate Preview
                    </button>
                    <button
                        class="ops-btn ops-btn--primary"
                        :disabled="sending || !settings.phone || !settings.apikey || previewMessages.length === 0"
                        @click="sendAllPreviews"
                    >
                        <span class="material-icon">{{ sending ? 'hourglass_empty' : 'send' }}</span>
                        {{ sending ? 'Sending...' : 'Send via WhatsApp' }}
                    </button>
                </div>

                <div v-if="previewMessages.length" class="notif-bubble-list">
                    <div v-for="(msg, idx) in previewMessages" :key="idx" class="notif-bubble">
                        <div class="notif-bubble__header">
                            <span class="notif-bubble__type">{{ msg.type }}</span>
                        </div>
                        <div class="notif-bubble__body">
                            <pre class="notif-bubble__text">{{ msg.text }}</pre>
                        </div>
                        <div class="notif-bubble__tail"></div>
                    </div>
                </div>
            </section>
        </div>

        <section class="notif-log-section">
            <div class="notif-section-header">
                <h2 class="notif-section-header__title">
                    <span class="material-icon">history</span>
                    Notification Log
                </h2>
                <span class="notif-section-header__meta">{{ logs.length }} entries</span>
            </div>
            <OpsDataTable
                :columns="[
                    { key: 'type', label: 'Type', sortable: true },
                    { key: 'message', label: 'Message' },
                    { key: 'timestamp', label: 'Time', sortable: true },
                    { key: 'status', label: 'Status', sortable: true },
                ]"
                :rows="logRows"
                :page-size="10"
            >
                <template #cell-type="{ row }">
                    <span class="notif-type-badge">{{ row.type }}</span>
                </template>
                <template #cell-status="{ row }">
                    <span
                        class="ops-badge"
                        :class="{
                            'ops-badge--ok': row.status === 'sent',
                            'ops-badge--low': row.status === 'pending',
                            'ops-badge--critical': row.status === 'failed',
                        }"
                    >
                        {{ row.status }}
                    </span>
                </template>
            </OpsDataTable>
        </section>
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

.notif-kpi-sub {
    display: flex;
    gap: 1rem;
    padding-top: 0.625rem;
    margin-top: 0.625rem;
    border-top: 1px solid var(--ops-border);
}
.notif-kpi-sub__item { display: flex; flex-direction: column; gap: 0.125rem; }
.notif-kpi-sub__label {
    font-family: var(--ops-font-data);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
}
.notif-kpi-sub__value {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
}
.notif-kpi-sub__value--ok { color: var(--ops-ok); }

.notif-layout {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: 1fr 1fr;
    margin-bottom: calc(var(--ops-gutter) * 2);
}
@media (max-width: 900px) {
    .notif-layout { grid-template-columns: 1fr; }
}

.notif-settings {
    padding: 1.5rem;
}
.notif-settings__header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1.25rem;
}
.notif-settings__icon {
    font-size: 1.25rem;
    color: var(--ops-primary);
}
.notif-settings__heading {
    font-family: var(--ops-font-heading);
    font-size: 1.125rem;
    font-weight: 700;
    margin: 0;
    color: var(--ops-text);
}

.notif-toggle-row {
    margin-bottom: 1.25rem;
}
.notif-toggle {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
}
.notif-toggle__input {
    display: none;
}
.notif-toggle__slider {
    position: relative;
    width: 44px;
    height: 24px;
    background: var(--ops-surface-container);
    border-radius: 12px;
    transition: background 0.2s ease;
    flex-shrink: 0;
}
.notif-toggle__slider::after {
    content: '';
    position: absolute;
    top: 2px;
    left: 2px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: var(--ops-text-muted);
    transition: transform 0.2s ease, background 0.2s ease;
}
.notif-toggle__input:checked + .notif-toggle__slider {
    background: var(--ops-primary);
}
.notif-toggle__input:checked + .notif-toggle__slider::after {
    transform: translateX(20px);
    background: var(--ops-surface-container-lowest);
}
.notif-toggle__label {
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--ops-text);
}

.notif-field {
    margin-bottom: 1.25rem;
}
.notif-phone-wrap {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.notif-phone-wrap__icon {
    font-size: 1.125rem;
    color: var(--ops-text-muted);
}
.notif-phone-wrap__input {
    flex: 1;
}
.notif-hint {
    font-size: 0.75rem;
    color: var(--ops-text-muted);
    margin-top: 0.375rem;
    line-height: 1.4;
}
.notif-preview-actions {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.notif-chips {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
.notif-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.5rem 1rem;
    border-radius: var(--ops-radius-full);
    border: 1px solid var(--ops-border);
    background: var(--ops-surface-container);
    color: var(--ops-text-muted);
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}
.notif-chip__icon { font-size: 1rem; }
.notif-chip--active {
    background: var(--ops-primary);
    color: var(--ops-on-primary, #fff);
    border-color: var(--ops-primary);
}

.notif-alert-list {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}
.notif-alert-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.75rem 1rem;
    border-radius: var(--ops-radius-lg, 12px);
    background: var(--ops-surface-container-lowest);
    border: 1px solid var(--ops-border);
    cursor: pointer;
    transition: background 0.15s ease;
}
.notif-alert-item:hover {
    background: var(--ops-surface-container);
}
.notif-alert-item__left {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.notif-alert-item__check {
    width: 18px;
    height: 18px;
    accent-color: var(--ops-primary);
}
.notif-alert-item__icon {
    font-size: 1.25rem;
    color: var(--ops-primary);
}
.notif-alert-item__text {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}
.notif-alert-item__label {
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--ops-text);
}
.notif-alert-item__desc {
    font-family: var(--ops-font-body);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
}

.notif-alert-item--variance {
    cursor: default;
}

.notif-variance-input {
    display: flex;
    align-items: center;
    gap: 0.25rem;
}
.notif-variance-input__field {
    width: 60px;
    text-align: center;
}
.notif-variance-input__suffix {
    font-family: var(--ops-font-data);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--ops-text-muted);
}

.notif-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-top: 0.5rem;
}
.notif-saved-msg {
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-ok);
}

.notif-preview-section {
    padding: 1.5rem;
}
.notif-preview-hint {
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    color: var(--ops-text-muted);
    margin-bottom: 1rem;
}

.notif-bubble-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-top: 1.25rem;
}
.notif-bubble {
    position: relative;
    background: #dcf8c6;
    border-radius: 12px 12px 12px 0;
    padding: 0.75rem 1rem;
    max-width: 100%;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}
.dark-theme .notif-bubble {
    background: #1a3a2a;
}
.notif-bubble__header {
    margin-bottom: 0.375rem;
}
.notif-bubble__type {
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #075e54;
}
.dark-theme .notif-bubble__type {
    color: #25d366;
}
.notif-bubble__body {
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    color: var(--ops-text);
    line-height: 1.5;
}
.dark-theme .notif-bubble__body {
    color: var(--ops-text-muted);
}
.notif-bubble__text {
    margin: 0;
    white-space: pre-wrap;
    font-family: inherit;
    font-size: inherit;
    color: inherit;
    background: none;
    border: none;
    padding: 0;
}
.notif-bubble__tail {
    position: absolute;
    bottom: 0;
    left: -6px;
    width: 12px;
    height: 12px;
    background: #dcf8c6;
    clip-path: polygon(100% 0, 100% 100%, 0 100%);
}
.dark-theme .notif-bubble__tail {
    background: #1a3a2a;
}

.notif-log-section {
    margin-bottom: calc(var(--ops-gutter) * 2);
}
.notif-section-header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--ops-secondary), rgba(197,160,39,0.3), transparent) 1;
}
.notif-section-header__title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0;
}
.notif-section-header__title .material-icon {
    font-size: 1.25rem;
    color: var(--ops-primary);
}
.notif-section-header__meta {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--ops-text-muted);
}

.notif-type-badge {
    display: inline-block;
    padding: 0.1875rem 0.625rem;
    border-radius: var(--ops-radius-full);
    background: var(--ops-primary-container);
    color: var(--ops-primary);
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.ops-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.625rem 1.25rem;
    border-radius: var(--ops-radius-full);
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: all 0.2s ease;
}
.ops-btn--primary {
    background: var(--ops-primary);
    color: var(--ops-on-primary, #fff);
}
.ops-btn--primary:hover {
    filter: brightness(1.1);
}
.ops-btn--secondary {
    background: var(--ops-surface-container);
    color: var(--ops-text);
    border: 1px solid var(--ops-border);
}
.ops-btn--secondary:hover {
    background: var(--ops-surface-container-lowest);
}
.ops-btn .material-icon {
    font-size: 1.125rem;
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
