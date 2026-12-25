<script setup lang="ts">
import { computed } from "vue";

const props = defineProps<{
    modelValue: number;
    max?: number;
    units?: string;
    sealed?: number;
    open?: number;
    readOnly?: boolean;
}>();

const emit = defineEmits<{
    "update:modelValue": [value: number];
    "update:sealed": [value: number];
    "update:open": [value: number];
}>();

const max = computed(() => props.max ?? 1);
const pct = computed(() => Math.min(100, Math.round((props.modelValue / max.value) * 100)));

const presets = [
    { label: "Empty", value: 0 },
    { label: "0.1", value: 0.1 },
    { label: "0.2", value: 0.2 },
    { label: "0.3", value: 0.3 },
    { label: "0.4", value: 0.4 },
    { label: "Half", value: 0.5 },
    { label: "0.6", value: 0.6 },
    { label: "0.7", value: 0.7 },
    { label: "0.8", value: 0.8 },
    { label: "0.9", value: 0.9 },
    { label: "Full", value: 1.0 },
];

function setFraction(frac: number) {
    emit("update:modelValue", +(frac * max.value).toFixed(2));
}

function adjustSealed(delta: number) {
    emit("update:sealed", Math.max(0, (props.sealed ?? 0) + delta));
}

function adjustOpen(delta: number) {
    emit("update:open", Math.max(0, (props.open ?? 0) + delta));
}

const fillColor = computed(() => {
    if (pct.value >= 60) return "var(--ops-ok)";
    if (pct.value >= 30) return "var(--ops-low)";
    return "var(--ops-critical)";
});

const glowColor = computed(() => {
    if (pct.value >= 60) return "rgba(35, 122, 87, 0.4)";
    if (pct.value >= 30) return "rgba(199, 138, 0, 0.4)";
    return "rgba(186, 26, 26, 0.4)";
});
</script>

<template>
    <div class="bfg" :class="{ 'bfg--readonly': readOnly }">
        <div class="bfg__bottle-wrap">
            <div class="bfg__bottle">
                <div class="bfg__neck"></div>
                <div class="bfg__body">
                    <div
                        class="bfg__liquid"
                        :style="{ height: pct + '%', background: `linear-gradient(to top, ${fillColor}, ${fillColor}dd)` }"
                    >
                        <div class="bfg__meniscus" :style="{ boxShadow: `0 -2px 8px ${glowColor}` }"></div>
                    </div>
                    <div class="bfg__markings">
                        <div v-for="n in 9" :key="n" class="bfg__mark" :style="{ bottom: (n * 10) + '%' }">
                            <span class="bfg__mark-label">{{ (n / 10).toFixed(1) }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bfg__pct">{{ pct }}%</div>
        </div>

        <div v-if="!readOnly" class="bfg__controls">
            <div class="bfg__presets">
                <button
                    v-for="preset in presets"
                    :key="preset.label"
                    type="button"
                    class="bfg__preset"
                    :class="{ 'bfg__preset--active': Math.abs(props.modelValue - preset.value * max) < 0.01 }"
                    @click="setFraction(preset.value)"
                >
                    {{ preset.label }}
                </button>
            </div>

            <div class="bfg__steppers">
                <button type="button" class="bfg__step-btn" @click="setFraction(Math.max(0, props.modelValue / max - 0.1))">
                    <span class="material-icon">remove</span> 10%
                </button>
                <button type="button" class="bfg__step-btn" @click="setFraction(Math.min(1, props.modelValue / max + 0.05))">
                    <span class="material-icon">add</span> 5%
                </button>
                <button type="button" class="bfg__step-btn" @click="setFraction(Math.min(1, props.modelValue / max + 0.1))">
                    <span class="material-icon">add</span> 10%
                </button>
            </div>

            <div v-if="sealed !== undefined || open !== undefined" class="bfg__counters">
                <div v-if="sealed !== undefined" class="bfg__counter">
                    <span class="bfg__counter-label">
                        <span class="material-icon" style="font-size: 1rem;">verified</span> Sealed
                    </span>
                    <div class="bfg__counter-controls">
                        <button type="button" class="bfg__counter-btn" @click="adjustSealed(-1)">
                            <span class="material-icon">remove</span>
                        </button>
                        <span class="bfg__counter-value">{{ sealed }}</span>
                        <button type="button" class="bfg__counter-btn" @click="adjustSealed(1)">
                            <span class="material-icon">add</span>
                        </button>
                    </div>
                </div>
                <div v-if="open !== undefined" class="bfg__counter">
                    <span class="bfg__counter-label">
                        <span class="material-icon" style="font-size: 1rem;">liquor</span> Open
                    </span>
                    <div class="bfg__counter-controls">
                        <button type="button" class="bfg__counter-btn" @click="adjustOpen(-1)">
                            <span class="material-icon">remove</span>
                        </button>
                        <span class="bfg__counter-value">{{ open }}</span>
                        <button type="button" class="bfg__counter-btn" @click="adjustOpen(1)">
                            <span class="material-icon">add</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.bfg {
    display: flex;
    gap: 1.25rem;
    align-items: flex-start;
}

@media (max-width: 639px) {
    .bfg { flex-direction: column; align-items: center; }
}

.bfg__bottle-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
}

.bfg__bottle {
    width: 4rem;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.bfg__neck {
    width: 1.25rem;
    height: 1.5rem;
    background: var(--ops-surface-container-high);
    border: 2px solid var(--ops-border);
    border-bottom: none;
    border-radius: 0.25rem 0.25rem 0 0;
}

.bfg__body {
    width: 100%;
    height: 10rem;
    background: var(--ops-surface-container-lowest);
    border: 2px solid var(--ops-border);
    border-radius: 0 0 0.5rem 0.5rem;
    position: relative;
    overflow: hidden;
}

.bfg__liquid {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    transition: height 0.4s ease;
    border-radius: 0 0 0.375rem 0.375rem;
}

.bfg__meniscus {
    position: absolute;
    top: -1px;
    left: 0;
    right: 0;
    height: 3px;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 50%;
}

.bfg__markings {
    position: absolute;
    inset: 0;
    pointer-events: none;
}

.bfg__mark {
    position: absolute;
    left: 0;
    right: 0;
    border-top: 1px dashed var(--ops-border);
}

.bfg__mark-label {
    position: absolute;
    right: 0.25rem;
    top: -0.5rem;
    font-family: var(--ops-font-data);
    font-size: 0.5rem;
    color: var(--ops-text-muted);
    opacity: 0.6;
}

.bfg__pct {
    font-family: var(--ops-font-data);
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
}

.bfg__controls {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    flex: 1;
    min-width: 0;
}

.bfg__presets {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem;
}

.bfg__preset {
    padding: 0.3rem 0.6rem;
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-full);
    background: transparent;
    color: var(--ops-text-muted);
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}

.bfg__preset:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
}

.bfg__preset--active {
    background: var(--ops-primary-container);
    border-color: var(--ops-primary-container);
    color: var(--ops-on-primary);
}

.dark-theme .bfg__preset--active {
    color: var(--ops-primary);
}

.bfg__steppers {
    display: flex;
    gap: 0.375rem;
    flex-wrap: wrap;
}

.bfg__step-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.375rem 0.75rem;
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-md);
    background: var(--ops-card);
    color: var(--ops-text);
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}

.bfg__step-btn:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
    background: var(--ops-primary-tint);
}

.bfg__step-btn .material-icon {
    font-size: 0.875rem;
}

.bfg__counters {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.bfg__counter {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
    padding: 0.75rem;
    background: var(--ops-surface-container);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-lg);
    min-width: 7rem;
}

.bfg__counter-label {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--ops-text-muted);
}

.bfg__counter-controls {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.bfg__counter-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    border-radius: var(--ops-radius-md);
    border: 1px solid var(--ops-border);
    background: var(--ops-card);
    color: var(--ops-text);
    cursor: pointer;
    transition: all 0.15s ease;
}

.bfg__counter-btn:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
    background: var(--ops-primary-tint);
}

.bfg__counter-btn .material-icon {
    font-size: 1rem;
}

.bfg__counter-value {
    font-family: var(--ops-font-data);
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--ops-text);
    font-variant-numeric: tabular-nums;
    min-width: 1.5rem;
    text-align: center;
}

.bfg--readonly .bfg__bottle { width: 2.5rem; }
.bfg--readonly .bfg__body { height: 5rem; }
.bfg--readonly .bfg__neck { width: 0.875rem; height: 0.75rem; }
.bfg--readonly .bfg__mark-label { display: none; }
.bfg--readonly .bfg__pct { font-size: 0.8125rem; }
</style>
