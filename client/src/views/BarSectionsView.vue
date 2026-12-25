<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import { useInventoryOps, type SittingItem } from "@/composables/useInventoryOps";
import { useServerStorage } from "@/composables/useServerStorage";

type BarSection = {
    id: string;
    name: string;
    position: number;
    ingredients: number[];
};

const storage = useServerStorage<BarSection[]>("bar-sections");
const ops = useInventoryOps();
const stocked = ref<SittingItem[]>([]);
const sections = ref<BarSection[]>([]);
const editingId = ref<string | null>(null);
const editName = ref("");
const addingTo = ref<string | null>(null);
const dragIngredient = ref<number | null>(null);
const dragSource = ref<string | null>(null);

let saving = false;
watch(sections, async () => {
    if (saving) return;
    saving = true;
    await storage.save(sections.value);
    saving = false;
}, { deep: true });

onMounted(async () => {
    const loaded = await storage.load();
    sections.value = loaded ?? [];
    await ops.run(async () => {
        stocked.value = (await ops.getValuation()).data.items;
        await ops.loadNames();
    });
});

const allAssigned = computed(() => {
    const ids = new Set<number>();
    sections.value.forEach((s) => s.ingredients.forEach((id) => ids.add(id)));
    return ids;
});

const unassigned = computed(() =>
    stocked.value
        .map((i) => i.ingredient_id)
        .filter((id) => !allAssigned.value.has(id)),
);

const totalSections = computed(() => sections.value.length);
const assignedCount = computed(() => allAssigned.value.size);
const unassignedCount = computed(() => unassigned.value.length);

function addSection() {
    const pos = sections.value.length + 1;
    sections.value.push({
        id: crypto.randomUUID(),
        name: `Section ${pos}`,
        position: pos,
        ingredients: [],
    });
}

function removeSection(id: string) {
    sections.value = sections.value.filter((s) => s.id !== id);
}

function startRename(section: BarSection) {
    editingId.value = section.id;
    editName.value = section.name;
}

function finishRename(section: BarSection) {
    if (editName.value.trim()) {
        section.name = editName.value.trim();
    }
    editingId.value = null;
}

function addIngredient(sectionId: string, ingredientId: number) {
    const section = sections.value.find((s) => s.id === sectionId);
    if (section && !section.ingredients.includes(ingredientId)) {
        section.ingredients.push(ingredientId);
    }
    addingTo.value = null;
}

function removeIngredient(sectionId: string, ingredientId: number) {
    const section = sections.value.find((s) => s.id === sectionId);
    if (section) {
        section.ingredients = section.ingredients.filter((id) => id !== ingredientId);
    }
}

function onDragStart(ingredientId: number, sourceId: string | null) {
    dragIngredient.value = ingredientId;
    dragSource.value = sourceId;
}

function onDrop(targetId: string) {
    if (dragIngredient.value === null) return;
    if (dragSource.value) {
        removeIngredient(dragSource.value, dragIngredient.value);
    }
    addIngredient(targetId, dragIngredient.value);
    dragIngredient.value = null;
    dragSource.value = null;
}

function onDropUnassigned() {
    if (dragIngredient.value === null || !dragSource.value) return;
    removeIngredient(dragSource.value, dragIngredient.value);
    dragIngredient.value = null;
    dragSource.value = null;
}

function moveSection(id: string, dir: -1 | 1) {
    const idx = sections.value.findIndex((s) => s.id === id);
    const target = idx + dir;
    if (target < 0 || target >= sections.value.length) return;
    const temp = sections.value[idx];
    sections.value[idx] = sections.value[target];
    sections.value[target] = temp;
    sections.value.forEach((s, i) => (s.position = i + 1));
}

const availableForSection = computed(() =>
    stocked.value
        .map((i) => i.ingredient_id)
        .filter((id) => !allAssigned.value.has(id))
        .sort((a, b) => ops.nameOf(a).localeCompare(ops.nameOf(b))),
);
</script>

<template>
    <OpsPage title="Bar Sections — Shelf Layout">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <div class="sec-kpi-row">
            <OpsKpiCard materialIcon="shelves" label="Total Sections" :value="totalSections" accent="primary" />
            <OpsKpiCard materialIcon="liquor" label="Assigned Bottles" :value="assignedCount" accent="ok" />
            <OpsKpiCard
                materialIcon="inventory_2"
                label="Unassigned"
                :value="unassignedCount"
                :accent="unassignedCount > 0 ? 'low' : 'ok'"
            />
        </div>

        <div class="sec-toolbar">
            <button class="sec-btn sec-btn--primary" @click="addSection">
                <span class="material-icon">add</span>
                Add Section
            </button>
        </div>

        <div class="sec-grid">
            <div
                v-for="section in sections"
                :key="section.id"
                class="sec-card"
                @dragover.prevent
                @drop.prevent="onDrop(section.id)"
            >
                <div class="sec-card__header">
                    <div class="sec-card__title-area">
                        <span class="material-icon sec-card__icon">view_column</span>
                        <template v-if="editingId === section.id">
                            <input
                                v-model="editName"
                                class="sec-card__name-input"
                                @blur="finishRename(section)"
                                @keydown.enter="finishRename(section)"
                                autofocus
                            />
                        </template>
                        <template v-else>
                            <span class="sec-card__name" @dblclick="startRename(section)">
                                {{ section.name }}
                            </span>
                        </template>
                    </div>
                    <div class="sec-card__actions">
                        <button
                            class="sec-icon-btn"
                            title="Move up"
                            :disabled="section.position === 1"
                            @click="moveSection(section.id, -1)"
                        >
                            <span class="material-icon">arrow_upward</span>
                        </button>
                        <button
                            class="sec-icon-btn"
                            title="Move down"
                            :disabled="section.position === sections.length"
                            @click="moveSection(section.id, 1)"
                        >
                            <span class="material-icon">arrow_downward</span>
                        </button>
                        <button class="sec-icon-btn" title="Rename" @click="startRename(section)">
                            <span class="material-icon">edit</span>
                        </button>
                        <button class="sec-icon-btn sec-icon-btn--danger" title="Delete section" @click="removeSection(section.id)">
                            <span class="material-icon">delete</span>
                        </button>
                    </div>
                </div>

                <div class="sec-card__count">{{ section.ingredients.length }} bottles</div>

                <div class="sec-card__bottles">
                    <div
                        v-for="ingId in section.ingredients"
                        :key="ingId"
                        class="sec-bottle"
                        draggable="true"
                        @dragstart="onDragStart(ingId, section.id)"
                    >
                        <span class="material-icon sec-bottle__icon">liquor</span>
                        <span class="sec-bottle__name">{{ ops.nameOf(ingId) }}</span>
                        <button class="sec-bottle__remove" @click="removeIngredient(section.id, ingId)">
                            <span class="material-icon">close</span>
                        </button>
                    </div>
                    <div v-if="section.ingredients.length === 0" class="sec-card__empty">
                        Drag bottles here or use Add Bottle
                    </div>
                </div>

                <div class="sec-card__footer">
                    <template v-if="addingTo === section.id">
                        <select class="sec-select" @change="addIngredient(section.id, Number(($event.target as HTMLSelectElement).value)); ($event.target as HTMLSelectElement).value = '';">
                            <option value="" disabled selected>Select bottle…</option>
                            <option v-for="id in availableForSection" :key="id" :value="id">{{ ops.nameOf(id) }}</option>
                        </select>
                        <button class="sec-icon-btn" @click="addingTo = null">
                            <span class="material-icon">close</span>
                        </button>
                    </template>
                    <button v-else class="sec-btn sec-btn--small" @click="addingTo = section.id">
                        <span class="material-icon">add</span>
                        Add Bottle
                    </button>
                </div>
            </div>
        </div>

        <section
            v-if="unassigned.length > 0"
            class="sec-unassigned"
            @dragover.prevent
            @drop.prevent="onDropUnassigned"
        >
            <div class="sec-unassigned__header">
                <span class="material-icon">inventory_2</span>
                <h3>Unassigned Bottles</h3>
                <span class="sec-unassigned__count">{{ unassigned.length }}</span>
            </div>
            <div class="sec-unassigned__grid">
                <div
                    v-for="id in unassigned"
                    :key="id"
                    class="sec-bottle sec-bottle--unassigned"
                    draggable="true"
                    @dragstart="onDragStart(id, null)"
                >
                    <span class="material-icon sec-bottle__icon">liquor</span>
                    <span class="sec-bottle__name">{{ ops.nameOf(id) }}</span>
                </div>
            </div>
        </section>
    </OpsPage>
</template>

<style scoped>
.sec-kpi-row {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: repeat(3, 1fr);
    margin-bottom: calc(var(--ops-gutter) * 2);
}

@media (max-width: 767px) {
    .sec-kpi-row {
        grid-template-columns: 1fr;
    }
}

.sec-toolbar {
    display: flex;
    justify-content: flex-end;
    margin-bottom: var(--ops-gutter);
}

.sec-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.5rem 1rem;
    border: none;
    border-radius: var(--ops-radius-lg);
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s, transform 0.15s;
}

.sec-btn .material-icon {
    font-size: 1.125rem;
}

.sec-btn--primary {
    background: var(--ops-primary);
    color: var(--ops-on-primary);
}

.sec-btn--primary:hover {
    filter: brightness(1.1);
    transform: translateY(-1px);
}

.sec-btn--small {
    padding: 0.25rem 0.75rem;
    font-size: 0.8125rem;
    background: var(--ops-surface-container);
    color: var(--ops-text);
    border: 1px solid var(--ops-border);
}

.sec-btn--small:hover {
    background: var(--ops-surface-container-high);
}

.sec-grid {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: repeat(2, 1fr);
}

@media (max-width: 1023px) {
    .sec-grid {
        grid-template-columns: 1fr;
    }
}

.sec-card {
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1.25rem;
    box-shadow: var(--ops-shadow-pearl);
    transition: box-shadow 0.2s, border-color 0.2s;
    min-height: 180px;
    display: flex;
    flex-direction: column;
}

.sec-card:hover {
    box-shadow: var(--ops-shadow-elevated);
    border-color: var(--ops-primary-container);
}

.sec-card__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.5rem;
}

.sec-card__title-area {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex: 1;
    min-width: 0;
}

.sec-card__icon {
    font-size: 1.25rem;
    color: var(--ops-primary);
    flex-shrink: 0;
}

.sec-card__name {
    font-family: var(--ops-font-heading);
    font-size: 1.0625rem;
    font-weight: 700;
    color: var(--ops-text);
    cursor: pointer;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sec-card__name-input {
    font-family: var(--ops-font-heading);
    font-size: 1.0625rem;
    font-weight: 700;
    color: var(--ops-text);
    background: var(--ops-surface-container);
    border: 1px solid var(--ops-primary);
    border-radius: var(--ops-radius-md);
    padding: 0.125rem 0.5rem;
    width: 100%;
    outline: none;
}

.sec-card__actions {
    display: flex;
    gap: 0.25rem;
    flex-shrink: 0;
}

.sec-icon-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1.75rem;
    height: 1.75rem;
    border: none;
    border-radius: var(--ops-radius-md);
    background: transparent;
    color: var(--ops-text-muted);
    cursor: pointer;
    transition: background 0.15s, color 0.15s;
}

.sec-icon-btn .material-icon {
    font-size: 1rem;
}

.sec-icon-btn:hover {
    background: var(--ops-surface-container-high);
    color: var(--ops-text);
}

.sec-icon-btn:disabled {
    opacity: 0.3;
    cursor: default;
}

.sec-icon-btn--danger:hover {
    background: rgba(166, 38, 57, 0.12);
    color: var(--ops-critical);
}

.sec-card__count {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.06em;
    margin-bottom: 0.75rem;
}

.sec-card__bottles {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
    margin-bottom: 0.75rem;
    min-height: 2.5rem;
}

.sec-card__empty {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 1;
    color: var(--ops-text-muted);
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-style: italic;
    border: 2px dashed var(--ops-border);
    border-radius: var(--ops-radius-lg);
    padding: 1rem;
}

.sec-bottle {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.375rem 0.625rem;
    background: var(--ops-surface-container);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-md);
    cursor: grab;
    transition: background 0.15s, box-shadow 0.15s;
}

.sec-bottle:hover {
    background: var(--ops-surface-container-high);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}

.sec-bottle:active {
    cursor: grabbing;
    opacity: 0.7;
}

.sec-bottle__icon {
    font-size: 1rem;
    color: var(--ops-secondary);
    flex-shrink: 0;
}

.sec-bottle__name {
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    color: var(--ops-text);
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sec-bottle__remove {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1.25rem;
    height: 1.25rem;
    border: none;
    border-radius: var(--ops-radius-full);
    background: transparent;
    color: var(--ops-text-muted);
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.15s, color 0.15s;
}

.sec-bottle__remove .material-icon {
    font-size: 0.875rem;
}

.sec-bottle__remove:hover {
    background: rgba(166, 38, 57, 0.12);
    color: var(--ops-critical);
}

.sec-card__footer {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.sec-select {
    flex: 1;
    padding: 0.375rem 0.5rem;
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-md);
    background: var(--ops-surface-container);
    color: var(--ops-text);
    outline: none;
}

.sec-select:focus {
    border-color: var(--ops-primary);
}

.sec-unassigned {
    margin-top: calc(var(--ops-gutter) * 2);
    background: var(--ops-card);
    border: 2px dashed var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1.25rem;
}

.sec-unassigned__header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1rem;
    color: var(--ops-text-muted);
}

.sec-unassigned__header .material-icon {
    font-size: 1.25rem;
}

.sec-unassigned__header h3 {
    font-family: var(--ops-font-heading);
    font-size: 1rem;
    font-weight: 600;
    margin: 0;
    color: var(--ops-text);
}

.sec-unassigned__count {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    font-weight: 600;
    background: var(--ops-surface-container-high);
    color: var(--ops-text-muted);
    padding: 0.125rem 0.5rem;
    border-radius: var(--ops-radius-full);
}

.sec-unassigned__grid {
    display: flex;
    flex-wrap: wrap;
    gap: 0.375rem;
}

.sec-bottle--unassigned {
    background: var(--ops-surface-container-lowest);
    border-style: dashed;
}
</style>
