@extends('layouts.app')

@section('title', 'Retail Machine Monitor (D1 - D20)')

@section('styles')
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
<style>
    /* ══════════════════════════════════════════════════════
       RETAIL MACHINE MONITOR — CLEAN INDUSTRIAL UI (D1 - D20)
       Crisp, flat-structured enterprise layout for TV / Laptop / Tablet
    ══════════════════════════════════════════════════════ */
    :root {
        --rm-bg: #f3f4f6;
        --rm-surface: #ffffff;
        --rm-surface-alt: #f9fafb;
        --rm-border: #e5e7eb;
        --rm-border-strong: #d1d5db;
        --rm-text: #111827;
        --rm-muted: #6b7280;
        --rm-accent: #1e293b;
        --rm-accent-text: #ffffff;
        --rm-blue: #1d4ed8;
        --rm-green: #15803d;
        --rm-green-bg: #f0fdf4;
        --rm-green-border: #bbf7d0;
        --rm-amber: #b45309;
        --rm-amber-bg: #fffbeb;
        --rm-amber-border: #f59e0b;
        --rm-red: #b91c1c;
        --rm-red-bg: #fef2f2;
        --rm-red-border: #dc2626;
        --rm-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        /* Variable aliases for drawer inline styles */
        --v14-text: var(--rm-text);
        --v14-muted: var(--rm-muted);
        --v14-primary: var(--rm-blue);
        --v14-success: var(--rm-green);
        --v14-warning: var(--rm-amber);
        --v14-danger: var(--rm-red);
    }

    [data-layout-mode="dark"] {
        --rm-bg: #0f1419;
        --rm-surface: #161d26;
        --rm-surface-alt: #1c2530;
        --rm-border: #27313f;
        --rm-border-strong: #374151;
        --rm-text: #f3f4f6;
        --rm-muted: #9ca3af;
        --rm-accent: #e5e7eb;
        --rm-accent-text: #111827;
        --rm-blue: #60a5fa;
        --rm-green: #4ade80;
        --rm-green-bg: rgba(21, 128, 61, 0.16);
        --rm-green-border: rgba(74, 222, 128, 0.35);
        --rm-amber: #fbbf24;
        --rm-amber-bg: rgba(180, 83, 9, 0.22);
        --rm-amber-border: #f59e0b;
        --rm-red: #f87171;
        --rm-red-bg: rgba(185, 28, 28, 0.24);
        --rm-red-border: #ef4444;
        --rm-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
    }

    .hmi-v14-wrap {
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        color: var(--rm-text);
        background: var(--rm-bg);
        min-height: calc(100vh - 70px);
        padding: 14px 18px 84px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    /* ── Header Bar ── */
    .v14-header {
        background: var(--rm-surface);
        border: 1px solid var(--rm-border);
        border-radius: 8px;
        padding: 11px 16px;
        box-shadow: var(--rm-shadow);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        flex-shrink: 0;
    }

    .v14-title-group {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .v14-title {
        font-size: 1.08rem;
        font-weight: 700;
        letter-spacing: -0.015em;
        margin: 0;
        color: var(--rm-text);
    }

    .v14-subtitle {
        font-size: 11.5px;
        color: var(--rm-muted);
        margin: 1px 0 0;
        font-weight: 500;
    }

    .v14-header-controls {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* ── Mode Switcher ── */
    .v14-mode-switcher {
        display: inline-flex;
        background: var(--rm-surface-alt);
        border: 1px solid var(--rm-border);
        border-radius: 6px;
        padding: 2px;
        gap: 2px;
    }

    .v14-mode-btn {
        border: none;
        background: transparent;
        color: var(--rm-muted);
        font-size: 11.5px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        transition: background .15s, color .15s;
    }

    .v14-mode-btn:hover {
        color: var(--rm-text);
    }

    .v14-mode-btn.active {
        background: var(--rm-accent);
        color: var(--rm-accent-text);
    }

    .v14-clock-pill {
        font-family: 'JetBrains Mono', monospace;
        font-size: 12px;
        font-weight: 600;
        padding: 5px 10px;
        border-radius: 6px;
        background: var(--rm-surface-alt);
        border: 1px solid var(--rm-border);
        color: var(--rm-text);
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .v14-live-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #16a34a;
    }

    .v14-live-dot.offline {
        background: #dc2626;
    }

    .v14-icon-btn {
        width: 32px;
        height: 32px;
        border-radius: 6px;
        border: 1px solid var(--rm-border);
        background: var(--rm-surface-alt);
        color: var(--rm-text);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .v14-icon-btn:hover {
        background: var(--rm-border);
    }

    /* ── KPI Summary Strip (Flat Enterprise Metric Cards) ── */
    .v14-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        flex-shrink: 0;
    }

    .v14-kpi-card {
        background: var(--rm-surface);
        border: 1px solid var(--rm-border);
        border-top: 3px solid var(--rm-border-strong);
        border-radius: 8px;
        padding: 11px 14px;
        box-shadow: var(--rm-shadow);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .v14-kpi-card.kpi-dt { border-top-color: #dc2626; }
    .v14-kpi-card.kpi-ok { border-top-color: #16a34a; }
    .v14-kpi-card.kpi-ev { border-top-color: #1d4ed8; }
    .v14-kpi-card.kpi-dur { border-top-color: #d97706; }

    .v14-kpi-card.alert-active {
        background: var(--rm-red-bg);
        border-color: var(--rm-red-border);
    }

    .v14-kpi-label {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--rm-muted);
    }

    .v14-kpi-val {
        font-family: 'JetBrains Mono', monospace;
        font-size: 1.4rem;
        font-weight: 700;
        line-height: 1.15;
        margin-top: 3px;
        color: var(--rm-text);
    }

    .v14-kpi-sub {
        font-size: 11px;
        color: var(--rm-muted);
        font-weight: 500;
        margin-top: 2px;
    }

    /* ── Filter & Search Bar ── */
    .v14-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        flex-shrink: 0;
    }

    .v14-filter-pills {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .v14-pill-btn {
        border: 1px solid var(--rm-border);
        background: var(--rm-surface);
        color: var(--rm-muted);
        font-size: 11.5px;
        font-weight: 600;
        padding: 5px 11px;
        border-radius: 6px;
        cursor: pointer;
        transition: all .15s;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .v14-pill-btn:hover {
        border-color: var(--rm-border-strong);
        color: var(--rm-text);
    }

    .v14-pill-btn.active {
        background: var(--rm-accent);
        border-color: var(--rm-accent);
        color: var(--rm-accent-text);
    }

    .v14-pill-btn.danger-pill.active {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    .v14-search-box {
        position: relative;
        width: 210px;
    }

    .v14-search-box i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--rm-muted);
        font-size: 13px;
    }

    .v14-search-box input {
        width: 100%;
        padding: 5px 10px 5px 30px;
        border-radius: 6px;
        border: 1px solid var(--rm-border);
        background: var(--rm-surface);
        color: var(--rm-text);
        font-size: 12px;
        font-weight: 500;
        outline: none;
    }

    .v14-search-box input:focus {
        border-color: var(--rm-accent);
    }

    /* ── 20 Machine Cards Grid ── */
    .v14-machine-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 10px;
    }

    .v14-machine-card {
        background: var(--rm-surface);
        border: 1px solid var(--rm-border);
        border-left: 3px solid #16a34a;
        border-radius: 8px;
        padding: 11px 12px;
        box-shadow: var(--rm-shadow);
        cursor: pointer;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 8px;
        transition: border-color .15s ease, box-shadow .15s ease;
        position: relative;
        overflow: hidden;
        user-select: none;
    }

    .v14-machine-card:hover {
        border-color: var(--rm-border-strong);
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
    }

    /* ── OFFLINE (Belum Ada Data) ── */
    .v14-machine-card.is-offline {
        border-left-color: #cbd5e1;
        background: var(--rm-surface-alt);
        opacity: 0.72;
    }

    .v14-machine-card.is-offline:hover {
        opacity: 0.92;
    }

    /* ── MINOR STOP (< 2 Menit) — Kuning/Amber ── */
    .v14-machine-card.is-minor {
        background: var(--rm-amber-bg);
        border: 1px solid var(--rm-amber-border);
        border-left: 4px solid #d97706;
    }

    .v14-machine-card.is-minor .v14-live-timer {
        color: var(--rm-amber);
    }

    /* ── DOWNTIME (>= 2 Menit) — Kedip Merah Tegas (Industrial Alarm) ── */
    .v14-machine-card.is-downtime {
        border: 1.5px solid #dc2626;
        border-left: 4px solid #dc2626;
        animation: downtimeAlarm 1.1s ease-in-out infinite;
    }

    @keyframes downtimeAlarm {
        0%, 100% {
            background: #fef2f2;
            border-color: #dc2626;
            box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.35);
        }
        50% {
            background: #fee2e2;
            border-color: #991b1b;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.25);
        }
    }

    [data-layout-mode="dark"] .v14-machine-card.is-downtime {
        animation: downtimeAlarmDark 1.1s ease-in-out infinite;
    }

    @keyframes downtimeAlarmDark {
        0%, 100% {
            background: rgba(185, 28, 28, 0.22);
            border-color: #ef4444;
        }
        50% {
            background: rgba(220, 38, 38, 0.40);
            border-color: #fca5a5;
        }
    }

    .v14-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .v14-machine-code {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.95rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 4px;
        background: var(--rm-surface-alt);
        border: 1px solid var(--rm-border);
        color: var(--rm-text);
    }

    .v14-machine-card.is-downtime .v14-machine-code {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    .v14-machine-card.is-minor .v14-machine-code {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
    }

    .v14-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 7px;
        border-radius: 4px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.04em;
    }

    .v14-status-badge.normal {
        background: var(--rm-green-bg);
        color: var(--rm-green);
        border: 1px solid var(--rm-green-border);
    }

    .v14-status-badge.minor {
        background: #d97706;
        color: #ffffff;
    }

    .v14-status-badge.downtime {
        background: #dc2626;
        color: #ffffff;
    }

    .v14-status-badge.offline {
        background: transparent;
        color: var(--rm-muted);
        border: 1px solid var(--rm-border);
    }

    .v14-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .v14-cat-chip {
        display: inline-flex;
        align-items: center;
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 10px;
        font-weight: 700;
    }

    .v14-cat-chip.minor {
        background: var(--rm-amber-bg);
        color: var(--rm-amber);
        border: 1px solid var(--rm-amber-border);
    }

    .v14-cat-chip.downtime {
        background: var(--rm-red-bg);
        color: var(--rm-red);
        border: 1px solid var(--rm-red-border);
    }

    .v14-card-body {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-height: 34px;
        justify-content: center;
    }

    /* ── OEE & CT Product Data Strip ── */
    .v14-oee-strip {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px;
        padding: 5px 8px;
        border-radius: 5px;
        background: var(--rm-surface-alt);
        border: 1px solid var(--rm-border);
    }

    .v14-machine-card.is-downtime .v14-oee-strip {
        background: rgba(255, 255, 255, 0.65);
        border-color: rgba(220, 38, 38, 0.25);
    }

    [data-layout-mode="dark"] .v14-machine-card.is-downtime .v14-oee-strip {
        background: rgba(0, 0, 0, 0.25);
    }

    .v14-oee-cell {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .v14-oee-cell-label {
        font-size: 9px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--rm-muted);
        line-height: 1.1;
    }

    .v14-oee-cell-val {
        font-family: 'JetBrains Mono', monospace;
        font-size: 12.5px;
        font-weight: 700;
        color: var(--rm-text);
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .v14-live-timer {
        font-family: 'JetBrains Mono', monospace;
        font-size: 1.3rem;
        font-weight: 800;
        color: var(--rm-red);
        line-height: 1.1;
    }

    .v14-reason-tag {
        font-size: 11.5px;
        font-weight: 600;
        color: var(--rm-text);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .v14-idle-info {
        font-size: 11.5px;
        color: var(--rm-muted);
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .v14-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 6px;
        border-top: 1px solid var(--rm-border);
        font-size: 10.5px;
        font-weight: 600;
        color: var(--rm-muted);
    }

    .v14-footer-metric {
        font-family: 'JetBrains Mono', monospace;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    /* ══════════════════════════════════════════════════════
       DYNAMIC VIEW MODES: TV, LAPTOP, TABLET
    ══════════════════════════════════════════════════════ */

    /* ── MODE TV: Fullscreen 100vh Wallboard (5x4 No Scroll) ── */
    body.v14-mode-tv #page-topbar,
    body.v14-mode-tv .app-menu,
    body.v14-mode-tv footer.footer,
    body.v14-mode-tv #back-to-top {
        display: none !important;
    }

    body.v14-mode-tv .main-content {
        margin-left: 0 !important;
        margin-top: 0 !important;
        padding-top: 0 !important;
    }

    body.v14-mode-tv .page-content {
        padding: 0 !important;
        margin: 0 !important;
    }

    body.v14-mode-tv .hmi-v14-wrap {
        height: 100vh !important;
        max-height: 100vh !important;
        overflow: hidden !important;
        padding: 10px 14px !important;
        gap: 8px !important;
    }

    body.v14-mode-tv .v14-header { padding: 8px 14px; }
    body.v14-mode-tv .v14-kpi-card { padding: 8px 12px; }
    body.v14-mode-tv .v14-kpi-val { font-size: 1.25rem; }

    body.v14-mode-tv .v14-machine-grid {
        grid-template-columns: repeat(5, 1fr);
        grid-template-rows: repeat(4, 1fr);
        gap: 8px;
        flex: 1;
        min-height: 0;
        overflow: hidden;
    }

    body.v14-mode-tv .v14-machine-card {
        height: 100%;
        padding: 8px 11px;
        gap: 4px;
    }

    body.v14-mode-tv .v14-card-body { min-height: 0; }
    body.v14-mode-tv .v14-oee-strip { padding: 4px 7px; }
    body.v14-mode-tv .v14-card-footer { padding-top: 4px; }
    body.v14-mode-tv .v14-live-timer { font-size: 1.32rem; }

    /* ── MODE LAPTOP ── */
    body.v14-mode-laptop .v14-machine-grid {
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
    }

    @media (min-width: 1440px) {
        body.v14-mode-laptop .v14-machine-grid {
            grid-template-columns: repeat(5, 1fr);
        }
    }

    /* ── MODE TABLET (Touch-friendly) ── */
    body.v14-mode-tablet .v14-kpi-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    body.v14-mode-tablet .v14-machine-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }

    body.v14-mode-tablet .v14-machine-card {
        padding: 14px;
        min-height: 148px;
    }

    body.v14-mode-tablet .v14-pill-btn,
    body.v14-mode-tablet .v14-mode-btn {
        min-height: 36px;
        padding: 6px 13px;
        font-size: 12.5px;
    }

    @media (max-width: 768px) {
        body.v14-mode-tablet .v14-machine-grid,
        .v14-machine-grid {
            grid-template-columns: repeat(2, 1fr) !important;
        }
        .v14-kpi-grid {
            grid-template-columns: repeat(2, 1fr) !important;
        }
    }

    @media (max-width: 480px) {
        .v14-machine-grid {
            grid-template-columns: 1fr !important;
        }
    }

    /* ══════════════════════════════════════════════════════
       SLIDE-OVER REALTIME HISTORY DRAWER
    ══════════════════════════════════════════════════════ */
    .v14-drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(17, 24, 39, 0.45);
        z-index: 1050;
        opacity: 0;
        pointer-events: none;
        transition: opacity .2s ease;
    }

    .v14-drawer-backdrop.open {
        opacity: 1;
        pointer-events: auto;
    }

    .v14-drawer {
        position: fixed;
        top: 0;
        right: 0;
        height: 100vh;
        width: min(540px, 100vw);
        background: var(--rm-surface);
        border-left: 1px solid var(--rm-border);
        box-shadow: -8px 0 28px rgba(0, 0, 0, 0.16);
        z-index: 1055;
        transform: translateX(100%);
        transition: transform .22s ease;
        display: flex;
        flex-direction: column;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .v14-drawer.open {
        transform: translateX(0);
    }

    .v14-drawer-header {
        padding: 15px 18px;
        border-bottom: 1px solid var(--rm-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .v14-drawer-body {
        flex: 1;
        overflow-y: auto;
        padding: 16px 18px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .v14-ongoing-banner {
        background: var(--rm-red-bg);
        border: 1px solid var(--rm-red-border);
        border-left: 4px solid #dc2626;
        border-radius: 6px;
        padding: 12px 14px;
        display: none;
    }

    .v14-drawer-stats {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
    }

    .v14-drawer-stat-box {
        background: var(--rm-surface-alt);
        border: 1px solid var(--rm-border);
        border-radius: 6px;
        padding: 9px 11px;
    }

    .v14-history-item {
        background: var(--rm-surface-alt);
        border: 1px solid var(--rm-border);
        border-left: 3px solid var(--rm-accent);
        border-radius: 6px;
        padding: 10px 12px;
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .v14-history-item.ongoing {
        border-left-color: #dc2626;
        background: var(--rm-red-bg);
    }

    .v14-mono {
        font-family: 'JetBrains Mono', monospace;
    }
</style>
@endsection

@section('content')
<div class="page-content" style="padding-bottom: 0;">
    <div class="hmi-v14-wrap" id="hmi-v14-root">

        {{-- ── HEADER BAR ── --}}
        <div class="v14-header">
            <div class="v14-title-group">
                <div>
                    <h1 class="v14-title">Retail Machine Monitor</h1>
                    <p class="v14-subtitle">Line D1 – D20 • Klik kartu mesin untuk melihat riwayat downtime</p>
                </div>
            </div>

            <div class="v14-header-controls">
                {{-- Mode Switcher: Auto / TV / Laptop / Tablet --}}
                <div class="v14-mode-switcher" role="group" aria-label="Display Mode">
                    <button type="button" class="v14-mode-btn active" data-mode="auto" title="Otomatis ikuti ukuran layar">
                        <i class="ri-magic-line"></i><span>Auto</span>
                    </button>
                    <button type="button" class="v14-mode-btn" data-mode="tv" title="Mode TV Fullscreen 5x4">
                        <i class="ri-tv-2-line"></i><span>TV</span>
                    </button>
                    <button type="button" class="v14-mode-btn" data-mode="laptop" title="Mode Laptop">
                        <i class="ri-macbook-line"></i><span>Laptop</span>
                    </button>
                    <button type="button" class="v14-mode-btn" data-mode="tablet" title="Mode Tablet (Touch)">
                        <i class="ri-tablet-line"></i><span>Tablet</span>
                    </button>
                </div>

                {{-- Live WIB Clock --}}
                <div class="v14-clock-pill" id="v14-clock-pill">
                    <span class="v14-live-dot" id="v14-live-dot"></span>
                    <span id="v14-clock-text">--:--:-- WIB</span>
                </div>
            </div>
        </div>

        {{-- ── KPI SUMMARY BAR ── --}}
        <div class="v14-kpi-grid">
            <div class="v14-kpi-card kpi-dt" id="kpi-card-downtime">
                <div>
                    <div class="v14-kpi-label">Sedang Downtime</div>
                    <div class="v14-kpi-val" id="kpi-downtime-now" style="color: var(--rm-red);">0</div>
                    <div class="v14-kpi-sub" id="kpi-downtime-sub">Semua mesin aktif normal</div>
                </div>
            </div>

            <div class="v14-kpi-card kpi-ok">
                <div>
                    <div class="v14-kpi-label">Mesin Aktif</div>
                    <div class="v14-kpi-val" id="kpi-normal-now" style="color: var(--rm-green);">0 / 20</div>
                    <div class="v14-kpi-sub" id="kpi-normal-sub">Menunggu data mesin...</div>
                </div>
            </div>

            <div class="v14-kpi-card kpi-ev">
                <div>
                    <div class="v14-kpi-label">Kejadian Hari Ini</div>
                    <div class="v14-kpi-val" id="kpi-events-today" style="color: var(--rm-blue);">0</div>
                    <div class="v14-kpi-sub">Total stop hari ini</div>
                </div>
            </div>

            <div class="v14-kpi-card kpi-dur">
                <div>
                    <div class="v14-kpi-label">Total Durasi Hari Ini</div>
                    <div class="v14-kpi-val" id="kpi-minutes-today" style="color: var(--rm-amber);">0.0 <span style="font-size: 12px; font-weight: 600;">min</span></div>
                    <div class="v14-kpi-sub">Akumulasi D1 – D20</div>
                </div>
            </div>
        </div>

        {{-- ── FILTER & SEARCH TOOLBAR ── --}}
        <div class="v14-toolbar">
            <div class="v14-filter-pills">
                <button type="button" class="v14-pill-btn active" data-filter="all">Semua (20)</button>
                <button type="button" class="v14-pill-btn danger-pill" data-filter="downtime">
                    <i class="ri-alarm-warning-line"></i> Downtime (<span id="filter-dt-count">0</span>)
                </button>
                <button type="button" class="v14-pill-btn" data-filter="minor">
                    <i class="ri-time-line"></i> Minor (<span id="filter-minor-count">0</span>)
                </button>
                <button type="button" class="v14-pill-btn" data-filter="d1-d10">D1 – D10</button>
                <button type="button" class="v14-pill-btn" data-filter="d11-d20">D11 – D20</button>
            </div>

            <div class="v14-search-box">
                <i class="ri-search-line"></i>
                <input type="text" id="v14-search-input" placeholder="Cari mesin (mis. D2)...">
            </div>
        </div>

        {{-- ── 20 MACHINE CARDS GRID (D1 - D20) ── --}}
        <div class="v14-machine-grid" id="v14-machine-grid">
            @for($i = 1; $i <= 20; $i++)
                @php
                    $code = 'D' . $i;
                    $group = $i <= 10 ? 'd1-d10' : 'd11-d20';
                @endphp
                <div class="v14-machine-card"
                     id="machine-card-{{ $code }}"
                     data-machine="{{ $code }}"
                     data-group="{{ $group }}"
                     data-downtime="0"
                     data-minor="0"
                     onclick="openMachineDrawer('{{ $code }}')">

                    <div class="v14-card-top">
                        <span class="v14-machine-code">{{ $code }}</span>
                        <span class="v14-status-badge normal" id="badge-{{ $code }}">
                            <span class="v14-dot"></span>
                            <span id="badge-text-{{ $code }}">NORMAL</span>
                        </span>
                    </div>

                    <div class="v14-card-body" id="body-{{ $code }}">
                        <div class="v14-idle-info">Tidak ada downtime aktif</div>
                    </div>

                    <div class="v14-oee-strip">
                        <div class="v14-oee-cell">
                            <span class="v14-oee-cell-label">OEE</span>
                            <span class="v14-oee-cell-val" id="oee-{{ $code }}">--</span>
                        </div>
                        <div class="v14-oee-cell">
                            <span class="v14-oee-cell-label">CT Product</span>
                            <span class="v14-oee-cell-val" id="ct-{{ $code }}">--</span>
                        </div>
                    </div>

                    <div class="v14-card-footer">
                        <span class="v14-footer-metric" title="Total downtime hari ini">
                            <i class="ri-time-line"></i>
                            <span id="today-{{ $code }}">0x • 0m</span>
                        </span>
                        <span class="v14-footer-metric" title="Running Hours terakhir">
                            <i class="ri-dashboard-3-line"></i>
                            <span id="rh-{{ $code }}">--</span>
                        </span>
                    </div>
                </div>
            @endfor
        </div>

    </div>
</div>

{{-- ── REALTIME HISTORY SLIDE-OVER DRAWER ── --}}
<div class="v14-drawer-backdrop" id="v14-drawer-backdrop" onclick="closeMachineDrawer()"></div>
<aside class="v14-drawer" id="v14-drawer" aria-hidden="true">
    <div class="v14-drawer-header">
        <div class="d-flex align-items-center gap-2">
            <span class="v14-machine-code" id="drawer-machine-code">D1</span>
            <div>
                <h5 class="mb-0 fw-bold" style="color: var(--v14-text); font-size: 1rem;">Riwayat Downtime Realtime</h5>
                <small style="color: var(--v14-muted); font-size: 11.5px;">Auto-refresh setiap 5 detik</small>
            </div>
        </div>
        <button type="button" class="v14-icon-btn" onclick="closeMachineDrawer()" title="Tutup">
            <i class="ri-close-line fs-18"></i>
        </button>
    </div>

    <div class="v14-drawer-body">
        {{-- Ongoing Alert Banner --}}
        <div class="v14-ongoing-banner" id="drawer-ongoing-banner">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="badge bg-danger fw-bold px-2 py-1">SEDANG DOWNTIME (LIVE)</span>
                <span class="v14-mono fw-bold" style="font-size: 1.25rem; color: #dc2626;" id="drawer-ongoing-timer">00:00</span>
            </div>
            <div class="fw-bold mt-1" id="drawer-ongoing-reason" style="color: var(--v14-text);">-</div>
            <div class="small mt-1" style="color: var(--v14-muted);">
                Mulai: <span class="v14-mono fw-semibold" id="drawer-ongoing-start">-</span>
                <span id="drawer-ongoing-engine" class="ms-2"></span>
            </div>
        </div>

        {{-- Range Filter --}}
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="v14-filter-pills" id="drawer-range-pills">
                <button type="button" class="v14-pill-btn active" data-range="today">Hari Ini</button>
                <button type="button" class="v14-pill-btn" data-range="7d">7 Hari</button>
                <button type="button" class="v14-pill-btn" data-range="30d">30 Hari</button>
                <button type="button" class="v14-pill-btn" data-range="all">Semua</button>
            </div>
            <span class="v14-mono small" style="color: var(--v14-muted);" id="drawer-last-sync">--:--:--</span>
        </div>

        {{-- Summary Strip --}}
        <div class="v14-drawer-stats" style="grid-template-columns: repeat(2, 1fr);">
            <div class="v14-drawer-stat-box">
                <div class="v14-kpi-label">OEE</div>
                <div class="v14-mono fw-bold fs-5 mt-1" id="drawer-stat-oee" style="color: var(--v14-success);">--</div>
            </div>
            <div class="v14-drawer-stat-box">
                <div class="v14-kpi-label">CT Product</div>
                <div class="v14-mono fw-bold fs-5 mt-1" id="drawer-stat-ct" style="color: var(--v14-primary);">--</div>
            </div>
            <div class="v14-drawer-stat-box">
                <div class="v14-kpi-label">Downtime (Kejadian • Aktual)</div>
                <div class="v14-mono fw-bold fs-6 mt-1" id="drawer-stat-actual" style="color: var(--v14-danger);">0x • 0m 0s</div>
            </div>
            <div class="v14-drawer-stat-box">
                <div class="v14-kpi-label">Running Hours</div>
                <div class="v14-mono fw-bold fs-6 mt-1" id="drawer-stat-rh" style="color: var(--v14-text);">--</div>
            </div>
        </div>

        {{-- History List --}}
        <div id="drawer-history-list" class="d-flex flex-column gap-2">
            <div class="text-center py-4" style="color: var(--v14-muted);">Memuat riwayat...</div>
        </div>
    </div>
</aside>
@endsection

@section('scripts')
<script>
(function() {
    const API_BASE = 'http://10.11.11.200:3000';
    const LIVE_URL = `${API_BASE}/api/hmi-downtime/live`;
    const HISTORY_BASE_URL = `${API_BASE}/api/hmi-downtime/history`;
    const FALLBACK_LIVE_URL = @json(route('dashboard.downtime.hmi.live'));
    const FALLBACK_HISTORY_BASE_URL = @json(url('/dashboard/mesin/downtime-hmi/history'));

    let selectedMode = localStorage.getItem('hmi_v14_mode') || 'auto';
    let activeFilter = 'all';
    let latestMachineMap = {};
    let activeDrawerMachine = null;
    let activeDrawerRange = 'today';
    let drawerOngoingBaseSec = null;
    let drawerOngoingSyncedAt = null;
    let liveSyncedAt = Date.now();

    /* ── Helper Formatting ── */
    function formatDurationClock(totalSec) {
        const s = Math.max(0, Math.floor(totalSec || 0));
        const hrs = Math.floor(s / 3600);
        const mins = Math.floor((s % 3600) / 60);
        const secs = s % 60;
        const pad = n => String(n).padStart(2, '0');
        return hrs > 0 ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
    }

    function formatDurationShort(totalSec) {
        const s = Math.max(0, Math.floor(totalSec || 0));
        const mins = Math.floor(s / 60);
        const secs = s % 60;
        if (mins === 0) return `${secs}s`;
        return `${mins}m ${secs}s`;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    /* ── Dynamic View Mode (Auto / TV / Laptop / Tablet) ── */
    function resolveEffectiveMode(mode) {
        if (mode !== 'auto') return mode;
        const w = window.innerWidth;
        if (w >= 1720) return 'tv';
        if (w >= 1024) return 'laptop';
        return 'tablet';
    }

    function applyViewMode(mode) {
        selectedMode = mode;
        localStorage.setItem('hmi_v14_mode', mode);
        const effective = resolveEffectiveMode(mode);

        document.body.classList.remove('v14-mode-tv', 'v14-mode-laptop', 'v14-mode-tablet');
        document.body.classList.add(`v14-mode-${effective}`);

        document.querySelectorAll('.v14-mode-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.mode === mode);
        });

        const labelEl = document.getElementById('active-mode-label');
        if (labelEl) {
            labelEl.textContent = mode === 'auto'
                ? `AUTO (${effective.toUpperCase()})`
                : `MODE: ${effective.toUpperCase()}`;
        }
    }

    document.querySelectorAll('.v14-mode-btn').forEach(btn => {
        btn.addEventListener('click', () => applyViewMode(btn.dataset.mode));
    });

    window.addEventListener('resize', () => {
        if (selectedMode === 'auto') applyViewMode('auto');
    });

    /* ── WIB Clock ── */
    function tickClock() {
        const now = new Date();
        const el = document.getElementById('v14-clock-text');
        if (el) {
            el.textContent = now.toLocaleTimeString('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour12: false,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            }) + ' WIB';
        }

        // Smooth 1-second local tick for ongoing MINOR & DOWNTIME timers
        const deltaSec = Math.floor((Date.now() - liveSyncedAt) / 1000);
        Object.values(latestMachineMap).forEach(m => {
            if ((m.is_downtime || m.is_minor) && m.active_event) {
                const currentElapsed = (m.active_event.elapsed_seconds || 0) + deltaSec;
                const timerEl = document.getElementById(`timer-${m.machine_id}`);
                if (timerEl) {
                    timerEl.textContent = formatDurationClock(currentElapsed);
                }
                // Auto-escalate MINOR -> DOWNTIME (blinking red) at exact 120s
                if (m.is_minor && currentElapsed >= 120) {
                    m.is_minor = false;
                    m.is_downtime = true;
                    const card = document.getElementById(`machine-card-${m.machine_id}`);
                    const badge = document.getElementById(`badge-${m.machine_id}`);
                    const badgeText = document.getElementById(`badge-text-${m.machine_id}`);
                    if (card) {
                        card.classList.remove('is-minor');
                        card.classList.add('is-downtime');
                        card.dataset.minor = '0';
                        card.dataset.downtime = '1';
                    }
                    if (badge) badge.className = 'v14-status-badge downtime';
                    if (badgeText) badgeText.textContent = 'DOWNTIME';
                }
            }
        });

        if (activeDrawerMachine && drawerOngoingBaseSec !== null && drawerOngoingSyncedAt !== null) {
            const dDelta = Math.floor((Date.now() - drawerOngoingSyncedAt) / 1000);
            const drawerTimer = document.getElementById('drawer-ongoing-timer');
            if (drawerTimer) {
                drawerTimer.textContent = formatDurationClock(drawerOngoingBaseSec + dDelta);
            }
        }
    }
    setInterval(tickClock, 1000);
    tickClock();

    /* ── Filter & Search ── */
    const searchInput = document.getElementById('v14-search-input');

    function applyFilter() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        document.querySelectorAll('.v14-machine-card').forEach(card => {
            const code = card.dataset.machine.toLowerCase();
            const group = card.dataset.group;
            const isDt = card.dataset.downtime === '1';
            const isMinor = card.dataset.minor === '1';

            let matchFilter = true;
            if (activeFilter === 'downtime') matchFilter = isDt;
            else if (activeFilter === 'minor') matchFilter = isMinor;
            else if (activeFilter === 'd1-d10' || activeFilter === 'd11-d20') matchFilter = (group === activeFilter);

            const matchSearch = !q || code.includes(q) || (`mesin ${code}`).includes(q);
            card.style.display = (matchFilter && matchSearch) ? 'flex' : 'none';
        });
    }

    document.querySelectorAll('.v14-toolbar .v14-pill-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.v14-toolbar .v14-pill-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeFilter = btn.dataset.filter;
            applyFilter();
        });
    });

    if (searchInput) searchInput.addEventListener('input', applyFilter);

    /* ── Render Machine Cards from Live API ── */
    function renderMachines(data) {
        liveSyncedAt = Date.now();
        const dot = document.getElementById('v14-live-dot');
        if (dot) dot.classList.remove('offline');

        const s = data.summary || {};
        const dtNow = s.downtime_now ?? 0;
        const minorNow = s.minor_now ?? 0;

        let connectedTotal = 0;
        let normalConnected = 0;
        (data.machines || []).forEach(m => {
            const conn = (m.is_connected !== undefined)
                ? !!m.is_connected
                : Boolean((m.oee && m.oee.has_data) || m.running_hours || m.active_event || m.last_event);
            m._is_connected = conn;
            if (conn) {
                connectedTotal++;
                if (!m.is_downtime && !m.is_minor) normalConnected++;
            }
        });

        document.getElementById('kpi-downtime-now').textContent = dtNow;
        document.getElementById('kpi-downtime-sub').textContent = dtNow > 0
            ? `${dtNow} downtime (≥2m)${minorNow > 0 ? ' • ' + minorNow + ' minor' : ''}`
            : (minorNow > 0 ? `${minorNow} mesin minor stop (<2m)` : 'Semua mesin aktif normal');
        document.getElementById('kpi-card-downtime').classList.toggle('alert-active', dtNow > 0);
        document.getElementById('kpi-normal-now').textContent = `${connectedTotal} / ${s.total_machines ?? 20}`;
        const normalSubEl = document.getElementById('kpi-normal-sub');
        if (normalSubEl) {
            normalSubEl.textContent = `${normalConnected} Normal • ${20 - connectedTotal} Offline`;
        }
        document.getElementById('kpi-events-today').textContent = s.events_today ?? 0;
        document.getElementById('kpi-minutes-today').innerHTML = `${s.total_minutes_today ?? 0} <span style="font-size: 13px; font-weight: 600;">min</span>`;
        document.getElementById('filter-dt-count').textContent = dtNow;
        const minorCountEl = document.getElementById('filter-minor-count');
        if (minorCountEl) minorCountEl.textContent = minorNow;

        latestMachineMap = {};

        (data.machines || []).forEach(m => {
            latestMachineMap[m.machine_id] = m;
            const card = document.getElementById(`machine-card-${m.machine_id}`);
            const badge = document.getElementById(`badge-${m.machine_id}`);
            const badgeText = document.getElementById(`badge-text-${m.machine_id}`);
            const body = document.getElementById(`body-${m.machine_id}`);
            const todayEl = document.getElementById(`today-${m.machine_id}`);
            const rhEl = document.getElementById(`rh-${m.machine_id}`);

            if (!card) return;

            const isConn = !!m._is_connected;
            card.dataset.downtime = m.is_downtime ? '1' : '0';
            card.dataset.minor = m.is_minor ? '1' : '0';
            card.classList.toggle('is-downtime', !!m.is_downtime);
            card.classList.toggle('is-minor', !m.is_downtime && !!m.is_minor);
            card.classList.toggle('is-offline', !isConn);

            if (!isConn) {
                badge.className = 'v14-status-badge offline';
                badgeText.textContent = 'OFFLINE';
                body.innerHTML = `<div class="v14-idle-info">Belum ada data masuk</div>`;
            } else if (m.is_downtime && m.active_event) {
                badge.className = 'v14-status-badge downtime';
                badgeText.textContent = 'DOWNTIME';

                body.innerHTML = `
                    <div class="v14-live-timer" id="timer-${m.machine_id}">${formatDurationClock(m.active_event.elapsed_seconds)}</div>
                    <div class="v14-reason-tag" title="${escapeHtml(m.active_event.reason)}">${escapeHtml(m.active_event.reason)}</div>
                `;
            } else if (m.is_minor && m.active_event) {
                badge.className = 'v14-status-badge minor';
                badgeText.textContent = 'MINOR';

                body.innerHTML = `
                    <div class="v14-live-timer" id="timer-${m.machine_id}">${formatDurationClock(m.active_event.elapsed_seconds)}</div>
                    <div class="v14-reason-tag" title="${escapeHtml(m.active_event.reason)}">${escapeHtml(m.active_event.reason)}</div>
                `;
            } else {
                badge.className = 'v14-status-badge normal';
                badgeText.textContent = 'AKTIF';

                if (m.last_event) {
                    const lastTime = (m.last_event.end_time || m.last_event.start_time || '').slice(11, 16);
                    body.innerHTML = `
                        <div class="v14-idle-info" title="Terakhir: ${escapeHtml(m.last_event.reason)}">
                            Terakhir: <strong>${escapeHtml(m.last_event.reason)}</strong>
                        </div>
                        <div class="v14-idle-info v14-mono" style="font-size: 11px;">
                            ${lastTime ? lastTime + ' WIB' : '-'} • ${formatDurationShort(m.last_event.actual_duration_seconds)}
                        </div>
                    `;
                } else {
                    body.innerHTML = `<div class="v14-idle-info">Tidak ada downtime aktif</div>`;
                }
            }

            const totalTodayMin = Math.round((m.today_actual_seconds || 0) / 60);
            if (todayEl) todayEl.textContent = `${m.today_count || 0}x • ${totalTodayMin}m`;

            // Update OEE & CT Product strip
            const oeeEl = document.getElementById(`oee-${m.machine_id}`);
            const ctEl = document.getElementById(`ct-${m.machine_id}`);
            if (oeeEl && ctEl) {
                if (m.oee && m.oee.has_data) {
                    const pct = Number(m.oee.oee_pct ?? 0);
                    const pctColor = pct >= 85 ? 'var(--rm-green)' : (pct >= 60 ? 'var(--rm-amber)' : 'var(--rm-red)');
                    oeeEl.textContent = `${pct.toFixed(1)}%`;
                    oeeEl.style.color = pctColor;
                    ctEl.textContent = `${Number(m.oee.ct_product || 0).toLocaleString('id-ID')}`;
                    ctEl.style.color = 'var(--rm-blue)';
                } else {
                    oeeEl.textContent = '--';
                    oeeEl.style.color = 'var(--rm-muted)';
                    ctEl.textContent = '--';
                    ctEl.style.color = 'var(--rm-muted)';
                }
            }

            if (rhEl) {
                if (m.running_hours && m.running_hours.status === 'NORMAL') {
                    rhEl.textContent = `${m.running_hours.h_rh}h ${m.running_hours.m_rh}m`;
                } else {
                    rhEl.textContent = '--';
                }
            }
        });

        applyFilter();
    }

    async function fetchLiveStatus() {
        try {
            let res = await fetch(LIVE_URL, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) {
                res = await fetch(FALLBACK_LIVE_URL, { headers: { 'Accept': 'application/json' } });
            }
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            renderMachines(data);
        } catch (err) {
            try {
                const fbRes = await fetch(FALLBACK_LIVE_URL, { headers: { 'Accept': 'application/json' } });
                if (fbRes.ok) {
                    const data = await fbRes.json();
                    renderMachines(data);
                    return;
                }
            } catch (fbErr) {}
            const dot = document.getElementById('v14-live-dot');
            if (dot) dot.classList.add('offline');
        }
    }

    /* ── Slide-over Realtime History Drawer ── */
    async function fetchDrawerHistory() {
        if (!activeDrawerMachine) return;
        try {
            const qs = `/${encodeURIComponent(activeDrawerMachine)}?range=${encodeURIComponent(activeDrawerRange)}`;
            let res = await fetch(`${HISTORY_BASE_URL}${qs}`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) {
                res = await fetch(`${FALLBACK_HISTORY_BASE_URL}${qs}`, { headers: { 'Accept': 'application/json' } });
            }
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            renderDrawer(data);
        } catch (err) {
            try {
                const qs = `/${encodeURIComponent(activeDrawerMachine)}?range=${encodeURIComponent(activeDrawerRange)}`;
                const fbRes = await fetch(`${FALLBACK_HISTORY_BASE_URL}${qs}`, { headers: { 'Accept': 'application/json' } });
                if (fbRes.ok) {
                    const data = await fbRes.json();
                    renderDrawer(data);
                    return;
                }
            } catch (fbErr) {}
            document.getElementById('drawer-history-list').innerHTML =
                `<div class="text-center py-4 text-danger small">Gagal memuat riwayat (${escapeHtml(err.message)})</div>`;
        }
    }

    function renderDrawer(data) {
        const banner = document.getElementById('drawer-ongoing-banner');
        if (data.ongoing) {
            banner.style.display = 'block';
            drawerOngoingBaseSec = data.ongoing.actual_duration_seconds || 0;
            drawerOngoingSyncedAt = Date.now();
            document.getElementById('drawer-ongoing-timer').textContent = formatDurationClock(drawerOngoingBaseSec);
            document.getElementById('drawer-ongoing-reason').textContent = data.ongoing.reason || 'Menunggu Pilihan Operator';
            document.getElementById('drawer-ongoing-start').textContent = data.ongoing.start_time || '-';
            document.getElementById('drawer-ongoing-engine').innerHTML = data.ongoing.off_engine
                ? `<span class="v14-engine-tag">ENGINE BREAKDOWN</span>`
                : '';
        } else {
            banner.style.display = 'none';
            drawerOngoingBaseSec = null;
            drawerOngoingSyncedAt = null;
        }

        document.getElementById('drawer-last-sync').textContent = 'Sync ' + (data.server_time || '').slice(11, 19);
        const dtCnt = data.summary?.count ?? 0;
        const dtSec = data.summary?.total_actual_seconds ?? 0;
        document.getElementById('drawer-stat-actual').textContent = `${dtCnt}x • ${formatDurationShort(dtSec)}`;

        const drawerOeeEl = document.getElementById('drawer-stat-oee');
        const drawerCtEl = document.getElementById('drawer-stat-ct');
        if (data.oee && data.oee.has_data) {
            const pct = Number(data.oee.oee_pct ?? 0);
            drawerOeeEl.textContent = `${pct.toFixed(1)}%`;
            drawerOeeEl.style.color = pct >= 85 ? 'var(--v14-success)' : (pct >= 60 ? 'var(--v14-warning)' : 'var(--v14-danger)');
            drawerCtEl.textContent = `${Number(data.oee.ct_product || 0).toLocaleString('id-ID')} pcs`;
        } else {
            drawerOeeEl.textContent = '--';
            drawerOeeEl.style.color = 'var(--v14-muted)';
            drawerCtEl.textContent = '--';
        }

        const latestRh = (data.running_hours && data.running_hours.length > 0) ? data.running_hours[0] : null;
        document.getElementById('drawer-stat-rh').textContent = latestRh
            ? `${latestRh.h_rh}h ${latestRh.m_rh}m`
            : '--';

        const listEl = document.getElementById('drawer-history-list');
        if (!data.history || data.history.length === 0) {
            listEl.innerHTML = `
                <div class="text-center py-5" style="color: var(--v14-muted);">
                    <i class="ri-checkbox-circle-line" style="font-size: 2rem; color: var(--v14-success);"></i>
                    <div class="mt-2 fw-semibold">Belum ada riwayat downtime pada rentang ini</div>
                </div>
            `;
            return;
        }

        listEl.innerHTML = data.history.map(item => {
            const isOngoing = item.status === 'ONGOING';
            const isMinorCat = item.category === 'MINOR';
            const catBadge = `<span class="v14-cat-chip ${isMinorCat ? 'minor' : 'downtime'}">${isMinorCat ? 'MINOR (<2m)' : 'DOWNTIME'}</span>`;
            const badgeHtml = isOngoing
                ? `<span class="v14-status-badge ${isMinorCat ? 'minor' : 'downtime'}"><span class="v14-dot"></span>ONGOING</span>`
                : `<span class="v14-status-badge normal"><span class="v14-dot"></span>COMPLETED</span>`;

            return `
                <div class="v14-history-item ${isOngoing ? 'ongoing' : ''}">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold" style="color: var(--v14-text); font-size: 13.5px;">${escapeHtml(item.reason)}</span>
                            ${catBadge}
                        </div>
                        ${badgeHtml}
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 small" style="color: var(--v14-muted);">
                        <span class="v14-mono">
                            <i class="ri-play-circle-line"></i> ${escapeHtml(item.start_time)}
                            &rarr; ${item.end_time ? escapeHtml(item.end_time) : 'Sekarang'}
                        </span>
                        <span class="v14-mono fw-bold" style="color: ${isOngoing ? '#dc2626' : 'var(--v14-text)'};">
                            ${formatDurationShort(item.actual_duration_seconds)} (PLC: ${item.plc_duration_minutes}m)
                        </span>
                    </div>
                </div>
            `;
        }).join('');
    }

    window.openMachineDrawer = function(code) {
        activeDrawerMachine = code;
        document.getElementById('drawer-machine-code').textContent = code;
        document.getElementById('drawer-history-list').innerHTML =
            `<div class="text-center py-4" style="color: var(--v14-muted);">Memuat riwayat ${escapeHtml(code)}...</div>`;
        document.getElementById('v14-drawer-backdrop').classList.add('open');
        document.getElementById('v14-drawer').classList.add('open');
        fetchDrawerHistory();
    };

    window.closeMachineDrawer = function() {
        activeDrawerMachine = null;
        drawerOngoingBaseSec = null;
        drawerOngoingSyncedAt = null;
        document.getElementById('v14-drawer-backdrop').classList.remove('open');
        document.getElementById('v14-drawer').classList.remove('open');
    };

    document.querySelectorAll('#drawer-range-pills .v14-pill-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#drawer-range-pills .v14-pill-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeDrawerRange = btn.dataset.range;
            fetchDrawerHistory();
        });
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && activeDrawerMachine) closeMachineDrawer();
    });

    /* ── Init ── */
    applyViewMode(selectedMode);
    fetchLiveStatus();

    setInterval(() => {
        fetchLiveStatus();
        if (activeDrawerMachine) fetchDrawerHistory();
    }, 5000);
})();
</script>
@endsection
