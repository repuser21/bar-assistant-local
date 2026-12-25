<script setup lang="ts">
export type ParStatus = "ok" | "low" | "critical";
defineProps<{ status: ParStatus }>();
const labels: Record<ParStatus, string> = { ok: "OK", low: "Low", critical: "Critical" };
</script>

<template>
    <span class="ops-par" :class="`ops-par--${status}`">{{ labels[status] }}</span>
</template>

<style scoped>
.ops-par {
    display: inline-flex;
    align-items: center;
    padding: 0.125rem 0.5rem;
    border-radius: var(--ops-radius-full);
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.ops-par--ok {
    background: rgba(35, 122, 87, 0.12);
    color: var(--ops-ok);
}
.ops-par--low {
    background: rgba(199, 138, 0, 0.12);
    color: var(--ops-low);
}
.ops-par--critical {
    background: rgba(166, 38, 57, 0.12);
    color: var(--ops-critical);
}
</style>
