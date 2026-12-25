<script setup lang="ts">
import { ref } from "vue";

export type PriceOption = { id: number; name: string };

defineProps<{ open: boolean; options: PriceOption[] }>();
const emit = defineEmits<{ close: []; apply: [ids: number[], price: number] }>();

const selectedIds = ref<number[]>([]);
const price = ref(0);

function apply() {
    emit("apply", selectedIds.value, price.value);
    selectedIds.value = [];
}
</script>

<template>
    <div v-if="open" class="ops-modal" role="dialog" aria-modal="true">
        <div class="ops-modal__panel ops-card">
            <h2>Batch price update</h2>
            <select v-model="selectedIds" class="ops-input" multiple size="8" aria-label="Ingredients">
                <option v-for="option in options" :key="option.id" :value="option.id">{{ option.name }}</option>
            </select>
            <label>
                New price
                <input v-model.number="price" class="ops-input" type="number" min="0" step="0.01" />
            </label>
            <div class="ops-modal__actions">
                <button type="button" class="ops-button" :disabled="selectedIds.length === 0 || price <= 0" @click="apply">Apply</button>
                <button type="button" class="ops-button" @click="emit('close')">Cancel</button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.ops-modal {
    position: fixed;
    inset: 0;
    background: rgba(37, 22, 32, 0.6);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 100;
}
.ops-modal__panel {
    width: min(32rem, 92vw);
    background: var(--ops-card);
    color: var(--ops-text);
    border-radius: var(--ops-radius-xl);
    box-shadow: var(--ops-shadow-luxury);
    padding: 1.5rem;
}
.ops-modal__panel h2 {
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--ops-text);
    margin: 0 0 1rem;
}
.ops-modal__panel label {
    display: block;
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text-muted);
    margin-top: 1rem;
}
.ops-modal__actions {
    display: flex;
    gap: 0.5rem;
    margin-top: 1.25rem;
    justify-content: flex-end;
}
</style>
