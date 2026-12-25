<script setup lang="ts">
defineProps<{ title: string }>();
</script>

<template>
    <main class="ops-page">
        <h1 class="ops-page__title">{{ title }}</h1>
        <slot />
    </main>
</template>

<style>
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Cinzel:wght@400;500;700&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap');

.ops-page {
    --ops-primary: #5e173d;
    --ops-primary-dark: #581C3B;
    --ops-primary-tint: rgba(94, 23, 61, 0.08);
    --ops-primary-surface: rgba(94, 23, 61, 0.12);
    --ops-primary-container: #7a2e54;
    --ops-on-primary: #fff;
    --ops-secondary: #775a00;
    --ops-secondary-light: #E5BF57;
    --ops-secondary-soft: rgba(254, 206, 87, 0.15);
    --ops-secondary-container: #fece57;
    --ops-surface: #fff8f9;
    --ops-surface-container: #ffe8f3;
    --ops-surface-container-low: #fff0f6;
    --ops-surface-container-high: #fce1ef;
    --ops-surface-container-highest: #f6dbea;
    --ops-surface-container-lowest: #ffffff;
    --ops-text: #261721;
    --ops-text-muted: #524348;
    --ops-on-surface-variant: #524348;
    --ops-card: #ffffff;
    --ops-border: rgba(45, 27, 37, 0.10);
    --ops-ok: #237A57;
    --ops-ok-container: rgba(35, 122, 87, 0.12);
    --ops-low: #c78a00;
    --ops-low-container: rgba(199, 138, 0, 0.12);
    --ops-critical: #ba1a1a;
    --ops-critical-container: rgba(186, 26, 26, 0.10);
    --ops-outline: #9f8c92;
    --ops-outline-variant: #524348;

    --ops-font-heading: "Playfair Display", serif;
    --ops-font-body: "Plus Jakarta Sans", sans-serif;
    --ops-font-data: "Inter", sans-serif;
    --ops-font-mono: "JetBrains Mono", monospace;
    --ops-font-accent: "Cinzel", serif;
    --ops-font-icon: "Material Symbols Outlined";

    --ops-shadow-pearl: 0 1px 4px rgba(94,23,61,0.10), 0 6px 20px -2px rgba(94,23,61,0.16), 0 12px 32px -4px rgba(34,27,32,0.10);
    --ops-shadow-elevated: 0 4px 12px rgba(94,23,61,0.14), 0 16px 40px -4px rgba(94,23,61,0.22), 0 8px 20px -2px rgba(34,27,32,0.12);
    --ops-shadow-luxury: 0 4px 16px rgba(62,28,47,0.14), 0 24px 56px -8px rgba(94,23,61,0.28), 0 8px 20px rgba(0,0,0,0.08);
    --ops-shadow-gold-glow: 0 0 24px rgba(197,155,39,0.40), 0 0 48px rgba(197,155,39,0.18), 0 0 8px rgba(197,155,39,0.25);
    --ops-gradient-page: linear-gradient(165deg, #fff8f9 0%, #fce8f2 20%, #fff0f6 40%, #fef0e8 60%, #fce8f2 80%, #fff8f9 100%);
    --ops-gradient-primary: linear-gradient(135deg, #7a2e54, #5e173d);
    --ops-gradient-progress: linear-gradient(90deg, #7a2e54, #a6446e, #c76a90);
    --ops-gradient-ok: linear-gradient(90deg, #1a6b48, #237A57, #30a070);
    --ops-gradient-low: linear-gradient(90deg, #a06d00, #c78a00, #dda520);
    --ops-gradient-critical: linear-gradient(90deg, #8c1414, #ba1a1a, #d42828);

    --ops-radius-sm: 0.375rem;
    --ops-radius-md: 0.5rem;
    --ops-radius-lg: 0.75rem;
    --ops-radius-xl: 1rem;
    --ops-radius-2xl: 1.25rem;
    --ops-radius-full: 9999px;

    --ops-margin: 1rem;
    --ops-gutter: 0.75rem;

    background: var(--ops-gradient-page, var(--ops-surface));
    color: var(--ops-text);
    font-family: var(--ops-font-body);
    padding: var(--ops-margin);
    border-radius: var(--ops-radius-lg);
    min-height: 100vh;
}

.dark-theme .ops-page {
    --ops-primary: #ffb0d0;
    --ops-primary-dark: #e895b8;
    --ops-primary-tint: rgba(255, 176, 208, 0.10);
    --ops-primary-surface: rgba(255, 176, 208, 0.15);
    --ops-primary-container: #7a2e54;
    --ops-on-primary: #3e0021;
    --ops-secondary: #e1c383;
    --ops-secondary-light: #e6c887;
    --ops-secondary-soft: rgba(225, 195, 131, 0.10);
    --ops-secondary-container: #58440f;
    --ops-surface: #1b1016;
    --ops-surface-container: #281c23;
    --ops-surface-container-low: #23181f;
    --ops-surface-container-high: #33262d;
    --ops-surface-container-highest: #3e3138;
    --ops-surface-container-lowest: #150b11;
    --ops-text: #f2dde6;
    --ops-text-muted: #d7c1c8;
    --ops-on-surface-variant: #d7c1c8;
    --ops-card: #281c23;
    --ops-border: rgba(248, 244, 238, 0.10);
    --ops-ok: #4CAF7A;
    --ops-ok-container: rgba(76, 175, 122, 0.15);
    --ops-low: #e6c040;
    --ops-low-container: rgba(230, 192, 64, 0.12);
    --ops-critical: #ffb4ab;
    --ops-critical-container: rgba(255, 180, 171, 0.12);
    --ops-outline: #9f8c92;
    --ops-outline-variant: #524348;
    --ops-gradient-page: linear-gradient(165deg, #1b1016 0%, #231620 25%, #1f121b 50%, #221519 75%, #1b1016 100%);
    --ops-gradient-primary: linear-gradient(135deg, #ffb0d0, #e895b8);
    --ops-gradient-progress: linear-gradient(90deg, #c76a90, #e895b8, #ffb0d0);
    --ops-gradient-ok: linear-gradient(90deg, #3a9966, #4CAF7A, #62c792);
    --ops-gradient-low: linear-gradient(90deg, #d4a830, #e6c040, #f0d460);
    --ops-gradient-critical: linear-gradient(90deg, #ef8880, #ffb4ab, #ffc8c0);
    --ops-shadow-pearl: 0 1px 3px rgba(0,0,0,0.30), 0 4px 16px -2px rgba(0,0,0,0.35);
    --ops-shadow-elevated: 0 2px 6px rgba(0,0,0,0.35), 0 12px 32px -4px rgba(0,0,0,0.45);
    --ops-shadow-luxury: 0 2px 8px rgba(0,0,0,0.35), 0 16px 48px -8px rgba(0,0,0,0.50);
    --ops-shadow-gold-glow: 0 0 20px rgba(225,195,131,0.35), 0 0 40px rgba(225,195,131,0.16);
}

@media (min-width: 768px) {
    .ops-page {
        --ops-margin: 2rem;
        --ops-gutter: 1.5rem;
    }
}

.ops-page__title,
.ops-page h2 {
    font-family: var(--ops-font-heading);
    margin-bottom: var(--ops-gutter);
    letter-spacing: -0.01em;
}

.ops-page__title {
    font-size: 1.75rem;
    font-weight: 700;
    color: var(--ops-primary);
    position: relative;
    padding-bottom: 0.75rem;
}

.ops-page__title::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 3rem;
    height: 3px;
    background: var(--ops-gradient-primary);
    border-radius: var(--ops-radius-full);
}

@media (min-width: 768px) {
    .ops-page__title {
        font-size: 2.25rem;
    }
}

.ops-page h2 {
    font-size: 1.375rem;
    font-weight: 600;
    color: var(--ops-text);
}

.ops-page table,
.ops-page .ops-data {
    font-family: var(--ops-font-data);
    font-variant-numeric: tabular-nums;
}

.ops-page .ops-mono {
    font-family: var(--ops-font-mono);
}

.ops-page .ops-accent-label {
    font-family: var(--ops-font-accent);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-size: 0.7rem;
}

.ops-page .material-icon {
    font-family: var(--ops-font-icon);
    font-weight: normal;
    font-style: normal;
    font-size: 1.25rem;
    line-height: 1;
    letter-spacing: normal;
    text-transform: none;
    display: inline-block;
    white-space: nowrap;
    word-wrap: normal;
    direction: ltr;
    -webkit-font-smoothing: antialiased;
    font-feature-settings: 'liga';
}

.ops-page .ops-grid {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    margin-bottom: var(--ops-gutter);
}

.ops-page .ops-kpi-grid {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    margin-bottom: calc(var(--ops-gutter) * 1.5);
}

@media (max-width: 767px) {
    .ops-page .ops-kpi-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 400px) {
    .ops-page .ops-kpi-grid {
        grid-template-columns: 1fr;
    }
}

.ops-page .ops-card {
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1.25rem;
    margin-bottom: var(--ops-gutter);
    box-shadow: var(--ops-shadow-pearl);
    transition: box-shadow 0.25s ease, transform 0.15s ease, border-color 0.25s ease;
    position: relative;
}

.ops-page .ops-card::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: inherit;
    background: linear-gradient(135deg, rgba(122,46,84,0.10) 0%, transparent 50%, rgba(197,155,39,0.06) 100%);
    pointer-events: none;
}

.dark-theme .ops-page .ops-card::before {
    background: linear-gradient(135deg, rgba(255,176,208,0.08) 0%, transparent 50%, rgba(225,195,131,0.05) 100%);
}

.ops-page .ops-card:hover {
    box-shadow: var(--ops-shadow-elevated);
    border-color: rgba(94,23,61,0.15);
}

.dark-theme .ops-page .ops-card:hover {
    border-color: rgba(255,176,208,0.15);
}

.ops-page .ops-card--interactive {
    cursor: pointer;
}

.ops-page .ops-card--interactive:active {
    transform: scale(0.98);
}

.ops-page .ops-card--gold {
    border-color: var(--ops-secondary);
    box-shadow: var(--ops-shadow-gold-glow);
}

.ops-page .ops-button {
    background: var(--ops-gradient-primary);
    color: var(--ops-on-primary);
    border: 0;
    border-radius: var(--ops-radius-md);
    padding: 0.625rem 1.25rem;
    cursor: pointer;
    font-family: var(--ops-font-body);
    font-weight: 600;
    font-size: 0.875rem;
    transition: all 0.2s ease;
    box-shadow: 0 2px 8px rgba(94,23,61,0.20);
    letter-spacing: 0.01em;
}

.dark-theme .ops-page .ops-button {
    background: var(--ops-primary-container);
    color: var(--ops-primary);
}

.ops-page .ops-button:hover {
    background: var(--ops-primary-dark);
    box-shadow: var(--ops-shadow-elevated);
}

.ops-page .ops-button:active {
    transform: scale(0.95);
}

.ops-page .ops-button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.ops-page .ops-button--secondary {
    background: transparent;
    color: var(--ops-primary);
    border: 1px solid var(--ops-primary);
}

.ops-page .ops-button--secondary:hover {
    background: var(--ops-primary-tint);
}

.ops-page .ops-button--gold {
    background: var(--ops-secondary-container);
    color: var(--ops-secondary);
    border: none;
}

.ops-page .ops-button--gold:hover {
    box-shadow: var(--ops-shadow-gold-glow);
}

.ops-page .ops-input {
    background: var(--ops-surface-container-lowest);
    color: var(--ops-text);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-md);
    padding: 0.625rem 0.75rem;
    width: 100%;
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.ops-page .ops-input:focus {
    outline: none;
    border-color: var(--ops-primary);
    box-shadow: 0 0 0 3px var(--ops-primary-tint), 0 0 0 1px var(--ops-primary);
}

.ops-page select.ops-input {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23524348' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.75rem center;
    padding-right: 2rem;
}

.ops-page .ops-badge {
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

.ops-page .ops-badge--ok {
    background: var(--ops-ok-container);
    color: var(--ops-ok);
}

.ops-page .ops-badge--low {
    background: var(--ops-low-container);
    color: var(--ops-low);
}

.ops-page .ops-badge--critical {
    background: var(--ops-critical-container);
    color: var(--ops-critical);
}

.ops-page .ops-progress-bar {
    height: 0.5rem;
    border-radius: var(--ops-radius-full);
    background: var(--ops-surface-container-high);
    overflow: hidden;
    position: relative;
}

.ops-page .ops-progress-bar__fill {
    height: 100%;
    border-radius: var(--ops-radius-full);
    background: var(--ops-gradient-progress);
    transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 0 8px rgba(122,46,84,0.3);
    position: relative;
}

.dark-theme .ops-page .ops-progress-bar__fill {
    box-shadow: 0 0 8px rgba(255,176,208,0.25);
}

.ops-page .ops-error {
    color: var(--ops-critical);
}

.ops-page .ops-section-label {
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
    margin-bottom: 0.75rem;
}

.ops-page .ops-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(27, 16, 22, 0.6);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    z-index: 50;
}

.ops-page .ops-modal {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: var(--ops-card);
    border-radius: var(--ops-radius-xl);
    box-shadow: var(--ops-shadow-luxury);
    z-index: 51;
    max-width: 90vw;
    max-height: 90vh;
    overflow-y: auto;
}

.ops-page .ops-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.375rem 0.875rem;
    border-radius: var(--ops-radius-full);
    border: 1px solid var(--ops-border);
    background: transparent;
    color: var(--ops-text-muted);
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.15s ease;
}

.ops-page .ops-chip:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
}

.ops-page .ops-chip--active {
    background: var(--ops-primary-container);
    border-color: var(--ops-primary-container);
    color: var(--ops-on-primary);
}

.dark-theme .ops-page .ops-chip--active {
    color: var(--ops-primary);
}

.ops-page .ops-detail-panel {
    background: var(--ops-surface-container);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1.5rem;
    box-shadow: var(--ops-shadow-elevated);
}

.ops-page .ops-stat-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.5rem 0;
    border-bottom: 1px solid var(--ops-border);
}

.ops-page .ops-stat-row:last-child {
    border-bottom: none;
}

.ops-page .ops-stat-label {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--ops-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.ops-page .ops-stat-value {
    font-family: var(--ops-font-data);
    font-size: 0.875rem;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--ops-text);
}

.ops-page .ops-icon-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2.25rem;
    height: 2.25rem;
    border-radius: var(--ops-radius-md);
    border: 1px solid var(--ops-border);
    background: var(--ops-card);
    color: var(--ops-text-muted);
    cursor: pointer;
    transition: all 0.15s ease;
}

.ops-page .ops-icon-btn:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
    background: var(--ops-primary-tint);
}

.ops-page .ops-divider {
    height: 1px;
    background: linear-gradient(90deg, transparent 0%, var(--ops-secondary) 20%, var(--ops-secondary-light) 50%, var(--ops-secondary) 80%, transparent 100%);
    margin: 1.25rem 0;
    opacity: 0.5;
}

.ops-page .ops-gold-divider {
    height: 2px;
    background: linear-gradient(90deg, transparent 0%, var(--ops-secondary) 15%, var(--ops-secondary-light) 50%, var(--ops-secondary) 85%, transparent 100%);
    margin: 1.5rem 0;
    border: none;
    box-shadow: 0 0 8px rgba(197,155,39,0.15);
}

.ops-page .ops-section-heading--gold {
    position: relative;
    padding-bottom: 0.75rem;
    margin-bottom: 1.25rem;
}
.ops-page .ops-section-heading--gold::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 3rem;
    height: 2px;
    background: linear-gradient(90deg, var(--ops-secondary), var(--ops-secondary-light));
    border-radius: var(--ops-radius-full);
    box-shadow: 0 0 6px rgba(197,155,39,0.20);
}

.ops-page .ops-card--glass {
    background: color-mix(in srgb, var(--ops-card) 85%, transparent);
    backdrop-filter: blur(16px) saturate(1.4);
    -webkit-backdrop-filter: blur(16px) saturate(1.4);
    border: 1px solid color-mix(in srgb, var(--ops-border) 60%, transparent);
}

.ops-page .ops-card--elevated {
    box-shadow: var(--ops-shadow-elevated);
    border: 1px solid color-mix(in srgb, var(--ops-primary) 12%, transparent);
}

.ops-page .ops-luxury-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.25rem 0.75rem;
    background: linear-gradient(135deg, var(--ops-secondary-soft), rgba(197,155,39,0.08));
    border: 1px solid var(--ops-secondary-soft);
    border-radius: var(--ops-radius-full);
    font-family: var(--ops-font-accent);
    font-size: 0.6875rem;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--ops-secondary);
}

.ops-page .ops-stat-highlight {
    font-family: var(--ops-font-data);
    font-variant-numeric: tabular-nums;
    font-size: 2.25rem;
    font-weight: 700;
    color: var(--ops-text);
    letter-spacing: -0.03em;
    line-height: 1.1;
}

.ops-page .ops-section-banner {
    background: linear-gradient(135deg, var(--ops-primary-tint) 0%, var(--ops-surface-container-low) 100%);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1.5rem;
    margin-bottom: var(--ops-gutter);
    position: relative;
    overflow: hidden;
}
.ops-page .ops-section-banner::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ops-primary), var(--ops-secondary), var(--ops-primary));
}

.ops-page .ops-accent-line {
    display: block;
    width: 2.5rem;
    height: 2px;
    background: linear-gradient(90deg, var(--ops-secondary), var(--ops-secondary-light));
    border-radius: var(--ops-radius-full);
    margin-top: 0.5rem;
}

.ops-page ~ .site-footer-wrapper {
    display: none;
}

.ops-page ~ .bottom-nav {
    display: none;
}
</style>
