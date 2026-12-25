<script setup lang="ts" generic="Row extends Record<string, unknown>">
import { computed, ref } from "vue";

export type OpsColumn = { key: string; label: string; sortable?: boolean };

const props = withDefaults(defineProps<{ columns: OpsColumn[]; rows: Row[]; pageSize?: number; selectable?: boolean; rowKey?: string }>(), {
    pageSize: 10,
    selectable: false,
    rowKey: "id",
});
const emit = defineEmits<{ select: [row: Row] }>();

const sortKey = ref<string | null>(null);
const sortDesc = ref(false);
const page = ref(1);
const selected = ref<unknown>(null);

const sorted = computed(() => {
    const key = sortKey.value;
    if (!key) {
        return props.rows;
    }
    const direction = sortDesc.value ? -1 : 1;

    return [...props.rows].sort((a, b) => {
        const left = a[key] as string | number;
        const right = b[key] as string | number;
        return (left > right ? 1 : left < right ? -1 : 0) * direction;
    });
});
const pages = computed(() => Math.max(1, Math.ceil(sorted.value.length / props.pageSize)));
const visible = computed(() => sorted.value.slice((page.value - 1) * props.pageSize, page.value * props.pageSize));

function sortBy(column: OpsColumn) {
    if (!column.sortable) {
        return;
    }
    sortDesc.value = sortKey.value === column.key ? !sortDesc.value : false;
    sortKey.value = column.key;
    page.value = 1;
}

function pick(row: Row) {
    if (props.selectable) {
        selected.value = row[props.rowKey];
        emit("select", row);
    }
}
</script>

<template>
    <div class="ops-table">
        <div class="ops-table__top-bar" aria-hidden="true"></div>
        <table>
            <thead>
                <tr>
                    <th v-for="column in columns" :key="column.key" :class="{ sortable: column.sortable }" @click="sortBy(column)">
                        {{ column.label }}
                        <span v-if="sortKey === column.key" class="ops-table__sort-icon">{{ sortDesc ? "▼" : "▲" }}</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in visible" :key="String(row[rowKey])" :class="{ selected: selectable && selected === row[rowKey], selectable }" @click="pick(row)">
                    <td v-for="column in columns" :key="column.key">
                        <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">{{ row[column.key] }}</slot>
                    </td>
                </tr>
                <tr v-if="visible.length === 0">
                    <td :colspan="columns.length" class="ops-table__empty">No data</td>
                </tr>
            </tbody>
        </table>
        <div class="ops-table__pager">
            <span class="ops-table__pager-info">{{ visible.length }} of {{ sorted.length }} items</span>
            <div class="ops-table__pager-controls">
                <button type="button" :disabled="page <= 1" @click="page--">
                    <span class="material-icon">chevron_left</span>
                </button>
                <span class="ops-table__pager-page">{{ page }} / {{ pages }}</span>
                <button type="button" :disabled="page >= pages" @click="page++">
                    <span class="material-icon">chevron_right</span>
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.ops-table {
    position: relative; overflow: hidden;
    margin-bottom: var(--ops-gutter);
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    box-shadow: var(--ops-shadow-pearl);
}
@media (max-width: 767px) {
    .ops-table { overflow-x: auto; -webkit-overflow-scrolling: touch; }
}
.ops-table__top-bar {
    position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-secondary), var(--ops-primary));
    z-index: 1;
}
table {
    width: 100%;
    border-collapse: collapse;
    font-family: var(--ops-font-data);
    font-variant-numeric: tabular-nums;
}
th {
    text-align: left;
    padding: 0.875rem 1rem;
    border-bottom: 2px solid var(--ops-primary-tint);
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
    background: linear-gradient(180deg, var(--ops-surface-container-low), var(--ops-card));
}
th:first-child { padding-left: 1.25rem; }
th:last-child { padding-right: 1.25rem; }
.ops-table__sort-icon {
    font-size: 0.625rem;
    color: var(--ops-primary);
    margin-left: 0.25rem;
}
td {
    text-align: left;
    padding: 0.75rem 1rem;
    border-bottom: 1px solid var(--ops-border);
    font-size: 0.8125rem;
    color: var(--ops-text);
}
td:first-child { padding-left: 1.25rem; }
td:last-child { padding-right: 1.25rem; }
.ops-table__empty {
    text-align: center; padding: 2rem 1rem;
    color: var(--ops-text-muted); font-style: italic;
}
tbody tr:nth-child(even) {
    background: var(--ops-primary-tint);
}
th.sortable {
    cursor: pointer;
    user-select: none;
    transition: color 0.15s ease;
}
th.sortable:hover {
    color: var(--ops-primary);
    background: linear-gradient(180deg, rgba(94,23,61,0.06), var(--ops-card));
}
tbody tr {
    transition: background 0.15s ease;
}
tbody tr:hover {
    background: rgba(94, 23, 61, 0.04);
}
tr.selectable {
    cursor: pointer;
}
tr.selected {
    background: var(--ops-primary-surface);
    box-shadow: inset 3px 0 0 var(--ops-primary);
}
tr.selected:hover {
    background: var(--ops-primary-surface);
}
.ops-table__pager {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.75rem 1.25rem;
    border-top: 1px solid var(--ops-border);
    background: var(--ops-surface-container-low);
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
}
.ops-table__pager-info {
    font-size: 0.6875rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.ops-table__pager-controls {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}
.ops-table__pager-page {
    min-width: 3rem; text-align: center;
    font-weight: 600;
}
.ops-table__pager button {
    display: flex; align-items: center; justify-content: center;
    width: 2rem; height: 2rem;
    background: transparent;
    color: var(--ops-primary);
    border: 1px solid var(--ops-primary);
    border-radius: var(--ops-radius-md);
    cursor: pointer;
    transition: all 0.15s ease;
}
.ops-table__pager button .material-icon { font-size: 1.125rem; }
.ops-table__pager button:hover {
    background: var(--ops-primary);
    color: white;
}
.ops-table__pager button:disabled {
    opacity: 0.3;
    cursor: not-allowed;
    background: transparent;
    color: var(--ops-text-muted);
    border-color: var(--ops-border);
}
</style>
