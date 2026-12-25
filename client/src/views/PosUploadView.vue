<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import OpsDataTable from "@/components/Inventory/OpsDataTable.vue";
import { useInventoryOps, type SittingValue } from "@/composables/useInventoryOps";
import { useServerStorage } from "@/composables/useServerStorage";

type PosItem = {
    ingredient_name: string;
    ingredient_id: number | null;
    quantity_sold: number;
    units: string;
    revenue: number;
};

type PosReport = {
    id: string;
    filename: string;
    uploadedAt: string;
    items: PosItem[];
};

const ops = useInventoryOps();
const valuation = ref<SittingValue | null>(null);
const reports = ref<PosReport[]>([]);
const dragOver = ref(false);
const parsing = ref(false);
const pendingItems = ref<PosItem[]>([]);
const pendingFilename = ref("");
const activeTab = ref<"upload" | "history">("upload");

const reportsStorage = useServerStorage<PosReport[]>("pos-reports");
const posDataStorage = useServerStorage<{ ingredient_id: number; quantity: number }[]>("bartrack_pos_data");

async function loadReports() {
    reports.value = await reportsStorage.load() ?? [];
}

async function saveReports() {
    await reportsStorage.save(reports.value);
    await syncPosDataForReports();
}

async function syncPosDataForReports() {
    const allItems: { ingredient_id: number; quantity: number }[] = [];
    for (const report of reports.value) {
        for (const item of report.items) {
            if (item.ingredient_id) {
                allItems.push({ ingredient_id: item.ingredient_id, quantity: item.quantity_sold });
            }
        }
    }
    await posDataStorage.save(allItems);
}

onMounted(async () => {
    await loadReports();
    await syncPosDataForReports();
    await ops.run(async () => {
        valuation.value = (await ops.getValuation()).data;
        await ops.loadNames();
    });
});

const ingredientOptions = computed(() => {
    const entries: { id: number; name: string }[] = [];
    for (const [idStr, name] of Object.entries(ops.names.value)) {
        entries.push({ id: Number(idStr), name });
    }
    entries.sort((a, b) => a.name.localeCompare(b.name));
    return entries;
});

const totalReports = computed(() => reports.value.length);
const totalItems = computed(() => reports.value.reduce((s, r) => s + r.items.length, 0));
const lastUpload = computed(() => {
    if (reports.value.length === 0) return "—";
    const sorted = [...reports.value].sort((a, b) => b.uploadedAt.localeCompare(a.uploadedAt));
    return new Date(sorted[0].uploadedAt).toLocaleDateString();
});
const matchedItems = computed(() => reports.value.reduce((s, r) => s + r.items.filter((i) => i.ingredient_id !== null).length, 0));

function parseCsvLine(line: string): string[] {
    const fields: string[] = [];
    let current = "";
    let inQuotes = false;
    for (let i = 0; i < line.length; i++) {
        const ch = line[i];
        if (inQuotes) {
            if (ch === '"' && line[i + 1] === '"') {
                current += '"';
                i++;
            } else if (ch === '"') {
                inQuotes = false;
            } else {
                current += ch;
            }
        } else if (ch === '"') {
            inQuotes = true;
        } else if (ch === ",") {
            fields.push(current.trim());
            current = "";
        } else {
            current += ch;
        }
    }
    fields.push(current.trim());
    return fields;
}

function similarity(a: string, b: string): number {
    const al = a.toLowerCase();
    const bl = b.toLowerCase();
    if (al === bl) return 1;
    if (al.includes(bl) || bl.includes(al)) return 0.7;
    const aWords = al.split(/\s+/);
    const bWords = bl.split(/\s+/);
    const common = aWords.filter((w) => bWords.some((bw) => bw.includes(w) || w.includes(bw))).length;
    return common / Math.max(aWords.length, bWords.length);
}

function autoMatch(name: string): number | null {
    let bestId: number | null = null;
    let bestScore = 0.4;
    for (const opt of ingredientOptions.value) {
        const score = similarity(name, opt.name);
        if (score > bestScore) {
            bestScore = score;
            bestId = opt.id;
        }
    }
    return bestId;
}

function handleFile(file: File) {
    if (!file.name.endsWith(".csv")) return;
    parsing.value = true;
    pendingFilename.value = file.name;
    const reader = new FileReader();
    reader.onload = (e) => {
        const text = e.target?.result as string;
        const lines = text.split(/\r?\n/).filter((l) => l.trim());
        if (lines.length < 2) {
            parsing.value = false;
            return;
        }
        const items: PosItem[] = [];
        for (let i = 1; i < lines.length; i++) {
            const cols = parseCsvLine(lines[i]);
            if (cols.length < 2) continue;
            items.push({
                ingredient_name: cols[0] || "",
                ingredient_id: autoMatch(cols[0] || ""),
                quantity_sold: parseFloat(cols[1]) || 0,
                units: cols[2] || "ml",
                revenue: parseFloat(cols[3]) || 0,
            });
        }
        pendingItems.value = items;
        parsing.value = false;
    };
    reader.readAsText(file);
}

function onDrop(e: DragEvent) {
    dragOver.value = false;
    const file = e.dataTransfer?.files[0];
    if (file) handleFile(file);
}

function onFileInput(e: Event) {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0];
    if (file) handleFile(file);
    input.value = "";
}

function updateMatch(index: number, ingredientId: number | null) {
    pendingItems.value[index].ingredient_id = ingredientId;
}

function saveMapping() {
    const report: PosReport = {
        id: Date.now().toString(36) + Math.random().toString(36).slice(2, 6),
        filename: pendingFilename.value,
        uploadedAt: new Date().toISOString(),
        items: [...pendingItems.value],
    };
    reports.value.unshift(report);
    saveReports();
    pendingItems.value = [];
    pendingFilename.value = "";
}

function deleteReport(id: string) {
    reports.value = reports.value.filter((r) => r.id !== id);
    saveReports();
}

const historyRows = computed(() =>
    reports.value.map((r) => ({
        id: r.id,
        filename: r.filename,
        date: new Date(r.uploadedAt).toLocaleString(),
        items: r.items.length,
        matched: r.items.filter((i) => i.ingredient_id !== null).length,
        revenue: r.items.reduce((s, i) => s + i.revenue, 0).toFixed(2),
    })),
);
</script>

<template>
    <OpsPage title="POS Consumption Upload">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <div class="pos-kpi-row">
            <OpsKpiCard materialIcon="upload_file" label="Reports Uploaded" :value="totalReports" accent="primary" />
            <OpsKpiCard materialIcon="inventory_2" label="Total Items Tracked" :value="totalItems" accent="secondary" />
            <OpsKpiCard materialIcon="calendar_today" label="Last Upload" :value="lastUpload" accent="primary" />
            <OpsKpiCard materialIcon="link" label="Matched Items" :value="matchedItems" accent="ok" />
        </div>

        <div class="pos-tabs">
            <button :class="['pos-tab', { 'pos-tab--active': activeTab === 'upload' }]" @click="activeTab = 'upload'">
                <span class="material-icon">cloud_upload</span> Upload
            </button>
            <button :class="['pos-tab', { 'pos-tab--active': activeTab === 'history' }]" @click="activeTab = 'history'">
                <span class="material-icon">history</span> History ({{ totalReports }})
            </button>
        </div>

        <section v-if="activeTab === 'upload'" class="pos-section">
            <div
                class="pos-drop-zone"
                :class="{ 'pos-drop-zone--over': dragOver }"
                @dragover.prevent="dragOver = true"
                @dragleave="dragOver = false"
                @drop.prevent="onDrop"
            >
                <span class="material-icon pos-drop-zone__icon">cloud_upload</span>
                <p class="pos-drop-zone__title">Drag & drop a CSV file here</p>
                <p class="pos-drop-zone__sub">or click to browse</p>
                <input type="file" accept=".csv" class="pos-drop-zone__input" @change="onFileInput" />
            </div>

            <div class="pos-format-guide">
                <span class="material-icon">info</span>
                <div>
                    <strong>Expected CSV format:</strong>
                    <code>Item Name, Quantity Sold, Units, Revenue</code>
                </div>
            </div>

            <div v-if="parsing" class="pos-parsing">
                <span class="material-icon pos-spin">sync</span> Parsing file...
            </div>

            <div v-if="pendingItems.length > 0" class="pos-mapping">
                <div class="pos-mapping__header">
                    <h3 class="pos-mapping__title">
                        <span class="material-icon">compare_arrows</span>
                        Map POS Items to Inventory — {{ pendingFilename }}
                    </h3>
                    <span class="pos-mapping__count">{{ pendingItems.length }} items</span>
                </div>

                <div class="pos-mapping-table-wrap">
                    <table class="pos-mapping-table">
                        <thead>
                            <tr>
                                <th>POS Item Name</th>
                                <th>Match to Ingredient</th>
                                <th>Qty Sold</th>
                                <th>Units</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, idx) in pendingItems" :key="idx">
                                <td class="pos-mapping-table__name">{{ item.ingredient_name }}</td>
                                <td>
                                    <select
                                        class="pos-select"
                                        :value="item.ingredient_id ?? ''"
                                        @change="updateMatch(idx, ($event.target as HTMLSelectElement).value ? Number(($event.target as HTMLSelectElement).value) : null)"
                                    >
                                        <option value="">— Unmapped —</option>
                                        <option v-for="opt in ingredientOptions" :key="opt.id" :value="opt.id">{{ opt.name }}</option>
                                    </select>
                                </td>
                                <td class="pos-mapping-table__num">{{ item.quantity_sold }}</td>
                                <td>{{ item.units }}</td>
                                <td class="pos-mapping-table__num">${{ item.revenue.toFixed(2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="pos-mapping__actions">
                    <button class="pos-btn pos-btn--secondary" @click="pendingItems = []; pendingFilename = ''">Cancel</button>
                    <button class="pos-btn pos-btn--primary" @click="saveMapping">
                        <span class="material-icon">save</span> Save Mapping
                    </button>
                </div>
            </div>
        </section>

        <section v-if="activeTab === 'history'" class="pos-section">
            <div v-if="reports.length === 0" class="pos-empty">
                <span class="material-icon">inbox</span>
                <p>No reports uploaded yet</p>
            </div>
            <OpsDataTable
                v-else
                :columns="[
                    { key: 'filename', label: 'File', sortable: true },
                    { key: 'date', label: 'Uploaded', sortable: true },
                    { key: 'items', label: 'Items', sortable: true },
                    { key: 'matched', label: 'Matched', sortable: true },
                    { key: 'revenue', label: 'Revenue', sortable: true },
                    { key: 'actions', label: '' },
                ]"
                :rows="historyRows"
                :page-size="10"
            >
                <template #cell-matched="{ row }">
                    <span :class="['ops-badge', row.matched === row.items ? 'ops-badge--ok' : 'ops-badge--low']">
                        {{ row.matched }}/{{ row.items }}
                    </span>
                </template>
                <template #cell-revenue="{ row }">
                    <span class="pos-revenue">${{ row.revenue }}</span>
                </template>
                <template #cell-actions="{ row }">
                    <button class="pos-btn-icon" title="Delete" @click="deleteReport(row.id)">
                        <span class="material-icon">delete</span>
                    </button>
                </template>
            </OpsDataTable>
        </section>
    </OpsPage>
</template>

<style scoped>
.pos-kpi-row {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: repeat(4, 1fr);
    margin-bottom: calc(var(--ops-gutter) * 2);
}

@media (max-width: 1023px) {
    .pos-kpi-row { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 480px) {
    .pos-kpi-row { grid-template-columns: 1fr; }
}

.pos-tabs {
    display: flex;
    gap: 0.25rem;
    margin-bottom: 1.5rem;
    border-bottom: 2px solid var(--ops-border);
    padding-bottom: 0;
}

.pos-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.625rem 1.25rem;
    border: none;
    background: none;
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--ops-text-muted);
    cursor: pointer;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    transition: color 0.2s, border-color 0.2s;
}
.pos-tab .material-icon { font-size: 1.125rem; }
.pos-tab:hover { color: var(--ops-text); }
.pos-tab--active {
    color: var(--ops-primary);
    border-bottom-color: var(--ops-primary);
}

.pos-section { margin-bottom: 2rem; }

.pos-drop-zone {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 3rem 2rem;
    border: 2px dashed var(--ops-border);
    border-radius: var(--ops-radius-xl);
    background: var(--ops-surface-container-lowest);
    cursor: pointer;
    transition: border-color 0.2s, background 0.2s;
}
.pos-drop-zone:hover,
.pos-drop-zone--over {
    border-color: var(--ops-primary);
    background: var(--ops-primary-container);
}

.pos-drop-zone__icon {
    font-size: 3rem;
    color: var(--ops-primary);
    opacity: 0.6;
}
.pos-drop-zone__title {
    font-family: var(--ops-font-heading);
    font-size: 1.0625rem;
    font-weight: 600;
    color: var(--ops-text);
    margin: 0;
}
.pos-drop-zone__sub {
    font-size: 0.8125rem;
    color: var(--ops-text-muted);
    margin: 0;
}
.pos-drop-zone__input {
    position: absolute;
    inset: 0;
    opacity: 0;
    cursor: pointer;
}

.pos-format-guide {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    margin-top: 1rem;
    padding: 0.75rem 1rem;
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-lg);
    font-size: 0.8125rem;
    color: var(--ops-text-muted);
}
.pos-format-guide .material-icon {
    color: var(--ops-primary);
    font-size: 1.125rem;
}
.pos-format-guide code {
    display: inline-block;
    margin-top: 0.25rem;
    padding: 0.125rem 0.5rem;
    background: var(--ops-surface-container-lowest);
    border-radius: var(--ops-radius-sm);
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
}

.pos-parsing {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    justify-content: center;
    padding: 2rem;
    color: var(--ops-text-muted);
    font-size: 0.875rem;
}

@keyframes spin { to { transform: rotate(360deg); } }
.pos-spin { animation: spin 1s linear infinite; }

.pos-mapping {
    margin-top: 1.5rem;
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    overflow: hidden;
}

.pos-mapping__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--ops-border);
}
.pos-mapping__title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
    font-size: 1rem;
    font-weight: 700;
    margin: 0;
    color: var(--ops-text);
}
.pos-mapping__title .material-icon {
    color: var(--ops-primary);
    font-size: 1.125rem;
}
.pos-mapping__count {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
}

.pos-mapping-table-wrap {
    overflow-x: auto;
}

.pos-mapping-table {
    width: 100%;
    border-collapse: collapse;
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
}
.pos-mapping-table th {
    text-align: left;
    padding: 0.625rem 1rem;
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--ops-text-muted);
    background: var(--ops-surface-container-lowest);
    border-bottom: 1px solid var(--ops-border);
}
.pos-mapping-table td {
    padding: 0.5rem 1rem;
    border-bottom: 1px solid var(--ops-border);
    color: var(--ops-text);
}
.pos-mapping-table__name {
    font-weight: 600;
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.pos-mapping-table__num {
    font-family: var(--ops-font-data);
    font-variant-numeric: tabular-nums;
    text-align: right;
}

.pos-select {
    width: 100%;
    min-width: 180px;
    padding: 0.375rem 0.625rem;
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-md);
    background: var(--ops-surface-container-lowest);
    color: var(--ops-text);
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    cursor: pointer;
}
.pos-select:focus {
    outline: none;
    border-color: var(--ops-primary);
    box-shadow: 0 0 0 2px var(--ops-primary-container);
}

.pos-mapping__actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
    padding: 1rem 1.25rem;
    border-top: 1px solid var(--ops-border);
}

.pos-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.5rem 1.25rem;
    border: none;
    border-radius: var(--ops-radius-lg);
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s, transform 0.1s;
}
.pos-btn:active { transform: scale(0.97); }
.pos-btn .material-icon { font-size: 1rem; }

.pos-btn--primary {
    background: var(--ops-primary);
    color: var(--ops-on-primary);
}
.pos-btn--primary:hover { filter: brightness(1.1); }

.pos-btn--secondary {
    background: var(--ops-surface-container-lowest);
    color: var(--ops-text);
    border: 1px solid var(--ops-border);
}
.pos-btn--secondary:hover { background: var(--ops-border); }

.pos-btn-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    border: none;
    border-radius: var(--ops-radius-full);
    background: none;
    color: var(--ops-text-muted);
    cursor: pointer;
    transition: background 0.2s, color 0.2s;
}
.pos-btn-icon:hover {
    background: var(--ops-critical);
    color: #fff;
}
.pos-btn-icon .material-icon { font-size: 1.125rem; }

.pos-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.75rem;
    padding: 3rem;
    color: var(--ops-text-muted);
}
.pos-empty .material-icon {
    font-size: 3rem;
    opacity: 0.4;
}
.pos-empty p { margin: 0; font-size: 0.9375rem; }

.pos-revenue {
    font-family: var(--ops-font-data);
    font-variant-numeric: tabular-nums;
    font-weight: 600;
}
</style>
