<style>
    :root {
        color-scheme: dark;
        --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;
        --font-display: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;
        --forge-canvas: #131313;
        --forge-surface: #1c1b1b;
        --forge-surface-2: #201f1f;
        --forge-surface-3: #2a2a2a;
        --forge-border: #333534;
        --forge-border-strong: #3c4a42;
        --forge-text: #e5e2e1;
        --forge-text-muted: #b1b6bc;
        --forge-text-faint: #7d858f;
        --forge-accent: #10b981;
        --forge-accent-strong: #4edea3;
        --forge-warning: #ffb95f;
        --forge-danger: #ff8a80;
        --forge-shadow: 0 16px 32px rgba(0, 0, 0, 0.22);
    }

    :root[data-theme='light'] {
        color-scheme: light;
        --forge-canvas: #f8f9ff;
        --forge-surface: #ffffff;
        --forge-surface-2: #eef4ff;
        --forge-surface-3: #e2e8f5;
        --forge-border: #dce3ef;
        --forge-border-strong: #bbc7d4;
        --forge-text: #151c25;
        --forge-text-muted: #485563;
        --forge-text-faint: #6f7b88;
        --forge-accent: #006c49;
        --forge-accent-strong: #10b981;
        --forge-warning: #b87400;
        --forge-danger: #ba1a1a;
        --forge-shadow: 0 18px 40px rgba(17, 24, 39, 0.08);
    }

    * {
        box-sizing: border-box;
    }

    html {
        background: var(--forge-canvas);
        color: var(--forge-text);
        font-family: var(--font-sans);
        scroll-behavior: smooth;
    }

    body {
        margin: 0;
        min-height: 100vh;
        background:
            radial-gradient(circle at top left, color-mix(in srgb, var(--forge-accent) 10%, transparent) 0, transparent 30%),
            var(--forge-canvas);
        color: var(--forge-text);
    }

    a {
        color: inherit;
        text-decoration: none;
    }

    button,
    input,
    select {
        font: inherit;
    }

    .forge-shell {
        min-height: 100vh;
    }

    .forge-topbar {
        position: sticky;
        top: 0;
        z-index: 50;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.875rem 1.5rem;
        background: color-mix(in srgb, var(--forge-canvas) 92%, transparent);
        border-bottom: 1px solid var(--forge-border);
        backdrop-filter: blur(16px);
    }

    .forge-brand {
        display: flex;
        align-items: center;
        gap: 1rem;
        font-family: var(--font-display);
        text-transform: uppercase;
        letter-spacing: 0.08em;
    }

    .forge-brand-mark {
        color: var(--forge-accent-strong);
        font-size: 1.625rem;
        font-weight: 700;
        letter-spacing: -0.03em;
    }

    .forge-brand-copy {
        color: var(--forge-text-muted);
        font-size: 0.75rem;
        white-space: nowrap;
    }

    .forge-topbar-actions {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .forge-user-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        min-height: 2.75rem;
        padding: 0.75rem 0.9rem;
        border: 1px solid var(--forge-border);
        border-radius: 0.5rem;
        background: var(--forge-surface);
        color: var(--forge-text);
        font-size: 0.82rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }

    .forge-icon-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.75rem;
        height: 2.75rem;
        border: 1px solid var(--forge-border);
        border-radius: 0.5rem;
        background: var(--forge-surface);
        color: var(--forge-text-muted);
        transition:
            color 180ms ease,
            border-color 180ms ease,
            background 180ms ease;
        cursor: pointer;
    }

    .forge-icon-button:hover,
    .forge-icon-button:focus-visible,
    .forge-button:hover,
    .forge-button:focus-visible,
    .forge-nav-item:hover,
    .forge-nav-item:focus-visible {
        color: var(--forge-accent-strong);
        border-color: var(--forge-accent);
        outline: none;
    }

    .forge-theme-toggle {
        min-width: 8.75rem;
        gap: 0.625rem;
        padding-inline: 0.9rem;
        width: auto;
    }

    .forge-search {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        min-width: min(21rem, 42vw);
        padding: 0.875rem 1rem;
        border: 1px solid var(--forge-border);
        border-radius: 0.5rem;
        background: var(--forge-surface);
        color: var(--forge-text-muted);
    }

    .forge-search input {
        width: 100%;
        border: 0;
        background: transparent;
        color: var(--forge-text);
        outline: none;
    }

    .forge-layout {
        display: grid;
        grid-template-columns: 17rem minmax(0, 1fr);
        min-height: calc(100vh - 4.75rem);
    }

    .forge-sidebar {
        position: sticky;
        top: 4.75rem;
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        height: calc(100vh - 4.75rem);
        padding: 1.5rem 1.25rem;
        border-right: 1px solid var(--forge-border);
        background: color-mix(in srgb, var(--forge-canvas) 94%, transparent);
    }

    .forge-sidebar-title {
        font-family: var(--font-display);
        color: var(--forge-accent-strong);
        font-size: 1rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .forge-sidebar-caption {
        color: var(--forge-text-faint);
        font-size: 0.75rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .forge-nav {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .forge-nav-item {
        display: flex;
        align-items: center;
        gap: 0.875rem;
        padding: 0.9rem 1rem;
        border-left: 2px solid transparent;
        border-radius: 0.5rem;
        color: var(--forge-text-muted);
        transition:
            color 180ms ease,
            border-color 180ms ease,
            background 180ms ease;
    }

    .forge-nav-item.is-active {
        border-color: var(--forge-accent);
        background: color-mix(in srgb, var(--forge-accent) 10%, var(--forge-surface));
        color: var(--forge-accent-strong);
    }

    .forge-side-status {
        margin-top: auto;
        padding: 1rem;
        border: 1px solid var(--forge-border);
        border-radius: 0.75rem;
        background: var(--forge-surface);
    }

    .forge-main {
        padding: 2rem;
    }

    .forge-stack {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        max-width: 96rem;
    }

    .forge-header {
        display: flex;
        align-items: end;
        justify-content: space-between;
        gap: 1rem;
    }

    .forge-eyebrow {
        color: var(--forge-accent-strong);
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    .forge-title {
        margin: 0;
        font-family: var(--font-display);
        font-size: clamp(2rem, 4vw, 3.25rem);
        font-weight: 700;
        letter-spacing: -0.03em;
        line-height: 1;
    }

    .forge-subtitle {
        color: var(--forge-text-muted);
        font-size: 1rem;
        line-height: 1.6;
        max-width: 48rem;
    }

    .forge-button-row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .forge-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.625rem;
        min-height: 3rem;
        padding: 0.85rem 1.1rem;
        border: 1px solid var(--forge-border);
        border-radius: 0.5rem;
        background: var(--forge-surface);
        color: var(--forge-text);
        font-size: 0.85rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        cursor: pointer;
    }

    .forge-button--primary {
        border-color: var(--forge-accent);
        background: var(--forge-accent);
        color: white;
    }

    .forge-grid {
        display: grid;
        gap: 1rem;
    }

    .forge-grid--kpis {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .forge-grid--content {
        grid-template-columns: minmax(0, 1.75fr) minmax(20rem, 0.8fr);
    }

    .forge-panel {
        border: 1px solid var(--forge-border);
        border-radius: 1rem;
        background: var(--forge-surface);
        box-shadow: var(--forge-shadow);
    }

    .forge-panel__header {
        display: flex;
        align-items: start;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.25rem 1.25rem 0;
    }

    .forge-panel__body {
        padding: 1.25rem;
    }

    .forge-panel__title {
        font-family: var(--font-display);
        font-size: 1.5rem;
        font-weight: 600;
        letter-spacing: -0.02em;
    }

    .forge-panel__subtitle {
        color: var(--forge-text-muted);
        font-size: 0.9rem;
        margin-top: 0.25rem;
    }

    .forge-banner {
        padding: 1rem 1.1rem;
        border: 1px solid var(--forge-border);
        border-radius: 0.75rem;
        background: var(--forge-surface);
        color: var(--forge-text);
        font-weight: 600;
    }

    .forge-banner--success {
        border-color: color-mix(in srgb, var(--forge-accent) 45%, var(--forge-border));
        background: color-mix(in srgb, var(--forge-accent) 10%, var(--forge-surface));
    }

    .forge-banner--danger {
        border-color: color-mix(in srgb, var(--forge-danger) 45%, var(--forge-border));
        background: color-mix(in srgb, var(--forge-danger) 10%, var(--forge-surface));
    }

    .forge-error-list {
        margin: 0;
        padding-left: 1rem;
    }

    .forge-stat {
        position: relative;
        overflow: hidden;
        padding: 1.25rem;
        border: 1px solid var(--forge-border);
        border-radius: 0.875rem;
        background: var(--forge-surface);
    }

    .forge-stat::before {
        content: '';
        position: absolute;
        inset: 0 auto 0 0;
        width: 4px;
        background: var(--forge-tone, var(--forge-accent));
    }

    .forge-stat__top {
        display: flex;
        align-items: start;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .forge-stat__label {
        color: var(--forge-text-muted);
        font-size: 0.82rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .forge-stat__value {
        display: flex;
        align-items: baseline;
        gap: 0.35rem;
        margin-top: 0.9rem;
        font-family: var(--font-display);
        font-size: clamp(2rem, 4vw, 3rem);
        font-weight: 700;
        line-height: 1;
        letter-spacing: -0.03em;
    }

    .forge-stat__suffix {
        color: var(--forge-text-muted);
        font-size: 1rem;
        font-family: var(--font-sans);
        font-weight: 500;
    }

    .forge-stat__meta {
        margin-top: 1rem;
        color: var(--forge-tone, var(--forge-accent));
        font-size: 0.82rem;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }

    .forge-health-list,
    .forge-module-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .forge-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    .forge-health-item,
    .forge-module-item {
        display: grid;
        gap: 0.5rem;
        padding: 1rem;
        border: 1px solid var(--forge-border);
        border-radius: 0.75rem;
        background: var(--forge-surface-2);
    }

    .forge-health-item {
        grid-template-columns: auto 1fr auto;
        align-items: center;
    }

    .forge-health-item__detail,
    .forge-module-item__detail {
        color: var(--forge-text-faint);
        font-size: 0.84rem;
        line-height: 1.5;
    }

    .forge-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.45rem 0.65rem;
        border-radius: 0.45rem;
        border: 1px solid color-mix(in srgb, var(--forge-tone, var(--forge-accent)) 32%, var(--forge-border));
        background: color-mix(in srgb, var(--forge-tone, var(--forge-accent)) 12%, var(--forge-surface));
        color: var(--forge-tone, var(--forge-accent));
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .forge-chart {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 1rem;
        align-items: end;
        min-height: 22rem;
        padding-top: 1rem;
    }

    .forge-chart__column {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.75rem;
    }

    .forge-chart__bars {
        display: flex;
        align-items: end;
        gap: 0.35rem;
        width: 100%;
        height: 16rem;
        padding: 0 0.5rem;
        border-bottom: 1px solid var(--forge-border);
    }

    .forge-chart__bar {
        width: 100%;
        border-radius: 0.35rem 0.35rem 0 0;
        background: color-mix(in srgb, var(--forge-tone, var(--forge-accent)) 28%, transparent);
        border: 1px solid color-mix(in srgb, var(--forge-tone, var(--forge-accent)) 70%, var(--forge-border));
        border-bottom: 0;
    }

    .forge-chart__label {
        font-size: 0.78rem;
        color: var(--forge-text-muted);
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .forge-chart__label.is-flagged {
        color: var(--forge-danger);
        font-weight: 700;
    }

    .forge-legend {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .forge-legend__item {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--forge-text-muted);
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .forge-legend__swatch {
        width: 0.95rem;
        height: 0.95rem;
        border-radius: 0.2rem;
        background: var(--forge-tone, var(--forge-accent));
    }

    .forge-table-wrap {
        overflow-x: auto;
    }

    .forge-table {
        width: 100%;
        border-collapse: collapse;
    }

    .forge-table th,
    .forge-table td {
        padding: 1rem 1.1rem;
        border-top: 1px solid var(--forge-border);
        text-align: left;
        white-space: nowrap;
    }

    .forge-table th {
        color: var(--forge-text-muted);
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        background: color-mix(in srgb, var(--forge-surface) 78%, var(--forge-canvas));
    }

    .forge-table td {
        font-size: 0.95rem;
        color: var(--forge-text);
    }

    .forge-table tr:hover td {
        background: color-mix(in srgb, var(--forge-accent) 6%, var(--forge-surface));
    }

    .forge-form,
    .forge-inline-form {
        display: flex;
        flex-direction: column;
        gap: 0.9rem;
    }

    .forge-inline-form {
        margin-top: 0.75rem;
        min-width: 14rem;
    }

    .forge-field {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .forge-field__label {
        color: var(--forge-text-muted);
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .forge-field__error {
        color: var(--forge-danger);
        font-size: 0.8rem;
    }

    .forge-input {
        width: 100%;
        padding: 0.8rem 0.9rem;
        border: 1px solid var(--forge-border);
        border-radius: 0.5rem;
        background: var(--forge-surface);
        color: var(--forge-text);
        resize: vertical;
    }

    .forge-input:focus {
        outline: 1px solid var(--forge-accent);
        border-color: var(--forge-accent);
    }

    .forge-pagination {
        margin-top: 1rem;
        color: var(--forge-text-muted);
    }

    .forge-pagination nav {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        align-items: center;
        justify-content: space-between;
    }

    .forge-pagination svg {
        width: 1rem;
        height: 1rem;
    }

    .forge-pagination a,
    .forge-pagination span {
        color: inherit;
    }

    .forge-mono {
        font-family: ui-monospace, 'SFMono-Regular', Consolas, monospace;
        letter-spacing: 0.02em;
    }

    .forge-accent-success {
        --forge-tone: var(--forge-accent-strong);
    }

    .forge-accent-warning {
        --forge-tone: var(--forge-warning);
    }

    .forge-accent-danger {
        --forge-tone: var(--forge-danger);
    }

    .flex {
        display: flex;
    }

    .flex-col {
        flex-direction: column;
    }

    .items-center {
        align-items: center;
    }

    .items-start {
        align-items: flex-start;
    }

    .justify-between {
        justify-content: space-between;
    }

    .gap-1 {
        gap: 0.25rem;
    }

    .gap-3 {
        gap: 0.75rem;
    }

    .text-\[1rem\] {
        font-size: 1rem;
    }

    .text-\[1\.1rem\] {
        font-size: 1.1rem;
    }

    .text-\[1\.15rem\] {
        font-size: 1.15rem;
    }

    .text-\[1\.35rem\] {
        font-size: 1.35rem;
    }

    .opacity-70 {
        opacity: 0.7;
    }

    .material-symbols-outlined {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        line-height: 1;
    }

    @media (max-width: 1100px) {
        .forge-layout {
            grid-template-columns: 1fr;
        }

        .forge-sidebar {
            position: static;
            height: auto;
            border-right: 0;
            border-bottom: 1px solid var(--forge-border);
        }

        .forge-grid--content,
        .forge-grid--kpis {
            grid-template-columns: 1fr 1fr;
        }

        .forge-detail-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 720px) {
        .forge-topbar {
            padding: 0.9rem 1rem;
        }

        .forge-topbar,
        .forge-topbar-actions {
            flex-wrap: wrap;
        }

        .forge-brand {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.25rem;
        }

        .forge-search {
            display: none;
        }

        .forge-main {
            padding: 1rem;
        }

        .forge-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .forge-grid--content,
        .forge-grid--kpis,
        .forge-chart,
        .forge-health-item,
        .forge-detail-grid {
            grid-template-columns: 1fr;
        }

        .forge-chart {
            min-height: auto;
        }

        .forge-chart__bars {
            height: 10rem;
        }
    }
</style>
<script>
    {!! file_get_contents(resource_path('js/app.js')) !!}
</script>
