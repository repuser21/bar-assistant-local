<script setup lang="ts">
defineProps<{ categories: string[]; modelValue: string | null }>();
const emit = defineEmits<{ "update:modelValue": [value: string | null] }>();
</script>

<template>
    <div class="ops-chips" role="tablist">
        <button type="button" class="ops-chips__chip" :class="{ 'ops-chips__chip--active': modelValue === null }" @click="emit('update:modelValue', null)">All</button>
        <button
            v-for="category in categories"
            :key="category"
            type="button"
            class="ops-chips__chip"
            :class="{ 'ops-chips__chip--active': modelValue === category }"
            @click="emit('update:modelValue', category)"
        >
            {{ category }}
        </button>
    </div>
</template>

<style scoped>
.ops-chips {
    display: flex;
    gap: 0.5rem;
    overflow-x: auto;
    white-space: nowrap;
    padding-bottom: 0.5rem;
    margin-bottom: var(--ops-gutter);
    scrollbar-width: none;
}
.ops-chips::-webkit-scrollbar {
    display: none;
}
.ops-chips__chip {
    border: 1px solid var(--ops-border);
    background: var(--ops-card);
    color: var(--ops-text-muted);
    border-radius: var(--ops-radius-full);
    padding: 0.375rem 1rem;
    cursor: pointer;
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    transition: all 0.15s ease;
    flex-shrink: 0;
}
.ops-chips__chip:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
}
.ops-chips__chip--active {
    background: var(--ops-secondary);
    color: #251620;
    border-color: var(--ops-secondary);
    box-shadow: var(--ops-shadow-gold-glow);
}
</style>
