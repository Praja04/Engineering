@extends('layouts.app')

@section('title', 'Retail Machine Monitor (D1 - D20)')

@section('styles')
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
<style>
    /* ══════════════════════════════════════════════════════
       STYLE V14 × GLASSMORPHISM — HMI REALTIME DOWNTIME MONITOR
       Supports Dual Theme (Light / Dark) & TV / Laptop / Tablet
    ══════════════════════════════════════════════════════ */
    :root {
        --v14-bg-canvas: radial-gradient(circle at 12% 18%, rgba(251, 207, 232, 0.58) 0%, transparent 45%),
                         radial-gradient(circle at 86% 14%, rgba(191, 219, 254, 0.58) 0%, transparent 48%),
                         radial-gradient(circle at 74% 86%, rgba(254, 215, 170, 0.52) 0%, transparent 50%),
                         radial-gradient(circle at 20% 84%, rgba(221, 214, 254, 0.50) 0%, transparent 48%),
                         linear-gradient(135deg, #efe7e4 0%, #ebe8f0 50%, #f3ece7 100%);
        --v14-glass: rgba(255, 255, 255, 0.58);
        --v14-glass-strong: rgba(255, 255, 255, 0.76);
        --v14-glass-subtle: rgba(255, 255, 255, 0.38);
        --v14-border: rgba(255, 255, 255, 0.72);
        --v14-border-subtle: rgba(15, 23, 42, 0.08);
        --v14-text: #1c1917;
        --v14-muted: #57534e;
        --v14-ink-pill: #1f1b24;
        --v14-ink-pill-text: #ffffff;
        --v14-primary: #2563eb;
        --v14-primary-soft: rgba(37, 99, 235, 0.12);
        --v14-success: #059669;
        --v14-success-soft: rgba(16, 185, 129, 0.15);
        --v14-warning: #d97706;
        --v14-warning-soft: rgba(245, 158, 11, 0.16);
        --v14-danger: #dc2626;
        --v14-danger-soft: rgba(220, 38, 38, 0.14);
        --v14-ruby-grad: linear-gradient(135deg, rgba(159, 18, 57, 0.90) 0%, rgba(190, 24, 93, 0.82) 55%, rgba(220, 38, 38, 0.88) 100%);
        --v14-shadow-glass: 0 10px 30px rgba(31, 24, 36, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.85);
        --v14-shadow-hover: 0 16px 38px rgba(31, 24, 36, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.95);
        --v14-radius: 18px;
        --v14-radius-sm: 12px;
    }

    [data-layout-mode="dark"] {
        --v14-bg-canvas: radial-gradient(circle at 12% 18%, rgba(159, 18, 57, 0.28) 0%, transparent 45%),
                         radial-gradient(circle at 86% 16%, rgba(37, 99, 235, 0.24) 0%, transparent 46%),
                         radial-gradient(circle at 75% 88%, rgba(124, 58, 237, 0.22) 0%, transparent 50%),
                         linear-gradient(135deg, #0c0f1a 0%, #141222 50%, #0e1320 100%);
        --v14-glass: rgba(24, 27, 42, 0.58);
        --v14-glass-strong: rgba(28, 32, 50, 0.78);
        --v14-glass-subtle: rgba(255, 255, 255, 0.06);
        --v14-border: rgba(255, 255, 255, 0.14);
        --v14-border-subtle: rgba(255, 255, 255, 0.10);
        --v14-text: #f8fafc;
        --v14-muted: #a1a1aa;
        --v14-ink-pill: #f8fafc;
        --v14-ink-pill-text: #111827;
        --v14-primary: #60a5fa;
        --v14-primary-soft: rgba(96, 165, 250, 0.16);
        --v14-success: #34d399;
        --v14-success-soft: rgba(52, 211, 153, 0.16);
        --v14-warning: #fbbf24;
        --v14-warning-soft: rgba(251, 191, 36, 0.16);
        --v14-danger: #f87171;
        --v14-danger-soft: rgba(239, 68, 68, 0.20);
        --v14-ruby-grad: linear-gradient(135deg, rgba(159, 18, 57, 0.88) 0%, rgba(185, 28, 28, 0.84) 100%);
        --v14-shadow-glass: 0 12px 32px rgba(0, 0, 0, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.12);
        --v14-shadow-hover: 0 18px 42px rgba(0, 0, 0, 0.52), inset 0 1px 0 rgba(255, 255, 255, 0.22);
    }

    .hmi-v14-wrap {
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        color: var(--v14-text);
        background: var(--v14-bg-canvas);
        background-attachment: fixed;
        min-height: calc(100vh - 70px);
        padding: 18px 22px 88px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    /* ── Header Bar (Frosted Glass) ── */
    .v14-header {
        background: var(--v14-glass);
        backdrop-filter: blur(22px) saturate(160%);
        -webkit-backdrop-filter: blur(22px) saturate(160%);
        border: 1px solid var(--v14-border);
        border-radius: var(--v14-radius);
        padding: 14px 20px;
        box-shadow: var(--v14-shadow-glass);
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
        gap: 13px;
    }

    .v14-logo-badge {
        width: 42px;
        height: 42px;
        border-radius: 13px;
        background: var(--v14-ruby-grad);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
        box-shadow: 0 6px 18px rgba(159, 18, 57, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.35);
    }

    .v14-title {
        font-size: 1.2rem;
        font-weight: 800;
        letter-spacing: -0.025em;
        margin: 0;
        color: var(--v14-text);
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .v14-version-chip {
        font-family: 'JetBrains Mono', monospace;
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        background: var(--v14-glass-subtle);
        border: 1px solid var(--v14-border);
        color: var(--v14-text);
    }

    .v14-subtitle {
        font-size: 12px;
        color: var(--v14-muted);
        margin: 2px 0 0;
        font-weight: 500;
    }

    .v14-header-controls {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* ── Mode Switcher (Glass Pill Segment) ── */
    .v14-mode-switcher {
        display: inline-flex;
        background: var(--v14-glass-subtle);
        backdrop-filter: blur(12px);
        border: 1px solid var(--v14-border);
        border-radius: 999px;
        padding: 3px;
        gap: 2px;
    }

    .v14-mode-btn {
        border: none;
        background: transparent;
        color: var(--v14-muted);
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        transition: all .18s ease;
    }

    .v14-mode-btn:hover {
        color: var(--v14-text);
    }

    .v14-mode-btn.active {
        background: var(--v14-ink-pill);
        color: var(--v14-ink-pill-text);
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.18);
    }

    .v14-clock-pill {
        font-family: 'JetBrains Mono', monospace;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 13px;
        border-radius: 999px;
        background: var(--v14-glass-strong);
        border: 1px solid var(--v14-border);
        color: var(--v14-text);
        display: inline-flex;
        align-items: center;
        gap: 7px;
        box-shadow: var(--v14-shadow-glass);
    }

    .v14-live-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--v14-success);
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        animation: livePulse 2s infinite;
    }

    .v14-live-dot.offline {
        background: var(--v14-danger);
        animation: none;
    }

    @keyframes livePulse {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.65); }
        70% { box-shadow: 0 0 0 7px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    .v14-icon-btn {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        border: 1px solid var(--v14-border);
        background: var(--v14-glass-strong);
        color: var(--v14-text);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all .18s ease;
        box-shadow: var(--v14-shadow-glass);
    }

    .v14-icon-btn:hover {
        transform: translateY(-1px);
        background: var(--v14-ink-pill);
        color: var(--v14-ink-pill-text);
    }

    /* ── KPI Summary Row (Glass Cards) ── */
    .v14-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        flex-shrink: 0;
    }

    .v14-kpi-card {
        background: var(--v14-glass);
        backdrop-filter: blur(22px) saturate(160%);
        -webkit-backdrop-filter: blur(22px) saturate(160%);
        border: 1px solid var(--v14-border);
        border-radius: var(--v14-radius);
        padding: 14px 18px;
        box-shadow: var(--v14-shadow-glass);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        transition: all .22s ease;
    }

    /* Rich Ruby Glass Hero KPI when any machine is in Downtime */
    .v14-kpi-card.alert-active {
        background: var(--v14-ruby-grad);
        border-color: rgba(255, 255, 255, 0.35);
        box-shadow: 0 14px 32px rgba(190, 24, 93, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.35);
    }

    .v14-kpi-card.alert-active .v14-kpi-label,
    .v14-kpi-card.alert-active .v14-kpi-val,
    .v14-kpi-card.alert-active .v14-kpi-sub {
        color: #ffffff !important;
    }

    .v14-kpi-card.alert-active .v14-kpi-icon {
        background: rgba(255, 255, 255, 0.2) !important;
        color: #ffffff !important;
    }

    .v14-kpi-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--v14-muted);
    }

    .v14-kpi-val {
        font-family: 'JetBrains Mono', monospace;
        font-size: 1.55rem;
        font-weight: 800;
        line-height: 1.15;
        margin-top: 3px;
        color: var(--v14-text);
    }

    .v14-kpi-sub {
        font-size: 11.5px;
        color: var(--v14-muted);
        font-weight: 600;
        margin-top: 2px;
    }

    .v14-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
        backdrop-filter: blur(8px);
    }

    /* ── Filter Bar ── */
    .v14-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        flex-shrink: 0;
    }

    .v14-filter-pills {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .v14-pill-btn {
        border: 1px solid var(--v14-border);
        background: var(--v14-glass);
        backdrop-filter: blur(14px);
        color: var(--v14-muted);
        font-size: 12px;
        font-weight: 700;
        padding: 6px 14px;
        border-radius: 999px;
        cursor: pointer;
        transition: all .18s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: var(--v14-shadow-glass);
    }

    .v14-pill-btn:hover {
        color: var(--v14-text);
        background: var(--v14-glass-strong);
    }

    .v14-pill-btn.active {
        background: var(--v14-ink-pill);
        border-color: transparent;
        color: var(--v14-ink-pill-text);
    }

    .v14-pill-btn.danger-pill.active {
        background: var(--v14-ruby-grad);
        color: #ffffff;
    }

    .v14-search-box {
        position: relative;
        width: 225px;
    }

    .v14-search-box i {
        position: absolute;
        left: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--v14-muted);
        font-size: 14px;
    }

    .v14-search-box input {
        width: 100%;
        padding: 7px 14px 7px 34px;
        border-radius: 999px;
        border: 1px solid var(--v14-border);
        background: var(--v14-glass);
        backdrop-filter: blur(14px);
        color: var(--v14-text);
        font-size: 12.5px;
        font-weight: 500;
        outline: none;
        box-shadow: var(--v14-shadow-glass);
    }

    .v14-search-box input:focus {
        background: var(--v14-glass-strong);
        border-color: var(--v14-ink-pill);
    }

    /* ── 20 Machine Cards Grid (Glassmorphism) ── */
    .v14-machine-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 12px;
    }

    .v14-machine-card {
        background: var(--v14-glass);
        backdrop-filter: blur(22px) saturate(165%);
        -webkit-backdrop-filter: blur(22px) saturate(165%);
        border: 1px solid var(--v14-border);
        border-radius: 16px;
        padding: 13px 15px;
        box-shadow: var(--v14-shadow-glass);
        cursor: pointer;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 9px;
        transition: transform .2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow .2s ease, background .2s ease;
        position: relative;
        overflow: hidden;
        user-select: none;
    }

    .v14-machine-card:hover {
        transform: translateY(-3px);
        background: var(--v14-glass-strong);
        box-shadow: var(--v14-shadow-hover);
    }

    /* ── KEDIP-KEDIP MERAH RUBY GLASS SAAT DOWNTIME (ONGOING) ── */
    .v14-machine-card.is-downtime {
        border: 2px solid rgba(255, 120, 120, 0.9);
        animation: downtimeBlink 1.15s ease-in-out infinite;
    }

    .v14-machine-card.is-downtime .v14-reason-tag,
    .v14-machine-card.is-downtime .v14-card-footer,
    .v14-machine-card.is-downtime .v14-oee-cell-label,
    .v14-machine-card.is-downtime .v14-oee-cell-val {
        color: #ffffff !important;
    }

    .v14-machine-card.is-downtime .v14-oee-strip {
        background: rgba(255, 255, 255, 0.14);
        border-color: rgba(255, 255, 255, 0.25);
    }

    .v14-machine-card.is-downtime .v14-card-footer {
        border-top-color: rgba(255, 255, 255, 0.22);
    }

    @keyframes downtimeBlink {
        0%, 100% {
            background: linear-gradient(135deg, rgba(185, 28, 28, 0.86) 0%, rgba(159, 18, 57, 0.82) 100%);
            border-color: rgba(254, 202, 202, 0.9);
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.6), 0 12px 28px rgba(185, 28, 28, 0.45);
        }
        50% {
            background: linear-gradient(135deg, rgba(220, 38, 38, 0.96) 0%, rgba(190, 24, 93, 0.92) 100%);
            border-color: #ffffff;
            box-shadow: 0 0 0 6px rgba(239, 68, 68, 0.22), 0 16px 38px rgba(220, 38, 38, 0.72);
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
        font-size: 0.98rem;
        font-weight: 800;
        padding: 3px 11px;
        border-radius: 10px;
        background: var(--v14-glass-strong);
        border: 1px solid var(--v14-border);
        color: var(--v14-text);
        letter-spacing: 0.02em;
    }

    .v14-machine-card.is-downtime .v14-machine-code {
        background: rgba(255, 255, 255, 0.22);
        border-color: rgba(255, 255, 255, 0.4);
        color: #ffffff;
    }

    .v14-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 800;
        letter-spacing: 0.04em;
        backdrop-filter: blur(8px);
    }

    .v14-status-badge.normal {
        background: var(--v14-success-soft);
        color: var(--v14-success);
    }

    .v14-status-badge.downtime {
        background: rgba(255, 255, 255, 0.95);
        color: #b91c1c;
        animation: badgeFlash 0.9s infinite;
    }

    @keyframes badgeFlash {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.7; }
    }

    .v14-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }

    .v14-card-body {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-height: 36px;
        justify-content: center;
    }

    /* ── OEE & CT Product Frosted Mini Strip on Card ── */
    .v14-oee-strip {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px;
        padding: 6px 9px;
        border-radius: 11px;
        background: var(--v14-glass-subtle);
        border: 1px solid var(--v14-border);
    }

    .v14-oee-cell {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .v14-oee-cell-label {
        font-size: 9.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--v14-muted);
        line-height: 1.1;
    }

    .v14-oee-cell-val {
        font-family: 'JetBrains Mono', monospace;
        font-size: 12.5px;
        font-weight: 800;
        color: var(--v14-text);
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    body.v14-mode-tv .v14-oee-strip {
        padding: 4px 8px;
    }

    body.v14-mode-tv .v14-oee-cell-val {
        font-size: 13px;
    }

    .v14-live-timer {
        font-family: 'JetBrains Mono', monospace;
        font-size: 1.38rem;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.1;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.25);
    }

    .v14-reason-tag {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--v14-text);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .v14-engine-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 10px;
        font-weight: 800;
        color: #fff;
        background: rgba(0, 0, 0, 0.35);
        border: 1px solid rgba(255, 255, 255, 0.3);
        padding: 2px 8px;
        border-radius: 999px;
        width: fit-content;
    }

    .v14-idle-info {
        font-size: 12px;
        color: var(--v14-muted);
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .v14-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 7px;
        border-top: 1px solid var(--v14-border-subtle);
        font-size: 11px;
        font-weight: 700;
        color: var(--v14-muted);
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
        gap: 10px !important;
    }

    body.v14-mode-tv .v14-header {
        padding: 9px 16px;
    }

    body.v14-mode-tv .v14-kpi-card {
        padding: 9px 14px;
    }

    body.v14-mode-tv .v14-kpi-val {
        font-size: 1.32rem;
    }

    body.v14-mode-tv .v14-machine-grid {
        grid-template-columns: repeat(5, 1fr);
        grid-template-rows: repeat(4, 1fr);
        gap: 10px;
        flex: 1;
        min-height: 0;
        overflow: hidden;
    }

    body.v14-mode-tv .v14-machine-card {
        height: 100%;
        padding: 8px 12px;
        gap: 4px;
    }

    body.v14-mode-tv .v14-card-body {
        min-height: 0;
        gap: 2px;
    }

    body.v14-mode-tv .v14-card-footer {
        padding-top: 5px;
    }

    body.v14-mode-tv .v14-machine-code {
        font-size: 1.02rem;
    }

    body.v14-mode-tv .v14-live-timer {
        font-size: 1.38rem;
    }

    /* ── MODE LAPTOP ── */
    body.v14-mode-laptop .v14-machine-grid {
        grid-template-columns: repeat(4, 1fr);
        gap: 13px;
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
        gap: 14px;
    }

    body.v14-mode-tablet .v14-machine-card {
        padding: 16px;
        min-height: 156px;
    }

    body.v14-mode-tablet .v14-pill-btn,
    body.v14-mode-tablet .v14-mode-btn {
        min-height: 38px;
        padding: 7px 14px;
        font-size: 13px;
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
       SLIDE-OVER REALTIME HISTORY DRAWER (GLASSMORPHISM V14)
    ══════════════════════════════════════════════════════ */
    .v14-drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.42);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        z-index: 1050;
        opacity: 0;
        pointer-events: none;
        transition: opacity .22s ease;
    }

    .v14-drawer-backdrop.open {
        opacity: 1;
        pointer-events: auto;
    }

    .v14-drawer {
        position: fixed;
        top: 12px;
        right: 12px;
        height: calc(100vh - 24px);
        width: min(560px, calc(100vw - 24px));
        background: var(--v14-glass-strong);
        backdrop-filter: blur(28px) saturate(180%);
        -webkit-backdrop-filter: blur(28px) saturate(180%);
        border: 1px solid var(--v14-border);
        border-radius: 22px;
        box-shadow: -12px 12px 48px rgba(0, 0, 0, 0.24), inset 0 1px 0 rgba(255, 255, 255, 0.5);
        z-index: 1055;
        transform: translateX(calc(100% + 24px));
        transition: transform .28s cubic-bezier(0.22, 1, 0.36, 1);
        display: flex;
        flex-direction: column;
        font-family: 'Plus Jakarta Sans', sans-serif;
        overflow: hidden;
    }

    .v14-drawer.open {
        transform: translateX(0);
    }

    .v14-drawer-header {
        padding: 18px 20px;
        border-bottom: 1px solid var(--v14-border-subtle);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .v14-drawer-body {
        flex: 1;
        overflow-y: auto;
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .v14-ongoing-banner {
        background: var(--v14-ruby-grad);
        border: 1.5px solid rgba(255, 255, 255, 0.45);
        border-radius: 14px;
        padding: 14px 16px;
        display: none;
        color: #ffffff;
        box-shadow: 0 10px 28px rgba(185, 28, 28, 0.35);
    }

    .v14-ongoing-banner * {
        color: #ffffff !important;
    }

    .v14-drawer-stats {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .v14-drawer-stat-box {
        background: var(--v14-glass-subtle);
        border: 1px solid var(--v14-border);
        border-radius: 13px;
        padding: 11px 13px;
    }

    .v14-history-item {
        background: var(--v14-glass-subtle);
        border: 1px solid var(--v14-border);
        border-left: 4px solid var(--v14-ink-pill);
        border-radius: 13px;
        padding: 12px 14px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .v14-history-item.ongoing {
        border-left-color: #ef4444;
        background: var(--v14-danger-soft);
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
                <div class="v14-logo-badge">
                    <i class="ri-radar-line"></i>
                </div>
                <div>
                    <h1 class="v14-title">
                        Retail Machine Monitor
                    </h1>
                    <p class="v14-subtitle">Monitoring realtime 20 mesin (D1 – D20) • Klik mesin untuk riwayat downtime</p>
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
            <div class="v14-kpi-card" id="kpi-card-downtime">
                <div>
                    <div class="v14-kpi-label">Sedang Downtime</div>
                    <div class="v14-kpi-val" id="kpi-downtime-now" style="color: var(--v14-danger);">0</div>
                    <div class="v14-kpi-sub" id="kpi-downtime-sub">Semua mesin normal</div>
                </div>
                <div class="v14-kpi-icon" style="background: var(--v14-danger-soft); color: var(--v14-danger);">
                    <i class="ri-alarm-warning-fill"></i>
                </div>
            </div>

            <div class="v14-kpi-card">
                <div>
                    <div class="v14-kpi-label">Mesin Normal</div>
                    <div class="v14-kpi-val" id="kpi-normal-now" style="color: var(--v14-success);">20 / 20</div>
                    <div class="v14-kpi-sub">Status HMI Standby / Run</div>
                </div>
                <div class="v14-kpi-icon" style="background: var(--v14-success-soft); color: var(--v14-success);">
                    <i class="ri-checkbox-circle-fill"></i>
                </div>
            </div>

            <div class="v14-kpi-card">
                <div>
                    <div class="v14-kpi-label">Kejadian Hari Ini</div>
                    <div class="v14-kpi-val" id="kpi-events-today" style="color: var(--v14-primary);">0</div>
                    <div class="v14-kpi-sub">Total klik HMI Downtime</div>
                </div>
                <div class="v14-kpi-icon" style="background: var(--v14-primary-soft); color: var(--v14-primary);">
                    <i class="ri-history-line"></i>
                </div>
            </div>

            <div class="v14-kpi-card">
                <div>
                    <div class="v14-kpi-label">Total Durasi Hari Ini</div>
                    <div class="v14-kpi-val" id="kpi-minutes-today" style="color: var(--v14-warning);">0.0 <span style="font-size: 13px; font-weight: 600;">min</span></div>
                    <div class="v14-kpi-sub">Akumulasi D1 – D20</div>
                </div>
                <div class="v14-kpi-icon" style="background: var(--v14-warning-soft); color: var(--v14-warning);">
                    <i class="ri-timer-flash-line"></i>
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

        // Smooth 1-second local tick for ongoing downtime timers
        const deltaSec = Math.floor((Date.now() - liveSyncedAt) / 1000);
        Object.values(latestMachineMap).forEach(m => {
            if (m.is_downtime && m.active_event) {
                const timerEl = document.getElementById(`timer-${m.machine_id}`);
                if (timerEl) {
                    timerEl.textContent = formatDurationClock((m.active_event.elapsed_seconds || 0) + deltaSec);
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

            let matchFilter = true;
            if (activeFilter === 'downtime') matchFilter = isDt;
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

        document.getElementById('kpi-downtime-now').textContent = dtNow;
        document.getElementById('kpi-downtime-sub').textContent = dtNow > 0
            ? `${dtNow} mesin sedang berkedip merah`
            : 'Semua mesin normal';
        document.getElementById('kpi-card-downtime').classList.toggle('alert-active', dtNow > 0);
        document.getElementById('kpi-normal-now').textContent = `${s.normal_now ?? 20} / ${s.total_machines ?? 20}`;
        document.getElementById('kpi-events-today').textContent = s.events_today ?? 0;
        document.getElementById('kpi-minutes-today').innerHTML = `${s.total_minutes_today ?? 0} <span style="font-size: 13px; font-weight: 600;">min</span>`;
        document.getElementById('filter-dt-count').textContent = dtNow;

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

            card.dataset.downtime = m.is_downtime ? '1' : '0';
            card.classList.toggle('is-downtime', !!m.is_downtime);

            if (m.is_downtime && m.active_event) {
                badge.className = 'v14-status-badge downtime';
                badgeText.textContent = 'DOWNTIME';

                const engineTag = m.active_event.off_engine
                    ? `<span class="v14-engine-tag"><i class="ri-error-warning-fill"></i> ENGINE BREAKDOWN</span>`
                    : '';

                body.innerHTML = `
                    <div class="v14-live-timer" id="timer-${m.machine_id}">${formatDurationClock(m.active_event.elapsed_seconds)}</div>
                    <div class="v14-reason-tag" title="${escapeHtml(m.active_event.reason)}">${escapeHtml(m.active_event.reason)}</div>
                    ${engineTag}
                `;
            } else {
                badge.className = 'v14-status-badge normal';
                badgeText.textContent = 'NORMAL';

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
                    const pctColor = pct >= 85 ? 'var(--v14-success)' : (pct >= 60 ? 'var(--v14-warning)' : 'var(--v14-danger)');
                    oeeEl.textContent = `${pct.toFixed(1)}%`;
                    oeeEl.style.color = pctColor;
                    ctEl.textContent = `${Number(m.oee.ct_product || 0).toLocaleString('id-ID')}`;
                    ctEl.style.color = 'var(--v14-primary)';
                } else {
                    oeeEl.textContent = '--';
                    oeeEl.style.color = 'var(--v14-muted)';
                    ctEl.textContent = '--';
                    ctEl.style.color = 'var(--v14-muted)';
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
            const badgeHtml = isOngoing
                ? `<span class="v14-status-badge downtime"><span class="v14-dot"></span>ONGOING</span>`
                : `<span class="v14-status-badge normal"><span class="v14-dot"></span>COMPLETED</span>`;
            const engineHtml = item.off_engine
                ? `<span class="v14-engine-tag"><i class="ri-error-warning-fill"></i> ENGINE BREAKDOWN</span>`
                : '';

            return `
                <div class="v14-history-item ${isOngoing ? 'ongoing' : ''}">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div class="fw-bold" style="color: var(--v14-text); font-size: 13.5px;">
                            ${escapeHtml(item.reason)}
                        </div>
                        ${badgeHtml}
                    </div>
                    ${engineHtml}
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
