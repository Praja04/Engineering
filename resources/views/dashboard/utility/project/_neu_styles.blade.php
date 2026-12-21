<style>
    /* =========================================================================
       Neomorphism (Soft UI) Design System — Project Engineering Utility
       Palette verified with WCAG AA contrast checker (>= 4.5:1 normal text)
       ========================================================================= */
    .neu-canvas {
        --neu-bg: #E6ECF5;
        --neu-surface: #FFFFFF;
        --neu-control-bg: #F4F7FC;
        --neu-btn-bg: #F8FAFD;
        --neu-border: #CBD5E1;
        --neu-panel-border: #D6DFEC;
        --neu-table-bg: #FFFFFF;
        --neu-table-head: #EDF2F9;
        --neu-table-head-ink: #334155;
        --neu-table-sub: #F6F9FC;
        --neu-table-hover: #F1F6FC;
        --neu-light: #FFFFFF;
        --neu-dark: #CBD5E4;
        --neu-divider: #DCE4F0;
        --neu-ink: #162032;
        --neu-muted: #475569;
        --neu-accent: #284B8C;
        --neu-accent-text: #284B8C;
        --neu-accent-ink: #FFFFFF;
        --neu-success: #0E7452;
        --neu-danger: #B91C1C;
        --neu-warning: #9A4A06;

        --neu-shadow-raised: 6px 6px 16px var(--neu-dark), -4px -4px 12px var(--neu-light);
        --neu-shadow-raised-sm: 2px 2px 6px var(--neu-dark), -2px -2px 5px var(--neu-light);
        --neu-shadow-inset: inset 3px 3px 7px #D3DCEB, inset -3px -3px 7px #FFFFFF;
        --neu-shadow-inset-sm: inset 2px 2px 4px #D5DFEE, inset -2px -2px 4px #FFFFFF;

        background-color: var(--neu-bg);
        color: var(--neu-ink);
        min-height: calc(100vh - 70px);
    }

    [data-layout-mode="dark"] .neu-canvas,
    [data-bs-theme="dark"] .neu-canvas {
        --neu-bg: #101522;
        --neu-surface: #1A2236;
        --neu-control-bg: #131A2A;
        --neu-btn-bg: #222D45;
        --neu-border: #334366;
        --neu-panel-border: #283552;
        --neu-table-bg: #1A2236;
        --neu-table-head: #222D45;
        --neu-table-head-ink: #CBD5E1;
        --neu-table-sub: #151C2D;
        --neu-table-hover: #212C45;
        --neu-light: #25314D;
        --neu-dark: #0A0E17;
        --neu-divider: #2A3652;
        --neu-ink: #F1F5F9;
        --neu-muted: #94A3B8;
        --neu-accent: #2E5AA8;
        --neu-accent-text: #7CB3FF;
        --neu-accent-ink: #FFFFFF;
        --neu-success: #34D399;
        --neu-danger: #F87171;
        --neu-warning: #FBBF24;

        --neu-shadow-raised: 6px 6px 16px #090C14, -3px -3px 10px #222D47;
        --neu-shadow-raised-sm: 2px 2px 6px #090C14, -2px -2px 5px #222D47;
        --neu-shadow-inset: inset 3px 3px 7px #0B0F1A, inset -3px -3px 7px #232F4A;
        --neu-shadow-inset-sm: inset 2px 2px 4px #0B0F1A, inset -2px -2px 4px #232F4A;
    }

    /* Base Interaction Affordances (R-32 & R-39) */
    .neu-canvas a[href],
    .neu-canvas button:not(:disabled),
    .neu-canvas select:not(:disabled),
    .neu-canvas summary,
    .neu-canvas label[for],
    .neu-canvas input[type="checkbox"]:not(:disabled),
    .neu-canvas input[type="radio"]:not(:disabled),
    .neu-canvas [role="button"]:not([aria-disabled="true"]),
    .neu-canvas [role="tab"]:not([aria-disabled="true"]) {
        cursor: pointer;
    }
    .neu-canvas button:disabled,
    .neu-canvas input:disabled,
    .neu-canvas select:disabled {
        cursor: not-allowed;
        opacity: 0.55;
    }
    .neu-canvas :is(a, button, input, select, textarea, [tabindex]):focus-visible {
        outline: 2px solid var(--neu-accent);
        outline-offset: 2px;
    }

    /* Typography helpers */
    .neu-ink { color: var(--neu-ink) !important; }
    .neu-muted { color: var(--neu-muted) !important; }
    .neu-accent-text { color: var(--neu-accent-text) !important; }
    .neu-success-text { color: var(--neu-success) !important; }
    .neu-danger-text { color: var(--neu-danger) !important; }
    .neu-warning-text { color: var(--neu-warning) !important; }
    .neu-tabular { font-variant-numeric: tabular-nums; }
    .neu-code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        letter-spacing: 0.01em;
    }

    /* Tactile Surfaces (Extruded vs Recessed) */
    .neu-panel {
        background: var(--neu-surface);
        border-radius: 16px;
        box-shadow: var(--neu-shadow-raised);
        border: 1px solid var(--neu-panel-border);
    }

    .neu-well {
        background: var(--neu-control-bg);
        border-radius: 12px;
        box-shadow: var(--neu-shadow-inset);
        border: 1px solid var(--neu-divider);
    }

    .neu-divider-b { border-bottom: 1px solid var(--neu-divider) !important; }
    .neu-divider-t { border-top: 1px solid var(--neu-divider) !important; }

    /* Tactile Push-Buttons (Extruded at rest, Pressed on active) */
    .neu-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 36px;
        padding: 6px 14px;
        font-size: 12.5px;
        font-weight: 600;
        border-radius: 10px;
        border: 1px solid var(--neu-border);
        background: var(--neu-btn-bg);
        color: var(--neu-ink);
        box-shadow: var(--neu-shadow-raised-sm);
        text-decoration: none;
        transition: box-shadow 0.14s ease, transform 0.12s ease, color 0.14s ease, border-color 0.14s ease;
    }
    .neu-btn:hover {
        color: var(--neu-accent-text);
        border-color: var(--neu-accent-text);
        box-shadow: 3px 3px 9px var(--neu-dark), -3px -3px 8px var(--neu-light);
    }
    .neu-btn:active,
    .neu-btn.is-pressed {
        box-shadow: var(--neu-shadow-inset-sm);
        color: var(--neu-accent-text);
    }
    .neu-btn-sm {
        min-height: 32px;
        padding: 4px 11px;
        font-size: 12px;
        border-radius: 8px;
    }
    .neu-btn-primary {
        background: var(--neu-accent);
        color: var(--neu-accent-ink) !important;
        border-color: transparent;
        box-shadow: 4px 4px 10px var(--neu-dark), -3px -3px 8px var(--neu-light);
    }
    .neu-btn-primary:hover {
        filter: brightness(1.07);
        color: var(--neu-accent-ink) !important;
    }
    .neu-btn-primary:active {
        box-shadow: inset 3px 3px 6px rgba(0, 0, 0, 0.28);
    }
    .neu-btn-danger {
        color: var(--neu-danger);
    }
    .neu-btn-danger:hover {
        color: var(--neu-danger);
    }

    /* Tactile Recessed Inputs & Selects */
    .neu-input,
    .neu-select,
    .neu-textarea {
        width: 100%;
        background: var(--neu-control-bg) !important;
        color: var(--neu-ink) !important;
        border: 1px solid var(--neu-border) !important;
        border-radius: 10px !important;
        box-shadow: var(--neu-shadow-inset-sm) !important;
        padding: 8px 12px;
        font-size: 13px;
        transition: box-shadow 0.14s ease, border-color 0.14s ease;
    }
    .neu-input:focus,
    .neu-select:focus,
    .neu-textarea:focus {
        border-color: var(--neu-accent) !important;
        outline: none;
    }
    .neu-input-sm,
    .neu-select-sm {
        padding: 6px 10px;
        font-size: 12.5px;
        border-radius: 8px !important;
    }

    /* Tactile Segmented Switcher (Recessed trough + Extruded active pill) */
    .neu-trough {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 4px;
        padding: 4px;
        border-radius: 12px;
        background: var(--neu-surface);
        box-shadow: var(--neu-shadow-inset-sm);
    }
    .neu-trough-btn {
        border: none;
        background: transparent;
        color: var(--neu-muted);
        font-size: 12.5px;
        font-weight: 600;
        padding: 7px 14px;
        border-radius: 9px;
        transition: all 0.14s ease;
    }
    .neu-trough-btn:hover {
        color: var(--neu-ink);
    }
    .neu-trough-btn.active {
        background: var(--neu-surface);
        color: var(--neu-accent-text);
        box-shadow: var(--neu-shadow-raised-sm);
    }

    /* Radio Segmented Buttons */
    .neu-seg-group {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .neu-seg-group .btn-check + label {
        padding: 7px 14px;
        font-size: 12.5px;
        font-weight: 600;
        border-radius: 10px;
        background: var(--neu-surface);
        color: var(--neu-muted);
        box-shadow: var(--neu-shadow-raised-sm);
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: all 0.14s ease;
    }
    [data-layout-mode="dark"] .neu-seg-group .btn-check + label,
    [data-bs-theme="dark"] .neu-seg-group .btn-check + label {
        border-color: rgba(255, 255, 255, 0.04);
    }
    .neu-seg-group .btn-check:checked + label {
        box-shadow: var(--neu-shadow-inset-sm);
        color: var(--neu-accent-text);
        border-color: var(--neu-accent-text);
    }

    /* Recessed Progress Track */
    .neu-track {
        height: 8px;
        border-radius: 999px;
        background: var(--neu-surface);
        box-shadow: var(--neu-shadow-inset-sm);
        overflow: hidden;
    }
    .neu-track-sm { height: 6px; }
    .neu-track-fill {
        height: 100%;
        border-radius: 999px;
        background: var(--neu-accent);
        transition: width 0.2s ease;
    }
    .neu-track-fill.is-done { background: var(--neu-success); }
    .neu-track-fill.is-late { background: var(--neu-danger); }

    /* Status Indicator (Dot + Text, never color-only) */
    .neu-dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        display: inline-block;
        flex-shrink: 0;
    }
    .neu-dot-done { background: var(--neu-success); }
    .neu-dot-active { background: var(--neu-accent); }
    .neu-dot-late { background: var(--neu-danger); }
    .neu-dot-warn { background: var(--neu-warning); }
    .neu-dot-muted { background: var(--neu-muted); opacity: 0.55; }
    .neu-dot-open { border: 2px solid var(--neu-muted); background: transparent; width: 10px; height: 10px; }

    /* Clean Table inside extruded panel (Pure White in Light, Midnight Navy in Dark) */
    .neu-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        color: var(--neu-ink);
        background-color: var(--neu-table-bg);
    }
    .neu-table thead th {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--neu-table-head-ink);
        padding: 12px 14px;
        border-bottom: 2px solid var(--neu-border);
        background-color: var(--neu-table-head);
        white-space: nowrap;
    }
    .neu-table tbody td {
        padding: 12px 14px;
        border-bottom: 1px solid var(--neu-divider);
        background-color: var(--neu-table-bg);
        color: var(--neu-ink);
        vertical-align: middle;
    }
    .neu-table tbody tr:last-child td { border-bottom: none; }
    .neu-table tbody tr:hover td {
        background-color: var(--neu-table-hover);
    }

    /* Tactile Weekly Gantt Matrix (Pure White in Light, Midnight Navy in Dark) */
    .neu-gantt {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
        color: var(--neu-ink);
        background-color: var(--neu-table-bg);
    }
    .neu-gantt thead th {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--neu-table-head-ink);
        padding: 11px 10px;
        border-bottom: 2px solid var(--neu-border);
        border-right: 1px solid var(--neu-divider);
        background-color: var(--neu-table-head);
        white-space: nowrap;
    }
    .neu-gantt thead th.week-col {
        min-width: 82px;
        text-align: center;
    }
    .neu-gantt tbody td {
        padding: 10px 10px;
        border-bottom: 1px solid var(--neu-divider);
        border-right: 1px solid var(--neu-divider);
        background-color: var(--neu-table-bg);
        color: var(--neu-ink);
        vertical-align: middle;
    }
    .neu-gantt tbody td.week-cell {
        padding: 6px 5px;
    }
    .neu-gantt-bar {
        height: 26px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        padding: 0 9px;
        color: #FFFFFF;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        box-shadow: 2px 2px 5px var(--neu-dark), -1px -1px 3px var(--neu-light);
    }
    .neu-gantt-bar.is-fallback {
        opacity: 0.78;
        background-image: repeating-linear-gradient(45deg, rgba(255,255,255,0.16), rgba(255,255,255,0.16) 5px, transparent 5px, transparent 10px);
    }
    .neu-gantt tfoot td {
        font-weight: 700;
        padding: 11px 10px;
        background-color: var(--neu-table-head);
        color: var(--neu-ink);
        border-top: 2px solid var(--neu-divider);
        border-right: 1px solid var(--neu-divider);
    }

    /* Phase 5-Segment Indicator */
    .neu-phase-segs {
        display: inline-flex;
        gap: 4px;
        width: 88px;
        padding: 3px;
        border-radius: 99px;
        box-shadow: var(--neu-shadow-inset-sm);
    }
    .neu-phase-segs span {
        height: 5px;
        flex: 1;
        border-radius: 99px;
        background: transparent;
    }
    .neu-phase-segs span.seg-done { background: var(--neu-success); }
    .neu-phase-segs span.seg-active { background: var(--neu-accent); }
    .neu-phase-segs span.seg-late { background: var(--neu-danger); }

    /* Mobile tap targets (R-03) & Reduced Motion (R-39) */
    @media (max-width: 767.98px) {
        .neu-btn { min-height: 44px; }
        .neu-trough-btn { min-height: 40px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .neu-canvas *,
        .neu-canvas *::before,
        .neu-canvas *::after {
            transition: none !important;
            animation: none !important;
        }
    }
</style>
