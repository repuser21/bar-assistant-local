<script setup lang="ts">
defineProps<{
    icon?: string;
    materialIcon?: string;
    label: string;
    value: string | number;
    trend?: string;
    trendDirection?: 'up' | 'down' | 'neutral';
    subLabel?: string;
    progress?: number;
    accent?: 'primary' | 'secondary' | 'ok' | 'low' | 'critical';
}>();
</script>

<template>
    <div class="ops-kpi ops-card" :class="accent ? `ops-kpi--${accent}` : ''">
        <div class="ops-kpi__top-bar" aria-hidden="true"></div>
        <div class="ops-kpi__header">
            <span v-if="materialIcon" class="ops-kpi__icon-circle" aria-hidden="true">
                <span class="material-icon">{{ materialIcon }}</span>
            </span>
            <span v-else class="ops-kpi__icon-circle" aria-hidden="true">{{ icon }}</span>
            <div class="ops-kpi__label ops-section-label">{{ label }}</div>
        </div>
        <div class="ops-kpi__value">{{ value }}</div>
        <div v-if="subLabel" class="ops-kpi__sub">{{ subLabel }}</div>
        <div v-if="trend" class="ops-kpi__trend" :class="trendDirection ? `ops-kpi__trend--${trendDirection}` : ''">
            <span v-if="trendDirection === 'up'" class="material-icon ops-kpi__trend-icon">trending_up</span>
            <span v-else-if="trendDirection === 'down'" class="material-icon ops-kpi__trend-icon">trending_down</span>
            <span v-else-if="trendDirection === 'neutral'" class="material-icon ops-kpi__trend-icon">trending_flat</span>
            {{ trend }}
        </div>
        <div v-if="progress != null" class="ops-kpi__progress">
            <div class="ops-kpi__progress-fill" :style="{ width: Math.min(100, Math.max(0, progress)) + '%' }" />
        </div>
        <div v-if="$slots.default" class="ops-kpi__metrics">
            <slot />
        </div>
    </div>
</template>

<style scoped>
.ops-kpi {
    margin-bottom: 0; position: relative; overflow: hidden;
    padding: 1.5rem 1.25rem 1.25rem; border-top: none;
}
.ops-kpi__top-bar {
    position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-secondary), var(--ops-primary));
    opacity: 0.7;
}
.ops-kpi__header { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.75rem; }
.ops-kpi__icon-circle {
    display: flex; align-items: center; justify-content: center;
    width: 3rem; height: 3rem; border-radius: var(--ops-radius-lg);
    background: linear-gradient(135deg, var(--ops-primary-tint), rgba(122,46,84,0.15));
    font-size: 1.3rem; flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(94, 23, 61, 0.1);
}
.ops-kpi__icon-circle .material-icon { font-size: 1.3rem; color: var(--ops-primary); }
.ops-kpi__label { margin-bottom: 0; font-weight: 700; letter-spacing: 0.04em; }
.ops-kpi__value {
    font-family: var(--ops-font-data); font-variant-numeric: tabular-nums;
    font-size: 2rem; font-weight: 700; color: var(--ops-text);
    letter-spacing: -0.02em; line-height: 1.2;
}
.ops-kpi__sub {
    font-family: var(--ops-font-data); font-size: 0.75rem;
    color: var(--ops-text-muted); margin-top: 0.25rem;
}
.ops-kpi__trend {
    font-family: var(--ops-font-data); font-size: 0.75rem; font-weight: 600;
    margin-top: 0.5rem; padding: 0.2rem 0.625rem; border-radius: var(--ops-radius-full);
    display: inline-flex; align-items: center; gap: 0.25rem;
    background: var(--ops-primary-tint); color: var(--ops-primary);
}
.ops-kpi__trend--up { background: var(--ops-ok-container); color: var(--ops-ok); }
.ops-kpi__trend--down { background: var(--ops-critical-container); color: var(--ops-critical); }
.ops-kpi__trend--neutral { background: var(--ops-low-container); color: var(--ops-low); }
.ops-kpi__trend-icon { font-size: 0.875rem; }
.ops-kpi__progress {
    height: 0.3rem; border-radius: var(--ops-radius-full);
    background: var(--ops-surface-container-high); overflow: hidden; margin-top: 0.625rem;
}
.ops-kpi__progress-fill {
    height: 100%; border-radius: var(--ops-radius-full);
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container));
    transition: width 0.6s ease;
    box-shadow: 0 0 6px rgba(94, 23, 61, 0.3);
}
.ops-kpi__metrics {
    border-top: 1px solid var(--ops-border); margin-top: 0.75rem; padding-top: 0.75rem;
    display: flex; flex-direction: column; gap: 0.375rem;
}

/* Accent variants — gradient top bar + tinted background */
.ops-kpi--primary { background: linear-gradient(180deg, rgba(94,23,61,0.04) 0%, transparent 40%); }
.ops-kpi--primary .ops-kpi__top-bar { background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container), var(--ops-primary)); opacity: 1; }
.ops-kpi--primary .ops-kpi__progress-fill { background: linear-gradient(90deg, var(--ops-primary), var(--ops-primary-container)); }

.ops-kpi--secondary { background: linear-gradient(180deg, rgba(119,90,0,0.04) 0%, transparent 40%); }
.ops-kpi--secondary .ops-kpi__top-bar { background: linear-gradient(90deg, var(--ops-secondary), #c5a027, var(--ops-secondary)); opacity: 1; }
.ops-kpi--secondary .ops-kpi__icon-circle { background: linear-gradient(135deg, var(--ops-secondary-soft), rgba(119,90,0,0.18)); }
.ops-kpi--secondary .ops-kpi__icon-circle .material-icon { color: var(--ops-secondary); }
.ops-kpi--secondary .ops-kpi__progress-fill { background: linear-gradient(90deg, var(--ops-secondary), #a07800); }

.ops-kpi--ok { background: linear-gradient(180deg, rgba(35,122,87,0.05) 0%, transparent 40%); }
.ops-kpi--ok .ops-kpi__top-bar { background: linear-gradient(90deg, var(--ops-ok), #4CAF7A, var(--ops-ok)); opacity: 1; }
.ops-kpi--ok .ops-kpi__icon-circle { background: linear-gradient(135deg, rgba(35,122,87,0.12), rgba(76,175,122,0.18)); box-shadow: 0 2px 8px rgba(35,122,87,0.12); }
.ops-kpi--ok .ops-kpi__icon-circle .material-icon { color: var(--ops-ok); }
.ops-kpi--ok .ops-kpi__value { color: var(--ops-ok); }
.ops-kpi--ok .ops-kpi__progress-fill { background: linear-gradient(90deg, var(--ops-ok), #4CAF7A); box-shadow: 0 0 6px rgba(35,122,87,0.3); }

.ops-kpi--low { background: linear-gradient(180deg, rgba(199,138,0,0.05) 0%, transparent 40%); }
.ops-kpi--low .ops-kpi__top-bar { background: linear-gradient(90deg, var(--ops-low), #e6c040, var(--ops-low)); opacity: 1; }
.ops-kpi--low .ops-kpi__icon-circle { background: linear-gradient(135deg, rgba(199,138,0,0.12), rgba(230,192,64,0.18)); box-shadow: 0 2px 8px rgba(199,138,0,0.12); }
.ops-kpi--low .ops-kpi__icon-circle .material-icon { color: var(--ops-low); }
.ops-kpi--low .ops-kpi__value { color: var(--ops-low); }
.ops-kpi--low .ops-kpi__progress-fill { background: linear-gradient(90deg, var(--ops-low), #e6c040); box-shadow: 0 0 6px rgba(199,138,0,0.3); }

.ops-kpi--critical { background: linear-gradient(180deg, rgba(186,26,26,0.05) 0%, transparent 40%); }
.ops-kpi--critical .ops-kpi__top-bar { background: linear-gradient(90deg, var(--ops-critical), #d44040, var(--ops-critical)); opacity: 1; }
.ops-kpi--critical .ops-kpi__icon-circle { background: linear-gradient(135deg, rgba(186,26,26,0.12), rgba(212,64,64,0.18)); box-shadow: 0 2px 8px rgba(186,26,26,0.12); }
.ops-kpi--critical .ops-kpi__icon-circle .material-icon { color: var(--ops-critical); }
.ops-kpi--critical .ops-kpi__value { color: var(--ops-critical); }
.ops-kpi--critical .ops-kpi__progress-fill { background: linear-gradient(90deg, var(--ops-critical), #d44040); box-shadow: 0 0 6px rgba(186,26,26,0.3); }
</style>
