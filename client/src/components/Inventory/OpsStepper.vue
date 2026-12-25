<script setup lang="ts">
const props = withDefaults(defineProps<{ modelValue: number; step?: number; min?: number }>(), { step: 1, min: 0 });
const emit = defineEmits<{ "update:modelValue": [value: number] }>();

function change(delta: number) {
    emit("update:modelValue", Math.max(props.min, props.modelValue + delta));
}
</script>

<template>
    <div class="ops-stepper">
        <button type="button" aria-label="Decrease" :disabled="modelValue <= min" @click="change(-step)">-</button>
        <input class="ops-mono" type="number" :min="min" :value="modelValue" @input="emit('update:modelValue', Math.max(min, Number(($event.target as HTMLInputElement).value)))" />
        <button type="button" aria-label="Increase" @click="change(step)">+</button>
    </div>
</template>

<style scoped>
.ops-stepper {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
}
.ops-stepper button {
    width: 2rem;
    height: 2rem;
    border-radius: var(--ops-radius-md);
    border: 1px solid var(--ops-border);
    background: var(--ops-card);
    color: var(--ops-text);
    cursor: pointer;
    font-family: var(--ops-font-body);
    font-weight: 600;
    font-size: 0.875rem;
    transition: all 0.15s ease;
}
.ops-stepper button:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
    background: var(--ops-primary-tint);
}
.ops-stepper button:active {
    transform: scale(0.95);
}
.ops-stepper button:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}
.ops-stepper button:disabled:hover {
    border-color: var(--ops-border);
    color: var(--ops-text);
    background: var(--ops-card);
}
.ops-stepper input {
    width: 5rem;
    text-align: center;
    background: var(--ops-card);
    color: var(--ops-text);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-md);
    height: 2rem;
    font-family: var(--ops-font-data);
    font-variant-numeric: tabular-nums;
    font-size: 0.875rem;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.ops-stepper input:focus {
    outline: none;
    border-color: var(--ops-primary);
    box-shadow: 0 0 0 3px var(--ops-primary-tint);
}
</style>
