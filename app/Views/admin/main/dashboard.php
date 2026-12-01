<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Admin Dashboard<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    :root {
        --dash-surface: #ffffff;
        --dash-panel: #f8fafc;
        --dash-text: #0f172a;
        --dash-muted: #64748b;
        --dash-blue: #2563eb;
        --dash-green: #047857;
        --dash-kpi-blue-start: #2e5cf7;
        --dash-kpi-blue-end: #0040e5;
        --dash-kpi-green-start: #10b981;
        --dash-kpi-green-end: #047857;
        --dash-kpi-cyan-start: #06b6d4;
        --dash-kpi-cyan-end: #0891b2;
        --dash-kpi-amber-start: #d97706;
        --dash-kpi-amber-end: #92400e;
        --dash-kpi-white: #ffffff;
        --dash-indigo: #6366f1;
        --dash-chart-amber: #ca8a04;
        --dash-chart-red: #ef4444;
        --dash-status-pending: #d6a52f;
        --dash-status-paid: #047857;
        --dash-status-neutral: #64748b;
        --dash-role-admin: #0066ff;
        --dash-role-enforcer: #047857;
        --dash-role-driver: #64748b;
        --dash-nature-palette: #4f46e5, #0891b2, #059669, #d97706, #db2777, #dc2626, #7c3aed, #0f766e, #ea580c, #65a30d, #0284c7, #9333ea, #16a34a, #c2410c, #be123c, #6d28d9, #0e7490, #047857, #b45309, #be185d;
        --dash-skeleton: #e2e8f0;
        --dash-chart-grid: rgba(148, 163, 184, 0.22);
        --dash-highlight: rgba(37, 99, 235, 0.07);
        --dash-ease: cubic-bezier(.22, .61, .36, 1);
    }

    :root[data-bs-theme="dark"] {
        --dash-surface: #0f172a;
        --dash-panel: #111b2f;
        --dash-text: #f8fafc;
        --dash-muted: #cbd5e1;
        --dash-skeleton: #334155;
        --dash-chart-grid: rgba(148, 163, 184, 0.3);
        --dash-highlight: rgba(96, 165, 250, 0.12);
    }

    .admin-dashboard .dashboard-kpi-row {
        --bs-gutter-x: 1.5rem;
        --bs-gutter-y: 1.5rem;
    }

    .admin-dashboard .dashboard-kpi-grid {
        --bs-gutter-x: clamp(0.75rem, 1.5vw, 1.5rem);
        --bs-gutter-y: clamp(0.75rem, 1.5vw, 1.5rem);
    }

    .admin-dashboard .dashboard-kpi-grid > .col-md-3 > a {
        display: block;
        height: 100%;
    }

    .admin-dashboard .premium-kpi {
        transition: transform 240ms cubic-bezier(0.2, 0.7, 0.2, 1), box-shadow 240ms ease;
    }

    /* The KPI cards float on an infinite keyframe animation and carry
       `will-change: transform`, so each one is its own stacking context. This
       header is one too (it animates in via .premium-reveal). With both at
       z-index auto they paint in tree order, so these later cards covered the
       header — which is what put the Generate Reports menu behind them. A
       positive z-index lifts the whole header, dropdown included, above the
       grid; a z-index on the menu itself could never escape its parent's
       stacking context. */
    .admin-dashboard .dashboard-page-heading {
        position: relative;
        z-index: 20;
    }

    .admin-dashboard .premium-kpi i {
        transition: transform 220ms cubic-bezier(0.2, 0.7, 0.2, 1), opacity 220ms ease;
    }

    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .admin-dashboard .premium-kpi:hover {
            transform: translateY(-3px) scale(1.005) !important;
            box-shadow: 0 16px 32px -14px rgba(15, 23, 42, 0.38) !important;
        }

        .admin-dashboard .premium-kpi:hover i {
            transform: scale(1.06);
        }
    }

    .admin-dashboard .dashboard-kpi-grid > .col-md-3 > a:focus-visible .premium-kpi {
        transform: translateY(-2px) !important;
        box-shadow: 0 0 0 3px #ffffff, 0 0 0 5px #2563eb !important;
    }

    .admin-dashboard .dashboard-kpi-grid > .col-md-3 > a:active .premium-kpi {
        transform: scale(0.99) !important;
    }

    .admin-dashboard .premium-kpi .kpi-top-violation-name {
        display: -webkit-box;
        overflow: hidden;
        white-space: normal;
        overflow-wrap: anywhere;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        font-size: clamp(0.9rem, 2.2vw, 1.35rem);
        line-height: 1.15;
    }

    @media (min-width: 576px) and (max-width: 1199.98px) {
        .admin-dashboard .dashboard-kpi-grid > .col-md-3 {
            flex: 0 0 50%;
            max-width: 50%;
        }
    }

    @media (max-width: 575.98px) {
        .admin-dashboard .dashboard-kpi-grid > .col-md-3 {
            flex: 0 0 50%;
            max-width: 50%;
        }
    }

    .admin-dashboard .dashboard-kpi {
        --mouse-x: 50%;
        --mouse-y: 50%;
        position: relative;
        overflow: hidden;
        min-height: 236px;
        color: var(--dash-kpi-white) !important;
        background: linear-gradient(135deg, var(--dash-kpi-blue-start), var(--dash-kpi-blue-end)) !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        border-radius: 22px;
        box-shadow: 0 10px 25px -5px rgba(46, 92, 247, 0.2);
        text-decoration: none;
        display: flex;
        flex-direction: column;
        transition: transform 280ms var(--dash-ease), box-shadow 280ms var(--dash-ease), opacity 280ms var(--dash-ease), filter 280ms var(--dash-ease);
        /* Kept visible from the first painted frame. The old opacity:0 +
           translateY entrance was captured mid-flight by navigation and left
           headings/figures scattered before they jumped into place. */
        opacity: 1;
        transform: none;
        outline: none !important;
    }

    .admin-dashboard .dashboard-kpi:focus-visible {
        box-shadow: 0 0 0 3px var(--dash-surface), 0 0 0 6px var(--dash-kpi-white);
        transform: translateY(-5px);
    }

    .admin-dashboard .dashboard-kpi.is-revealed {
        opacity: 1;
        transform: translateY(0);
    }

    .admin-dashboard:has(.dashboard-kpi:hover) .dashboard-kpi:not(:hover) {
        opacity: 0.82;
        filter: saturate(0.8) brightness(0.95);
    }

    @media (pointer: coarse) {
        .admin-dashboard:has(.dashboard-kpi:hover) .dashboard-kpi:not(:hover) {
            opacity: 1;
            filter: none;
        }
    }

    .admin-dashboard .dashboard-kpi::before {
        content: "";
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at var(--mouse-x) var(--mouse-y), rgba(255, 255, 255, 0.05), transparent 55%);
        opacity: 0;
        transition: opacity 320ms var(--dash-ease);
        pointer-events: none;
        z-index: 2;
    }

    .admin-dashboard .dashboard-kpi:hover::before {
        opacity: 1;
    }

    .admin-dashboard .dashboard-kpi::after {
        content: "";
        position: absolute;
        top: 0; left: -150%;
        width: 100%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.06), transparent);
        transform: skewX(-25deg);
        pointer-events: none;
        z-index: 3;
    }

    .admin-dashboard .dashboard-kpi:hover::after {
        animation: dashboard-kpi-sweep 900ms var(--dash-ease) forwards;
    }

    @keyframes dashboard-kpi-sweep {
        from { left: -150%; }
        to { left: 150%; }
    }

    .admin-dashboard .dashboard-kpi:hover {
        transform: translateY(-5px);
        box-shadow: 0 22px 42px -12px rgba(46, 92, 247, 0.45);
    }

    .admin-dashboard .dashboard-kpi:active {
        transform: translateY(-2px) scale(0.99);
        box-shadow: 0 10px 20px -5px rgba(46, 92, 247, 0.3);
    }

    .admin-dashboard .dashboard-kpi--revenue {
        background: linear-gradient(135deg, var(--dash-kpi-green-start), var(--dash-kpi-green-end)) !important;
        box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.2);
    }
    .admin-dashboard .dashboard-kpi--revenue:hover { box-shadow: 0 20px 40px -10px rgba(16, 185, 129, 0.4); }
    .admin-dashboard .dashboard-kpi--revenue:active { box-shadow: 0 10px 20px -5px rgba(16, 185, 129, 0.3); }

    .admin-dashboard .dashboard-kpi--collection {
        background: linear-gradient(135deg, var(--dash-kpi-cyan-start), var(--dash-kpi-cyan-end)) !important;
        box-shadow: 0 10px 25px -5px rgba(8, 145, 178, 0.2);
    }
    .admin-dashboard .dashboard-kpi--collection:hover { box-shadow: 0 20px 40px -10px rgba(8, 145, 178, 0.4); }
    .admin-dashboard .dashboard-kpi--collection:active { box-shadow: 0 10px 20px -5px rgba(8, 145, 178, 0.3); }

    .admin-dashboard .dashboard-kpi--drivers {
        background: linear-gradient(135deg, var(--dash-kpi-amber-start), var(--dash-kpi-amber-end)) !important;
        box-shadow: 0 10px 25px -5px rgba(146, 64, 14, 0.2);
    }
    .admin-dashboard .dashboard-kpi--drivers:hover { box-shadow: 0 22px 42px -12px rgba(120, 53, 15, 0.45); }
    .admin-dashboard .dashboard-kpi--drivers:active { box-shadow: 0 10px 20px -5px rgba(120, 53, 15, 0.3); }

    /* ── Uniform internal structure: top row ── */
    .admin-dashboard .dashboard-kpi-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 0.75rem;
    }

    .admin-dashboard .dashboard-kpi h6 {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        opacity: 0.9;
        margin-bottom: 0.35rem;
    }

    .admin-dashboard .dashboard-kpi h3 {
        font-size: 2.2rem;
        font-weight: 900;
        letter-spacing: -0.02em;
        line-height: 1;
        margin-bottom: 0;
        font-variant-numeric: tabular-nums;
    }

    /* The running-number effect now plays on every dashboard load, not just
       the first one after sign-in. It never shifts a pixel: tabular figures
       keep the digit widths identical, PHP has already rendered the final
       value into the markup (so there is no empty flash), and the JS only
       swaps text after first paint. Reduced motion keeps everything static. */
    .admin-dashboard .kpi-countup {
        font-variant-numeric: tabular-nums;
    }
    .admin-dashboard.kpi-countup-static .kpi-countup {
        animation: none !important;
        transition: none !important;
    }

    .admin-dashboard .dashboard-kpi-icon {
        flex: 0 0 auto;
        width: 46px;
        height: 46px;
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        transition: transform 280ms var(--dash-ease);
    }

    .admin-dashboard .dashboard-kpi:hover .dashboard-kpi-icon {
        transform: scale(1.1) rotate(6deg);
    }

    /* ── Short rounded chip under the number ── */
    .admin-dashboard .dashboard-kpi-chip {
        align-self: flex-start;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        margin-top: 0.85rem;
        padding: 0.28rem 0.7rem;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        transition: transform 280ms var(--dash-ease);
    }

    .admin-dashboard .dashboard-kpi:hover .dashboard-kpi-chip {
        transform: translateX(3px);
    }

    /* ── Middle area (larger sparkline / progress) ── */
    .admin-dashboard .dashboard-kpi-middle {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 0.6rem;
        padding: 0.9rem 0 0.4rem;
        min-height: 88px;
    }

    .admin-dashboard .dashboard-sparkline {
        width: 100%;
        height: 72px;
        overflow: visible;
    }

    .admin-dashboard .dashboard-sparkline path {
        fill: none;
        stroke: currentColor;
        stroke-width: 2.5;
        stroke-linecap: round;
        stroke-linejoin: round;
        transition: stroke-width 280ms var(--dash-ease);
        stroke-dasharray: 400;
        /* Drawn immediately. The old 1s stroke animation kept the sparkline
           moving after the rest of the dashboard had already settled. */
        stroke-dashoffset: 0;
    }

    .admin-dashboard .dashboard-kpi:hover .dashboard-sparkline path {
        stroke-width: 4;
    }

    .admin-dashboard .sparkline-dot {
        fill: currentColor;
        transform-box: fill-box;
        transform-origin: center;
        opacity: 1;
    }

    .admin-dashboard .dashboard-collection-amounts {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.5rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .admin-dashboard .dashboard-collection-amounts .is-primary { font-size: 1.05rem; }
    .admin-dashboard .dashboard-collection-amounts .is-secondary { font-size: 0.78rem; opacity: 0.82; }

    /* ── Footer: divider, text left, arrow right ── */
    .admin-dashboard .dashboard-kpi-footer {
        padding-top: 0.85rem;
        border-top: 1px solid rgba(255, 255, 255, 0.18);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
    }

    .admin-dashboard .dashboard-kpi-footer-text {
        flex: 1 1 auto;
        min-width: 0;
        font-size: 13px;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.96);
        line-height: 1.3;
    }

    .admin-dashboard .dashboard-kpi-arrow {
        flex: 0 0 auto;
        transition: transform 280ms var(--dash-ease);
    }

    .admin-dashboard .dashboard-kpi:hover .dashboard-kpi-arrow {
        transform: translateX(5px);
    }

    .admin-dashboard .dashboard-collection-track {
        width: 100%;
        height: 8px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 999px;
        overflow: hidden;
    }

    .admin-dashboard .dashboard-collection-progress {
        height: 100%;
        background: var(--dash-kpi-white);
        width: 0%;
        border-radius: 999px;
        transition: width 1s var(--dash-ease);
    }

    /* Keep both analytics card headers on one line so the charts below
       start at the same height. The month hint could otherwise squeeze
       the title into a three-line stack on narrower desktops. */
    .admin-dashboard .dashboard-chart-title {
        font-size: 1.0625rem;
        white-space: nowrap;
    }

    /* Just above the four-up breakpoint the two chart cards are at their
       narrowest. A small step down keeps each header on one line. */
    @media (min-width: 1200px) and (max-width: 1279.98px) {
        .admin-dashboard .dashboard-chart-title { font-size: 1rem; }
    }

    /* ── Chart shells ────────────────────────────────────────────
       Chart.js runs with maintainAspectRatio:false, so each canvas
       takes its height from this wrapper. Without an explicit height
       the wrapper grows with the canvas, and Chart.js keeps resizing
       it taller on every frame — the runaway "melting" bars. */
    .admin-dashboard .dashboard-chart-shell.is-loading { opacity: .55; }
    .admin-dashboard .dashboard-chart-shell {
        position: relative;
        width: 100%;
        height: 320px;
        min-height: 240px;
        overflow: hidden;
    }

    .admin-dashboard .dashboard-chart-shell > canvas {
        display: block;
        max-width: 100%;
        transition: opacity 220ms var(--dash-ease);
    }

    .admin-dashboard .chart-panel-muted {
        background: var(--surface-muted, var(--dash-panel));
    }

    /* Skeleton + empty-state overlays */
    .admin-dashboard .chart-skeleton,
    .admin-dashboard .chart-empty-state {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        padding: 1rem;
        text-align: center;
        background: var(--surface-card, var(--dash-surface));
        border-radius: 12px;
        pointer-events: none;
        transition: opacity 200ms var(--dash-ease), visibility 200ms var(--dash-ease);
    }

    .admin-dashboard .chart-skeleton {
        opacity: 1;
        visibility: visible;
    }

    .admin-dashboard .dashboard-chart-shell.is-loaded .chart-skeleton {
        opacity: 0;
        visibility: hidden;
    }

    .admin-dashboard .chart-empty-state {
        opacity: 0;
        visibility: hidden;
    }

    .admin-dashboard .dashboard-chart-shell.is-empty .chart-empty-state {
        opacity: 1;
        visibility: visible;
    }

    .admin-dashboard .dashboard-chart-shell.is-empty > canvas {
        visibility: hidden;
    }

    .admin-dashboard .chart-empty-state i {
        font-size: 1.6rem;
        color: var(--dash-muted);
        opacity: 0.6;
    }

    .admin-dashboard .chart-empty-state strong {
        font-size: 0.92rem;
        color: var(--text-strong, var(--dash-text));
    }

    .admin-dashboard .chart-empty-state span {
        max-width: 28ch;
        font-size: 0.78rem;
        color: var(--dash-muted);
    }

    .admin-dashboard .chart-skeleton-bars {
        display: flex;
        align-items: flex-end;
        gap: 10px;
        width: min(70%, 340px);
        height: 52%;
    }

    .admin-dashboard .chart-skeleton-bars span {
        flex: 1 1 0;
        height: 60%;
        border-radius: 6px 6px 2px 2px;
        background: var(--surface-muted, var(--dash-skeleton));
        transform-origin: bottom;
        animation: chart-skeleton-pulse 1.5s var(--dash-ease) infinite;
    }

    .admin-dashboard .chart-skeleton-bars span:nth-child(2n) { height: 82%; animation-delay: 0.12s; }
    .admin-dashboard .chart-skeleton-bars span:nth-child(3n) { height: 100%; animation-delay: 0.24s; }
    .admin-dashboard .chart-skeleton-bars span:nth-child(4n) { height: 46%; animation-delay: 0.36s; }

    .admin-dashboard .chart-skeleton-line {
        width: min(70%, 340px);
        height: 8px;
        margin-top: 12px;
        border-radius: 999px;
        background: var(--surface-muted, var(--dash-skeleton));
    }

    @keyframes chart-skeleton-pulse {
        0%, 100% { opacity: 0.55; transform: scaleY(0.85); }
        50%      { opacity: 1; transform: scaleY(1); }
    }

    /* Tablets get a shorter plot; phones a shorter one still. Fixed heights
       are required by Chart.js, so the steps are explicit rather than vh. */
    @media (min-width: 576px) and (max-width: 991.98px) {
        .admin-dashboard .dashboard-chart-shell { height: 280px; }
    }

    @media (max-width: 575.98px) {
        .admin-dashboard .dashboard-chart-title { white-space: normal; font-size: 1rem; }
        .admin-dashboard .dashboard-chart-shell { height: 240px; }
        .admin-dashboard .chart-skeleton-bars,
        .admin-dashboard .chart-skeleton-line { width: 82%; }
    }

    @media (max-width: 359.98px) {
        .admin-dashboard .dashboard-chart-shell { height: 220px; }
    }

    @media (prefers-reduced-motion: reduce) {
        .admin-dashboard .chart-skeleton-bars span { animation: none; }
    }

    @media (max-width: 1199.98px) {
        .col-lg-3 { width: 50%; }
    }

    @media (max-width: 575.98px) {
        .col-lg-3 { width: 100%; }
        .admin-dashboard .dashboard-kpi h3 { font-size: 1.85rem; }
    }

    @media (prefers-reduced-motion: reduce) {
        .admin-dashboard .dashboard-kpi,
        .admin-dashboard .dashboard-kpi::after,
        .admin-dashboard .dashboard-kpi-icon,
        .admin-dashboard .dashboard-kpi-chip,
        .admin-dashboard .dashboard-sparkline path,
        .admin-dashboard .sparkline-dot,
        .admin-dashboard .dashboard-kpi-arrow,
        .admin-dashboard .dashboard-collection-progress {
            animation: none !important;
            transition: none !important;
            opacity: 1 !important;
            transform: none !important;
            stroke-dashoffset: 0 !important;
        }
        .admin-dashboard .dashboard-kpi { opacity: 1 !important; transform: none !important; }
        .admin-dashboard .dashboard-kpi::before { opacity: 0 !important; }
    }

    /* ════════════════════════════════════════════════════════════════════
       VISUAL POLISH — presentation only.

       Everything in this block is static CSS: no new scripts, no entrance
       animations, no image requests and no layout work on load. It therefore
       adds nothing to the time it takes the dashboard to paint after a
       reload. All rules are scoped to .admin-dashboard so no other screen is
       affected, and colour choices use the existing theme tokens (or translucent
       white on the always-coloured KPI cards) so light and dark stay correct.
       ════════════════════════════════════════════════════════════════════ */

    /* ── Page heading ───────────────────────────────────────────────── */
    .admin-dashboard .dashboard-title-block h4 {
        font-size: clamp(1.5rem, 2.2vw, 1.85rem);
        letter-spacing: -0.025em;
        line-height: 1.2;
    }

    /* Turn the heading's speedometer glyph into a small gradient tile so it
       reads as an icon badge rather than a piece of coloured punctuation. */
    .admin-dashboard .dashboard-title-block h4 > i.bi-speedometer2 {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.1rem;
        height: 2.1rem;
        margin-right: 0.35rem;
        border-radius: 11px;
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        box-shadow: 0 6px 14px -4px rgba(37, 99, 235, 0.6);
        color: #fff !important;
        font-size: 1.05rem;
        vertical-align: middle;
    }

    .admin-dashboard .dashboard-title-block > p.text-muted {
        font-size: 0.92rem;
        line-height: 1.45;
    }

    /* The clock is a live status, so give it a tabular figure set (no digit
       jitter between ticks) and a soft green "live" dot. */
    .admin-dashboard .dashboard-clock {
        font-variant-numeric: tabular-nums;
        letter-spacing: 0.01em;
        color: var(--text-muted);
        background: var(--surface-muted) !important;
        border: 1px solid var(--border-soft);
        padding: 0.4rem 0.9rem !important;
    }

    .admin-dashboard .dashboard-clock::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #10b981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.16);
        flex: 0 0 auto;
    }

    [data-bs-theme="dark"] .admin-dashboard .dashboard-clock i.bi-clock-fill {
        color: #93c5fd;
    }

    /* ── Header actions ─────────────────────────────────────────────── */
    .admin-dashboard .dashboard-actions .btn-group > .btn-primary {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        border-color: transparent;
        box-shadow: 0 5px 14px -3px rgba(37, 99, 235, 0.55);
    }

    .admin-dashboard .dashboard-actions form {
        border-radius: 12px !important;
        padding: 0.35rem 0.5rem !important;
    }

    .admin-dashboard .dashboard-actions #year {
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    /* ── Analytics section label ────────────────────────────────────── */
    .admin-dashboard .admin-analytics-toggle-bar::before {
        content: "";
        width: 3px;
        height: 1.05rem;
        border-radius: 3px;
        background: var(--brand-primary);
        flex: 0 0 auto;
    }

    .admin-dashboard .admin-analytics-toggle-label > .fw-bold {
        font-size: 1rem !important;
        letter-spacing: -0.01em;
    }

    /* ── KPI cards ──────────────────────────────────────────────────── */
    .admin-dashboard .dashboard-kpi-grid .premium-kpi {
        border-radius: 18px !important;
        box-shadow: 0 10px 24px -10px rgba(15, 23, 42, 0.28);
    }

    /* Give every card's label the same two-line footprint. The "Most
       Violations Committed" caption wraps while the others do not; without a
       shared height its value sat noticeably lower than the other three
       figures. The numbers now start on one baseline across the row. */
    .admin-dashboard .dashboard-kpi-grid .premium-kpi h6 {
        font-size: 0.8rem !important;
        line-height: 1.25;
        min-height: 2.5em;
    }

    .admin-dashboard .dashboard-kpi-grid .premium-kpi h3.kpi-countup {
        font-size: clamp(1.95rem, 2.5vw, 2.3rem);
        letter-spacing: -0.03em;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.13);
    }

    /* Icon medallion: a touch larger with a hairline ring and inset highlight,
       which keeps it legible against every gradient in both themes. The
       --rounded modifier is the soft-square treatment used by the Most
       Violations card. The medallion itself carries the gravity float; the
       emoji stays fixed inside it. */
    .admin-dashboard .dashboard-kpi-grid .premium-kpi .kpi-medallion {
        --kpi-gravity-y: -10px;
        flex: 0 0 auto;
        width: 46px;
        height: 46px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.3);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.28), 0 4px 10px rgba(0, 0, 0, 0.12);
        will-change: transform;
    }

    .admin-dashboard .dashboard-kpi-grid .premium-kpi .kpi-medallion--rounded {
        border-radius: 12px;
    }

    /* All four KPI glyphs are emoji, so they share one optical size and one
       emoji font stack. Emoji fonts carry their own padding; 1.7rem keeps
       them at the visual weight of the 1.5rem icons they replaced. The emoji
       does not animate on its own: it rides inside the moving medallion. */
    .admin-dashboard .dashboard-kpi-grid .premium-kpi .kpi-emoji {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-family: "Segoe UI Emoji", "Apple Color Emoji", "Noto Color Emoji", sans-serif;
        font-size: 1.7rem;
        line-height: 1;
        filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.28));
    }

    @media (max-width: 575.98px) {
        .admin-dashboard .dashboard-kpi-grid .premium-kpi .kpi-medallion {
            --kpi-gravity-y: -5px;
        }
    }

    /* The warning sign is yellow on an amber card, so it gets a deeper
       shadow and a hairline light rim to hold its edge. */
    .admin-dashboard .dashboard-kpi-grid .premium-kpi .kpi-emoji--warning {
        filter: drop-shadow(0 1px 3px rgba(0, 0, 0, 0.5)) drop-shadow(0 0 1px rgba(255, 255, 255, 0.4));
    }

    .admin-dashboard .dashboard-kpi-grid .premium-kpi .border-top > div > span:first-child {
        font-size: 0.78rem;
        line-height: 1.35;
    }

    .admin-dashboard .dashboard-kpi-grid .premium-kpi .border-top i.bi-arrow-right-circle {
        transition: transform 220ms var(--dash-ease);
    }

    .admin-dashboard .dashboard-kpi-grid .premium-kpi:hover .border-top i.bi-arrow-right-circle {
        transform: translateX(4px);
    }

    /* Collection-rate meter: slightly taller and softly lit. */
    .admin-dashboard .dashboard-kpi-grid .premium-kpi .progress {
        height: 8px !important;
        background-color: rgba(255, 255, 255, 0.22) !important;
        border: 1px solid rgba(255, 255, 255, 0.16);
    }

    .admin-dashboard .dashboard-kpi-grid .premium-kpi .progress-bar {
        box-shadow: 0 0 10px rgba(255, 255, 255, 0.6);
    }

    /* ── Chart card headers ─────────────────────────────────────────── */
    /* Normalise the section icons into equal-sized tinted tiles so the four
       chart headers share one visual language. */
    .admin-dashboard .card-header h5 > i.bi-calendar-week,
    .admin-dashboard .card-header h5 > i.bi-calendar-month,
    .admin-dashboard .card-header h5 > i.bi-pie-chart,
    .admin-dashboard .card-header i.bi-diagram-3 {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2rem;
        height: 2rem;
        border-radius: 10px;
        background: rgba(37, 99, 235, 0.1);
        /* !important only to neutralise Bootstrap's .fs-5 on the Nature icon. */
        font-size: 1rem !important;
        flex: 0 0 auto;
    }

    /* ════════════════════════════════════════════════════════════════════
       "ALIVE" MOTION — decorative life that never touches the data.

       Design rules borrowed from the rest of this file:
       • Only transform / opacity / box-shadow on tiny elements → no reflow,
         no digit jitter, no chart-canvas resize.
       • Never animate the KPI card's own transform on a loop. Its stacking
         context would cover the header dropdown again (see the note at the
         top of this stylesheet). Only the icon medallion floats.
       • No opacity:0 entrance states: view transitions capture them mid-flight
         and scatter the text (the reason .premium-reveal is neutralised).
       • --reveal-delay is already set inline on the cards. The medallions
         share one synchronized cycle, so no per-card float delay is needed.
       • The OS reduced-motion / print guards live in layouts/admin.php.
       ════════════════════════════════════════════════════════════════════ */

    /* 1. Live clock — the status dot emits a soft signal ring, like a
          traffic signal beating once every 2.4s. It is the same green dot
          the clock already paints, so nothing new is added to the DOM. */
    .admin-dashboard .dashboard-clock::before {
        animation: dash-live-ring 2.4s var(--dash-ease) infinite;
    }
    @keyframes dash-live-ring {
        0%, 100% { box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.16); opacity: 0.9; }
        50%      { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);    opacity: 1;   }
    }

    /* 2. All four medallions share one slow 12s gravity cycle and start at
          the same instant, so the circles lift, fall, and settle together.
          The whole circle moves; the emoji stays fixed and upright inside it.
          Vertical translation only: no side sway, rotation, or scale. */
    @media (prefers-reduced-motion: no-preference) {
        .admin-dashboard .dashboard-kpi-grid .premium-kpi .kpi-medallion {
            animation-name: kpi-medallion-gravity;
            animation-duration: 12s;
            animation-timing-function: ease-in-out;
            animation-iteration-count: infinite;
            animation-delay: 0s;
        }
    }
    @keyframes kpi-medallion-gravity {
        0% {
            transform: translate3d(0, 0, 0);
            animation-timing-function: cubic-bezier(.2, .7, .4, 1);
        }
        12% {
            transform: translate3d(0, var(--kpi-gravity-y, -10px), 0);
            animation-timing-function: cubic-bezier(.6, 0, .8, .4);
        }
        26% {
            transform: translate3d(0, 0, 0);
            animation-timing-function: cubic-bezier(.2, .7, .4, 1);
        }
        40% {
            transform: translate3d(0, calc(var(--kpi-gravity-y, -10px) * 0.55), 0);
            animation-timing-function: cubic-bezier(.6, 0, .8, .4);
        }
        54% {
            transform: translate3d(0, 0, 0);
            animation-timing-function: cubic-bezier(.2, .7, .4, 1);
        }
        66% {
            transform: translate3d(0, calc(var(--kpi-gravity-y, -10px) * 0.22), 0);
            animation-timing-function: cubic-bezier(.6, 0, .8, .4);
        }
        78%, 100% {
            transform: translate3d(0, 0, 0);
        }
    }

    /* 3. Collection meter fills once on arrival. A scaleX transform keeps
          the track and the percentage text completely still while it runs. */
    @media (prefers-reduced-motion: no-preference) {
        .admin-dashboard .dashboard-kpi-grid .premium-kpi .progress-bar {
            transform-origin: left center;
            animation: dash-meter-fill 1s var(--dash-ease) both;
            animation-delay: calc(var(--reveal-delay, 0s) + 120ms);
        }
    }
    @keyframes dash-meter-fill {
        from { transform: scaleX(0); }
        to   { transform: scaleX(1); }
    }

    /* 4. Tactile press feedback on the controls that actually do something:
          Generate Reports, year selector, chart mode toggles, refresh. */
    .admin-dashboard .dashboard-actions .btn:active,
    .admin-dashboard .card-header .btn:active {
        transform: scale(0.97);
    }
    .admin-dashboard .dashboard-actions .btn,
    .admin-dashboard .card-header .btn {
        transition: transform 120ms var(--dash-ease), box-shadow 200ms var(--dash-ease);
    }

    /* 5. Static blue accent on top of each KPI card. The old sweeping line
          under the analytics bar is gone — this one never moves, so it reads
          as a design accent rather than a "loading" indicator. */
    .admin-dashboard .dashboard-kpi-grid .premium-kpi {
        overflow: hidden;
    }
    .admin-dashboard .dashboard-kpi-grid .premium-kpi .card-body {
        position: relative;
    }
    .admin-dashboard .dashboard-kpi-grid .premium-kpi .card-body::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
        background: var(--dash-blue);
        border-radius: 16px 16px 0 0;
        pointer-events: none;
    }

    /* 6. Belts and braces: layouts/admin.php already nukes every animation
          for reduced motion and print, but pseudo-elements need an explicit
          local guard too. */
    @media (prefers-reduced-motion: reduce) {
        .admin-dashboard .dashboard-clock::before,
        .admin-dashboard .dashboard-kpi-grid .premium-kpi .kpi-medallion,
        .admin-dashboard .dashboard-kpi-grid .premium-kpi .progress-bar {
            animation: none !important;
        }
    }
    @media print {
        .admin-dashboard .dashboard-clock::before,
        .admin-dashboard .dashboard-kpi-grid .premium-kpi .progress-bar {
            animation: none !important;
        }
    }

    /* ── SCATTER-SAFE "ALIVE" LAYER ───────────────────────────────────
       Everything here animates only tiny, layout-neutral details: a glow on
       the section accent, a lift on whole cards (hover only), and a static
       top rule. There is deliberately no opacity:0 entrance state and no
       transform on any text container, so navigating between sidebar pages
       can never capture a half-moved card or scatter a heading. No extra
       requests, no layout work, so reload time is unchanged. */
    @keyframes dash-accent-glow {
        0%, 100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, .28); }
        50%      { box-shadow: 0 0 0 4px rgba(37, 99, 235, 0); }
    }
    .admin-dashboard .admin-analytics-toggle-bar::before {
        animation: dash-accent-glow 2.4s var(--dash-ease) infinite;
    }
    .admin-dashboard .dashboard-live-card {
        position: relative;
        overflow: hidden;
        transition: transform 220ms var(--dash-ease), box-shadow 220ms var(--dash-ease);
    }
    .admin-dashboard .dashboard-live-card::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
        background: linear-gradient(90deg, var(--brand-primary), transparent 85%);
        pointer-events: none;
        z-index: 2;
    }
    .admin-dashboard .dashboard-live-card .card-header i {
        transition: transform 220ms var(--dash-ease);
    }
    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .admin-dashboard .dashboard-live-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px -12px rgba(15, 23, 42, .28) !important;
        }
        .admin-dashboard .dashboard-live-card:hover .card-header i {
            transform: scale(1.08) rotate(-4deg);
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .admin-dashboard .admin-analytics-toggle-bar::before { animation: none !important; }
        .admin-dashboard .dashboard-live-card { transition: none !important; }
    }
    @media print {
        .admin-dashboard .admin-analytics-toggle-bar::before { animation: none !important; }
    }

    /* ════════════════════════════════════════════════════════════════════
       KPI HOVER — "ALIVE", BUT ZERO COST TO NAVIGATION

       Everything below is hover-only CSS scoped to this dashboard's KPI
       grid. Nothing runs on page load: no entrance states, no observers, no
       new requests, no JS listeners. A sidebar round-trip therefore paints
       the exact same markup as before — there is no half-finished transform
       for a view transition to capture, so text cannot scatter.

       Only transform / box-shadow / opacity change, and only on the whole
       card or a pseudo-element. The card's text moves as one solid unit, so
       figures never jitter apart. The OS reduced-motion and print guards at
       the end switch the decoration off completely.
       ════════════════════════════════════════════════════════════════════ */

    /* Accent triplet per card, taken from the gradient already painted in
       the markup. --kpi-hover-delay makes the four sheens travel as a wave. */
    .admin-dashboard .dashboard-kpi-grid > .col-md-3:nth-child(1) .premium-kpi { --kpi-rgb: 99, 102, 241;  --kpi-hover-delay: 0ms; }
    .admin-dashboard .dashboard-kpi-grid > .col-md-3:nth-child(2) .premium-kpi { --kpi-rgb: 16, 185, 129;  --kpi-hover-delay: 55ms; }
    .admin-dashboard .dashboard-kpi-grid > .col-md-3:nth-child(3) .premium-kpi { --kpi-rgb: 6, 182, 212;   --kpi-hover-delay: 110ms; }
    .admin-dashboard .dashboard-kpi-grid > .col-md-3:nth-child(4) .premium-kpi { --kpi-rgb: 234, 179, 8;   --kpi-hover-delay: 165ms; }

    /* The light sweep. The layout's generic .premium-kpi::before is hidden;
       we reuse that pseudo so the radial ::after glow stays untouched.
       width/height/top/left are restated to fully override the generic rule. */
    .admin-dashboard .dashboard-kpi-grid .premium-kpi::before {
        content: "";
        display: block;
        position: absolute;
        top: 0; left: 0;
        width: 100%; height: 100%;
        z-index: 4;
        background: linear-gradient(110deg,
            transparent 32%,
            rgba(255, 255, 255, 0.14) 45%,
            rgba(255, 255, 255, 0.28) 50%,
            rgba(255, 255, 255, 0.14) 55%,
            transparent 68%);
        transform: translateX(-130%);
        opacity: 0;
        pointer-events: none;
    }

    @keyframes dash-kpi-sheen {
        from { transform: translateX(-130%); }
        to   { transform: translateX(130%);  }
    }

    /* Lift + a glow in the card's own colour. Higher specificity than the
       generic .admin-dashboard .premium-kpi:hover rule above. */
    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .admin-dashboard .dashboard-kpi-grid .premium-kpi:hover {
            transform: translateY(-6px) scale(1.012) !important;
            box-shadow:
                0 22px 44px -14px rgba(var(--kpi-rgb, 99, 102, 241), 0.55),
                0 0 0 1px rgba(var(--kpi-rgb, 99, 102, 241), 0.35),
                0 8px 18px -8px rgba(15, 23, 42, 0.35) !important;
        }

        .admin-dashboard .dashboard-kpi-grid .premium-kpi:hover::before {
            opacity: 1;
            animation: dash-kpi-sheen 720ms var(--dash-ease) var(--kpi-hover-delay, 0ms) 1 both;
        }

        /* The slow "breathe" idle animation owns transform on this glyph, so
           it must be released before the hover pop can take effect. */
        .admin-dashboard .dashboard-kpi-grid .premium-kpi:hover .card-body > div:first-child > div:last-child > i.bi {
            animation: none !important;
            transform: scale(1.18) rotate(-8deg) !important;
        }

        /* Collection-rate meter: a single glint of light on hover only. */
        .admin-dashboard .dashboard-kpi-grid > .col-md-3:nth-child(3) .premium-kpi:hover .progress::after {
            animation: dash-meter-shimmer 1100ms var(--dash-ease) var(--kpi-hover-delay, 0ms) 1 both;
        }
    }

    @keyframes dash-meter-shimmer {
        from { transform: translateX(-100%); }
        to   { transform: translateX(100%);  }
    }

    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .admin-dashboard .dashboard-kpi-grid > .col-md-3:nth-child(3) .premium-kpi .progress {
            position: relative;
        }
        .admin-dashboard .dashboard-kpi-grid > .col-md-3:nth-child(3) .premium-kpi .progress::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.55), transparent);
            transform: translateX(-100%);
            pointer-events: none;
        }
    }

    /* Keep the press and keyboard-focus feedback after the hover rules. */
    .admin-dashboard .dashboard-kpi-grid > .col-md-3 > a:active .premium-kpi {
        transform: translateY(-2px) scale(0.99) !important;
    }
    .admin-dashboard .dashboard-kpi-grid > .col-md-3 > a:focus-visible .premium-kpi {
        box-shadow: 0 0 0 3px var(--dash-surface), 0 0 0 6px rgba(var(--kpi-rgb, 99, 102, 241), 0.9) !important;
    }

    @media (prefers-reduced-motion: reduce) {
        .admin-dashboard .dashboard-kpi-grid .premium-kpi::before,
        .admin-dashboard .dashboard-kpi-grid > .col-md-3:nth-child(3) .premium-kpi .progress::after { display: none !important; }
        .admin-dashboard .dashboard-kpi-grid .premium-kpi:hover { box-shadow: 0 14px 30px -12px rgba(15, 23, 42, 0.4) !important; }
    }
    @media print {
        .admin-dashboard .dashboard-kpi-grid .premium-kpi::before,
        .admin-dashboard .dashboard-kpi-grid > .col-md-3:nth-child(3) .premium-kpi .progress::after { display: none !important; }
    }
</style>
<?php
    // These two dashboard stylesheets are part of the screen, not optional
    // decoration. Inlining them keeps the KPI deck, charts and panels styled in
    // the same frame as their markup: an in-place swap can never expose raw
    // numbers while a newly inserted <link> is still in flight. The dashboard
    // HTML is already dynamic/no-store, so this changes the payload shape but
    // not its cacheability; the fallback keeps a missing file recoverable.
    $dashboardCssFiles = [
        'css/dashboard-reference.css' => 'data-dashboard-reference-css',
        'css/kpi-cards.css'           => 'data-dashboard-kpi-css',
    ];
?>
<?php foreach ($dashboardCssFiles as $dashboardCssPath => $dashboardCssMarker): ?>
    <?php
        $dashboardCssFile = FCPATH . $dashboardCssPath;
        $dashboardCss     = is_readable($dashboardCssFile) ? file_get_contents($dashboardCssFile) : false;
    ?>
    <?php if ($dashboardCss !== false): ?>
<style <?= $dashboardCssMarker ?>>
<?= $dashboardCss ?>
</style>
    <?php else: ?>
    <?php $dashboardCssVersion = is_file($dashboardCssFile) ? filemtime($dashboardCssFile) : 0; ?>
<link rel="stylesheet" href="<?= base_url($dashboardCssPath) ?>?v=<?= $dashboardCssVersion ?>">
    <?php endif; ?>
<?php endforeach; ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
    // Kept for backwards compatibility with the login flash flag; the running
    // numbers now animate on every load in JS (tabular figures, post-paint),
    // so this class no longer gates the effect.
    $runKpiCountUp = (bool) session()->getFlashdata('kpi_countup');
?>
<div class="container-fluid py-4 admin-dashboard <?= $runKpiCountUp ? 'kpi-countup-enabled' : 'kpi-countup-static' ?>">
    <?php
        // The report buttons carry the dashboard's own filters. Without this
        // the Revenue Report always opened on the current calendar year even
        // when the dashboard was showing an earlier one, so the printed
        // records never matched the screen the admin clicked from.
        $reportYear  = (int) $year;
        $reportMonth = ! empty($selected_month) ? sprintf('%02d', (int) $selected_month) : date('m');

        $reportWeekStart = $reportYear === (int) date('Y')
            ? date('Y-m-d', strtotime('monday this week'))
            : date('Y-m-d', strtotime('first monday of january ' . $reportYear));

        $reportYearlyUrl  = base_url('reports?' . http_build_query(['period_type' => 'yearly',  'year' => $reportYear]));
        $reportDailyUrl   = base_url('reports?' . http_build_query(['period_type' => 'custom',  'start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d')]));
        $reportWeeklyUrl  = base_url('reports?' . http_build_query(['period_type' => 'weekly',  'start_date' => $reportWeekStart]));
        $reportMonthlyUrl = base_url('reports?' . http_build_query(['period_type' => 'monthly', 'year' => $reportYear, 'month' => $reportMonth]));
        $reportCustomUrl  = base_url('reports?' . http_build_query(['period_type' => 'custom',  'start_date' => sprintf('%04d-01-01', $reportYear), 'end_date' => sprintf('%04d-12-31', $reportYear)]));
    ?>
    <!-- Header with Year Filter & Generate Report Button -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 premium-reveal dashboard-page-heading" style="--reveal-delay: 0s;">
        <div class="dashboard-title-block">
            <h4 class="mb-1 fw-bold" style="color: var(--text-strong);"><i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard &amp; Analytics</h4>
            <p class="text-muted mb-0 small">Comprehensive insights into system activity, violation trends, and revenue.</p>
            <div id="liveClock" class="d-inline-flex align-items-center gap-2 mt-2 px-3 py-1 rounded-pill small fw-semibold dashboard-clock">
                <i class="bi bi-clock-fill"></i> <span id="clockText">Loading...</span>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end dashboard-actions">
            <!-- Manual theme switch: the page still follows the device setting
                 until this button is used (the shell stores the preference). -->
            <button type="button" id="dashboardThemeToggle" class="dashboard-theme-toggle" aria-label="Switch to dark theme" title="Switch to dark theme">
                <span id="dashboardThemeIcon" aria-hidden="true">☾</span>
            </button>

            <!-- Generate Reports Split Button -->
            <div class="btn-group shadow-sm">
                <a href="<?= $reportYearlyUrl ?>" class="btn btn-primary btn-sm fw-bold px-3 py-2 d-inline-flex align-items-center">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Generate Reports
                </a>
                <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-toggle-split px-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More report options">
                    <span class="visually-hidden">Toggle Dropdown</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 220px; z-index: 1050;">
                    <li><h6 class="dropdown-header text-uppercase fw-bold text-muted px-2" style="font-size: 0.7rem;">Quick Reports</h6></li>
                    <li>
                        <a class="dropdown-item rounded py-2 d-flex align-items-center" href="<?= $reportDailyUrl ?>">
                            <i class="bi bi-calendar-day text-info me-2 fs-6"></i> Daily Report (Today)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item rounded py-2 d-flex align-items-center" href="<?= $reportWeeklyUrl ?>">
                            <i class="bi bi-calendar-week text-primary me-2 fs-6"></i> Weekly Report
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item rounded py-2 d-flex align-items-center" href="<?= $reportMonthlyUrl ?>">
                            <i class="bi bi-calendar-month text-success me-2 fs-6"></i> Monthly Report
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item rounded py-2 d-flex align-items-center" href="<?= $reportCustomUrl ?>">
                            <i class="bi bi-sliders text-warning me-2 fs-6"></i> Custom Filter Report
                        </a>
                    </li>
                </ul>
            </div>

            <form method="GET" class="d-flex align-items-center gap-2 bg-white p-2 rounded shadow-sm border border-primary-subtle">
                <label for="year" class="form-label mb-0 fw-semibold text-primary px-2">Year:</label>
                <select name="year" id="year" class="form-select form-select-sm border-0 bg-light" style="width: 100px; font-weight: bold;" onchange="this.form.requestSubmit()">
                    <?php $currentYear = date('Y'); ?>
                    <?php for($y = $currentYear; $y >= $currentYear - 4; $y--): ?>
                        <option value="<?= $y ?>" <?= ($year == $y) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </form>
        </div>
    </div>

    <!-- ═══ ANALYTICS TOGGLE BAR ════════════════════════════════════ -->
    <div class="admin-analytics-toggle-bar d-flex align-items-center gap-2 mb-3">
        <span class="admin-analytics-toggle-label">
            <i class="bi bi-bar-chart-line me-1 text-primary"></i>
            <span class="fw-bold" style="font-size:0.95rem;">Dashboard Analytics</span>
        </span>
        <button type="button" id="adminAnalyticsToggleBtn" class="btn-admin-analytics-toggle ms-1" title="Toggle Analytics" aria-label="Toggle dashboard analytics">
            <i class="bi bi-eye-slash me-1" id="adminAnalyticsToggleIcon"></i>
            <span id="adminAnalyticsToggleText">Hide</span>
        </button>
        <span class="admin-analytics-visible-pill" id="adminAnalyticsVisiblePill"></span>
    </div>

    <!-- ═══ ANALYTICS SECTION ══════════════════════════════════════ -->
    <div id="adminAnalyticsSection" class="admin-analytics-section-wrap">
    <div class="admin-analytics-inner">
    <?= $this->include('admin/main/_kpi_deck') ?>

    <!-- Analytics Charts Row 1: Weekly & Monthly -->
    <div class="row g-4 mb-4">
        <!-- Weekly Trend -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100 premium-reveal dashboard-live-card" style="--reveal-delay: 0.15s;">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0 fw-bold dashboard-chart-title">
                        <i class="bi bi-calendar-week me-2 text-primary"></i><span id="trendModeTitle">Weekly Trend</span>
                        <small id="trendPeriodLabel" class="fw-normal text-muted" style="font-size:0.85rem;"
                               data-weekly="<?= !empty($selected_month_name) ? '(' . esc($selected_month_name) . ' ' . esc($year) . ')' : ($year === (int) date('Y') ? '(Last 12 Weeks)' : '(Last 12 Weeks of ' . esc($year) . ')') ?>"
                               data-daily="(<?= esc(date('M d, Y', strtotime($daily_trend[0]['date']))) ?> &ndash; <?= esc(date('M d, Y', strtotime($daily_trend[count($daily_trend) - 1]['date']))) ?>)">
                            <?= !empty($selected_month_name) ? '(' . esc($selected_month_name) . ' ' . esc($year) . ')' : ($year === (int) date('Y') ? '(Last 12 Weeks)' : '(Last 12 Weeks of ' . esc($year) . ')') ?>
                        </small>
                    </h5>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <!-- Switch the same card between the weekly and the daily view. -->
                        <div class="btn-group btn-group-sm shadow-sm" role="group" aria-label="Choose trend period">
                            <button type="button" class="btn btn-outline-primary active" id="btnTrendWeekly" aria-pressed="true">
                                <i class="bi bi-calendar-week"></i> Weekly
                            </button>
                            <button type="button" class="btn btn-outline-primary" id="btnTrendDaily" aria-pressed="false">
                                <i class="bi bi-calendar-day"></i> Daily
                            </button>
                        </div>
                        <form method="GET" class="m-0 d-flex align-items-center gap-1">
                            <input type="hidden" name="year" value="<?= esc($year) ?>">
                            <select name="month" id="trendMonthSelect" class="form-select form-select-sm border-0 bg-light fw-medium" style="width: 144px; border-radius: 8px;" aria-label="Select month for weekly trend">
                                <option value="" <?= empty($selected_month) ? 'selected' : '' ?>>Last 12 Weeks</option>
                                <optgroup label="<?= esc($year) ?> Breakdown">
                                    <?php 
                                    $adminMonths = [
                                        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                                    ];
                                    foreach ($adminMonths as $mIdx => $mName): ?>
                                        <option value="<?= $mIdx ?>" <?= ($selected_month == $mIdx) ? 'selected' : '' ?>>
                                            <?= $mName ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </form>
                        <?php if (!empty($selected_month)): ?>
                            <a href="?year=<?= esc($year) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2 rounded-2 trend-reset" style="font-size:0.75rem;" title="Reset to Last 12 Weeks">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (!empty($selected_month_name)): ?>
                        <?php 
                            $monthTotalTickets = array_sum(array_column($weekly_trend, 'count'));
                            $monthTotalRevenue = array_sum(array_column($weekly_trend, 'revenue'));
                            $monthPaidRevenue  = array_sum(array_column($weekly_trend, 'paid_revenue'));
                        ?>
                        <div id="trendMonthSummary" class="d-flex flex-wrap align-items-center justify-content-between mb-3 px-3 py-2 chart-panel-muted rounded-3 border border-light-subtle gap-2">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1">
                                    <i class="bi bi-ticket-perforated me-1"></i><?= $monthTotalTickets ?> Violations in <?= esc($selected_month_name) ?>
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1">
                                    <i class="bi bi-cash-stack me-1"></i>₱<?= number_format($monthPaidRevenue, 2) ?> Paid
                                </span>
                            </div>
                            <span class="small text-muted" style="font-size: 0.78rem;">
                                <i class="bi bi-calendar-check me-1"></i>Weekly Breakdown
                            </span>
                        </div>
                    <?php endif; ?>
                    <div class="dashboard-chart-shell" data-dashboard-chart-shell="weekly">
                        <canvas id="weeklyChart" role="img" aria-label="Ticket counts and collected revenue trend, switchable between weekly and daily"></canvas>
                        <span class="chart-live-pulse" data-chart-live-pulse="weekly" aria-hidden="true"><span class="chart-live-pulse-core"></span></span>
                        <!-- Static highlighted markers for the green revenue
                             points. Chart.js only positions them. -->
                        <div class="chart-dots-pattern" data-chart-dots-pattern="weekly" aria-hidden="true"></div>
                        <div class="chart-skeleton" aria-hidden="true"><div class="chart-skeleton-bars"><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span></div><div class="chart-skeleton-line"></div></div>
                        <div class="chart-empty-state" role="status"><i class="bi bi-bar-chart"></i><strong>No trend data yet</strong><span>Weekly or daily activity will appear here when available.</span></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Monthly Breakdown -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100 premium-reveal dashboard-live-card" id="monthlyBreakdownCard" style="--reveal-delay: 0.17s;">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap monthly-chart-heading">
                        <span class="monthly-chart-icon" aria-hidden="true"><i class="bi bi-calendar3"></i></span>
                        <h5 class="mb-0 fw-bold dashboard-chart-title">Monthly Breakdown (<?= esc($year) ?>)</h5>
                        <span class="nature-live-badge monthly-live-badge" id="monthlyLiveBadge" title="Auto-refreshes every 30 seconds">
                            <span class="nature-live-dot"></span> LIVE
                        </span>
                        <span class="chart-month-hint d-none d-sm-inline-flex" title="Click any month to inspect its weekly trend">
                            <i class="bi bi-cursor" aria-hidden="true"></i>
                            <span>Click month</span>
                            <button type="button" class="chart-hint-dismiss" aria-label="Dismiss month chart hint"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                        </span>
                    </div>
                </div>
                <div class="card-body monthly-chart-body">
                    <div class="monthly-chart-legend" id="monthlyChartLegend" role="group" aria-label="Show or hide monthly chart series">
                        <button type="button" class="monthly-legend-item" data-monthly-series="0" aria-pressed="true" aria-controls="monthlyChart">
                            <span class="monthly-legend-swatch is-issued" aria-hidden="true"></span>
                            <span>Total Issued</span>
                        </button>
                        <button type="button" class="monthly-legend-item" data-monthly-series="1" aria-pressed="true" aria-controls="monthlyChart">
                            <span class="monthly-legend-swatch is-paid" aria-hidden="true"></span>
                            <span>Paid</span>
                        </button>
                        <button type="button" class="monthly-legend-item" data-monthly-series="2" aria-pressed="true" aria-controls="monthlyChart">
                            <span class="monthly-legend-swatch is-pending" aria-hidden="true"></span>
                            <span>Pending</span>
                        </button>
                    </div>
                    <div class="dashboard-chart-shell" data-dashboard-chart-shell="monthly">
                        <canvas id="monthlyChart" role="img" aria-label="Monthly citation, paid and pending totals"></canvas>
                        <span class="chart-live-pulse" data-chart-live-pulse="monthly" aria-hidden="true"><span class="chart-live-pulse-core"></span></span>
                        <div class="chart-skeleton" aria-hidden="true"><div class="chart-skeleton-bars"><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span></div><div class="chart-skeleton-line"></div></div>
                        <div class="chart-empty-state" role="status"><i class="bi bi-calendar-x"></i><strong>No monthly data yet</strong><span>Monthly activity will appear here when available.</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics Charts Row 2: Nature of Violation and Status/Roles -->
    <div class="row g-4 mb-4">
        <!-- Nature of Violation (Real-Time) -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100 premium-reveal dashboard-live-card" id="natureViolationCard" style="--reveal-delay: 0.19s;">

                <!-- ── Card Header ── -->
                <div class="card-header bg-white py-3 border-bottom-0">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-diagram-3 fs-5 text-info section-icon"></i>
                            <h5 class="mb-0 fw-bold">Nature of Violation</h5>
                            <!-- Live Pulse -->
                            <span class="nature-live-badge" id="natureLiveBadge" title="Auto-refreshes every 30 seconds">
                                <span class="nature-live-dot"></span> LIVE
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <!-- Mode Toggle -->
                            <div class="btn-group btn-group-sm shadow-sm" role="group">
                                <button type="button" class="btn btn-outline-primary active" id="btnNatureCount" title="View by incident count">
                                    <i class="bi bi-hash"></i> Incidents
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="btnNatureRevenue" title="View by revenue">
                                    <i class="bi bi-cash"></i> Revenue (₱)
                                </button>
                            </div>
                            <!-- Manual Refresh -->
                            <button class="btn btn-sm btn-light border shadow-sm" id="btnNatureRefresh" title="Refresh now" aria-label="Refresh violation chart">
                                <i class="bi bi-arrow-clockwise" id="natureRefreshIcon" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- ── KPI Summary Strip ── -->
                    <div class="d-flex gap-2 mt-3 flex-wrap" id="natureKpiStrip"></div>

                    <!-- ── Search Bar ── -->
                    <div class="mt-2 position-relative">
                        <i class="bi bi-search position-absolute" style="left:10px; top:50%; transform:translateY(-50%); color:var(--text-subtle, #5c6b80); font-size:0.8rem;"></i>
                        <input type="search" id="natureSearchInput" name="search"
                            class="form-control form-control-sm ps-4 border-0 bg-light rounded-pill"
                            placeholder="Search violation type…"
                            aria-label="Search violation types"
                            autocomplete="off"
                            style="font-size:0.82rem;">
                    </div>

                    <!-- ── Last Updated ── -->
                    <div class="mt-1 text-end" style="font-size:0.72rem; color:var(--text-subtle, #5c6b80);">
                        <i class="bi bi-clock me-1"></i>
                        Last updated: <span id="natureLastUpdated">—</span>
                        &nbsp;·&nbsp; <span id="natureRecordCount">0</span> violation type(s)
                        &nbsp;·&nbsp; CY <?= esc($summary['report_year'] ?? $year) ?>
                    </div>
                </div>

                <!-- ── Spike Alert Banner (hidden by default) ── -->
                <div id="natureSpikeAlert" class="nature-spike-alert d-none mx-3 mb-0">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <span id="natureSpikeMsg">A spike was detected!</span>
                </div>

                <!-- ── Chart Body ── -->
                <div class="card-body pt-2">
                    <div class="row align-items-start g-3">
                        <!-- Bar Chart -->
                        <div class="col-md-7">
                            <div class="dashboard-chart-shell" data-dashboard-chart-shell="nature-bar" style="height:340px">
                                <canvas id="natureBarChart" role="img" aria-label="Violation types by incident count"></canvas>
                                <div class="chart-skeleton" aria-hidden="true"><div class="chart-skeleton-bars"><span></span><span></span><span></span><span></span><span></span><span></span></div><div class="chart-skeleton-line"></div></div>
                                <div class="chart-empty-state" role="status"><i class="bi bi-clipboard2-check"></i><strong>No violation data yet</strong><span>Records will appear when citations are available.</span></div>
                            </div>
                        </div>
                        <!-- Doughnut + Scrollable Legend -->
                        <div class="col-md-5">
                            <div class="d-flex flex-column align-items-center gap-2">
                                <div class="dashboard-chart-shell" data-dashboard-chart-shell="nature-doughnut" style="width:200px;height:200px">
                                    <canvas id="natureDoughnutChart" role="img" aria-label="Violation type distribution"></canvas>
                                    <div class="chart-skeleton" aria-hidden="true"><div class="chart-skeleton-bars"><span></span><span></span><span></span><span></span><span></span></div></div>
                                    <div class="chart-empty-state" role="status"><strong>No data</strong></div>
                                </div>
                                <!-- Scrollable Legend (top eight, same as the charts) -->
                                <div class="nature-legend-scroll w-100" id="natureLegendContainer"></div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Status and Role Combined Column -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100 premium-reveal dashboard-live-card" id="violatorStatusCard" style="--reveal-delay: 0.21s;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold" id="rightChartTitle">
                        <i class="bi bi-pie-chart me-2 text-success section-icon"></i>Violator Status (<?= esc((string) $year) ?>)
                    </h5>
                    <div class="btn-group btn-group-sm shadow-sm" role="group">
                        <button type="button" class="btn btn-outline-success active" id="btnStatus" title="Show Violator Status">
                            <i class="bi bi-check-circle"></i> Status
                        </button>
                        <button type="button" class="btn btn-outline-success" id="btnRole" title="Show Users by Role">
                            <i class="bi bi-people"></i> Roles
                        </button>
                    </div>
                </div>
                <div class="card-body d-flex flex-column align-items-center justify-content-center">
                    <div class="dashboard-chart-shell" data-dashboard-chart-shell="secondary" style="width:100%;max-width:250px;height:250px">
                        <canvas id="secondaryAnalyticsChart" role="img" aria-label="Violator status distribution"></canvas>
                        <div class="chart-skeleton" aria-hidden="true"><div class="chart-skeleton-bars"><span></span><span></span><span></span><span></span><span></span></div></div>
                        <div class="chart-empty-state" role="status"><i class="bi bi-pie-chart"></i><strong>No chart data yet</strong></div>
                    </div>
                    <div class="secondary-breakdown w-100 mt-3" id="secondaryBreakdown" aria-label="Breakdown totals"></div>
                </div>
            </div>
        </div>
    </div>
    </div>
    </div> <!-- End Collapsible Analytics Inner & Wrapper -->

<!-- Top Rankings Modal -->
<style>
    #topRankingsModal {
        --dash-modal-surface: #ffffff;
        --dash-modal-panel: #f8fafc;
        --dash-modal-text: #0f172a;
        --dash-modal-muted: #64748b;
        --dash-modal-border: #e2e8f0;
        --dash-modal-hover: #f1f5f9;
        --dash-modal-amber-start: #d97706;
        --dash-modal-amber-end: #b45309;
        --dash-modal-amber-bg: #fef3c7;
        --dash-modal-amber-text: #92400e;
        --dash-modal-red-bg: #fee2e2;
        --dash-modal-red-text: #b91c1c;
    }

    :root[data-theme="dark"] #topRankingsModal {
        --dash-modal-surface: #111827;
        --dash-modal-panel: #1f2937;
        --dash-modal-text: #f8fafc;
        --dash-modal-muted: #cbd5e1;
        --dash-modal-border: #374151;
        --dash-modal-hover: #273449;
        --dash-modal-amber-bg: #422006;
        --dash-modal-amber-text: #fcd34d;
        --dash-modal-red-bg: #450a0a;
        --dash-modal-red-text: #fca5a5;
    }

    /* One compact panel: the people and the offenses side by side on a wide
       screen, stacked on a phone. Rows are links, so a name is one tap away
       from its record and a violation one tap from its citations. */
    #topRankingsModal .modal-content {
        border-radius: 18px;
        overflow: hidden;
        color: var(--dash-modal-text);
        background: var(--dash-modal-surface);
        opacity: 1;
    }
    #topRankingsModal .trk-head {
        display: flex; align-items: center; gap: 0.7rem;
        padding: 0.85rem 1.1rem;
        background: linear-gradient(135deg, var(--dash-modal-amber-start) 0%, var(--dash-modal-amber-end) 100%);
        color: #fff;
    }
    #topRankingsModal .trk-head-icon {
        width: 34px; height: 34px; border-radius: 11px; flex: none;
        display: inline-flex; align-items: center; justify-content: center;
        background: rgba(255, 255, 255, 0.22); font-size: 0.95rem;
    }
    #topRankingsModal .trk-title { font-size: 1rem; font-weight: 800; line-height: 1.15; margin: 0; }
    #topRankingsModal .trk-sub { font-size: 0.7rem; opacity: 0.85; }
    #topRankingsModal .trk-switch {
        display: flex; gap: 0.4rem; padding: 0.55rem 0.9rem;
        background: var(--dash-modal-panel); border-bottom: 1px solid var(--dash-modal-border);
    }
    #topRankingsModal .trk-tab {
        flex: 1 1 0; display: inline-flex; align-items: center; justify-content: center;
        gap: 0.4rem; padding: 0.42rem 0.6rem;
        border: 1px solid var(--dash-modal-border); border-radius: 9px;
        background: var(--dash-modal-surface); color: var(--dash-modal-muted);
        font-size: 0.73rem; font-weight: 700; line-height: 1.2;
        transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    #topRankingsModal .trk-tab.is-active {
        background: var(--dash-modal-amber-bg); border-color: var(--dash-modal-amber-start); color: var(--dash-modal-amber-text);
    }
    #topRankingsModal .trk-tab[data-trk-tab="violations"].is-active {
        background: var(--dash-modal-red-bg); border-color: var(--dash-modal-red-text); color: var(--dash-modal-red-text);
    }
    #topRankingsModal .trk-pane { display: none; }
    #topRankingsModal .trk-pane.is-active { display: block; }
    #topRankingsModal .trk-col-head {
        display: flex; align-items: center; gap: 0.4rem;
        padding: 0.5rem 1rem; background: var(--dash-modal-panel);
        border-bottom: 1px solid var(--dash-modal-border);
        font-size: 0.66rem; font-weight: 800; letter-spacing: 0.05em;
        text-transform: uppercase; color: var(--dash-modal-muted);
    }
    #topRankingsModal .trk-list { padding: 0.3rem 0.5rem 0.6rem; }
    #topRankingsModal .trk-row {
        display: flex; align-items: center; gap: 0.55rem;
        padding: 0.4rem 0.5rem; border-radius: 10px;
        text-decoration: none; color: inherit;
        transition: background 0.15s ease;
    }
    #topRankingsModal .trk-row:hover,
    #topRankingsModal .trk-row:focus-visible { background: var(--dash-modal-hover); outline: none; }
    #topRankingsModal .trk-rank {
        width: 26px; flex: none; text-align: center;
        font-size: 0.8rem; font-weight: 800; color: var(--dash-modal-muted);
    }
    #topRankingsModal .trk-main { min-width: 0; flex: 1 1 auto; }
    #topRankingsModal .trk-name {
        display: block; font-size: 0.84rem; font-weight: 700; color: var(--dash-modal-text);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    #topRankingsModal .trk-note {
        display: flex; align-items: center; gap: 0.3rem;
        font-size: 0.68rem; color: var(--dash-modal-muted);
    }
    #topRankingsModal .trk-plate {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.64rem; font-weight: 700; color: var(--dash-modal-muted);
        background: var(--dash-modal-panel); border: 1px solid var(--dash-modal-border);
        border-radius: 6px; padding: 0 0.3rem;
    }
    #topRankingsModal .trk-bar {
        display: block; height: 3px; margin-top: 0.25rem;
        border-radius: 2px; background: var(--dash-modal-panel); overflow: hidden;
    }
    #topRankingsModal .trk-bar > span { display: block; height: 100%; border-radius: 2px; }
    #topRankingsModal .trk-figure {
        flex: none; font-size: 0.72rem; font-weight: 800;
        border-radius: 999px; padding: 0.08rem 0.45rem;
        background: var(--dash-modal-amber-bg); color: var(--dash-modal-amber-text);
    }
    #topRankingsModal .trk-figure--vio { background: var(--dash-modal-red-bg); color: var(--dash-modal-red-text); }
    #topRankingsModal .trk-empty { padding: 1.1rem 1rem; text-align: center; font-size: 0.78rem; color: var(--dash-modal-muted); }
</style>
<div class="modal fade" id="topRankingsModal" tabindex="-1" aria-labelledby="topRankingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="trk-head">
                <span class="trk-head-icon"><i class="bi bi-trophy-fill"></i></span>
                <div class="me-auto">
                    <h5 class="trk-title" id="topRankingsModalLabel">Top Rankings</h5>
                    <div class="trk-sub">Who is cited most often, and for what</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="trk-switch" role="tablist" aria-label="Ranking view">
                <button type="button" class="trk-tab is-active" data-trk-tab="violations" role="tab"
                        aria-selected="true" aria-controls="trkPaneViolations">
                    <i class="bi bi-exclamation-triangle-fill"></i> Most Violations Committed
                </button>
                <button type="button" class="trk-tab" data-trk-tab="violators" role="tab"
                        aria-selected="false" aria-controls="trkPaneViolators">
                    <i class="bi bi-person-lines-fill"></i> Top Apprehended Drivers
                </button>
            </div>

            <div class="trk-body">

                <!-- Leaderboard: one row per top apprehended driver (repeat offenders). -->
                <div class="trk-pane" id="trkPaneViolators" role="tabpanel">
                    <div class="trk-col-head">
                        <i class="bi bi-person-lines-fill text-warning"></i>
                        <span>Top Apprehended Drivers &middot; CY <?= esc((string) $year) ?></span>
                        <span class="ms-auto text-lowercase fw-semibold" style="letter-spacing:0;">sanction</span>
                    </div>
                    <?php $maxModalV = !empty($top_violators_list) ? (int) $top_violators_list[0]['total_violations'] : 1; ?>
                    <div class="trk-list">
                        <?php if (empty($top_violators_list)): ?>
                            <div class="trk-empty"><i class="bi bi-person-slash d-block fs-4 mb-1 opacity-50"></i>No repeat offenders yet (minimum 3 sanctions in <?= esc((string) $year) ?>).</div>
                        <?php else: ?>
                            <?php $r = 1; $medals = ['🥇', '🥈', '🥉']; foreach ($top_violators_list as $vl):
                                $p             = $maxModalV > 0 ? round(($vl['total_violations'] / $maxModalV) * 100) : 0;
                                $rl            = $r <= 3 ? $medals[$r - 1] : $r;
                                $profileUrl    = base_url('penalties/violator/' . (int) $vl['violator_id']);
                                $violatorName  = trim((string) ($vl['driver_name'] ?? '')) ?: 'Unknown Violator';
                                $violatorPlate = trim((string) ($vl['license_plate'] ?? ''));
                                $hasPlate      = $violatorPlate !== '' && ! \App\Libraries\ViolatorIdentity::isPlaceholder($violatorPlate);
                            ?>
                            <a class="trk-row" href="<?= $profileUrl ?>" title="Open <?= esc($violatorName, 'attr') ?>'s profile">
                                <span class="trk-rank"><?= $rl ?></span>
                                <span class="trk-main">
                                    <span class="trk-name"><?= esc($violatorName) ?></span>
                                    <?php if ($hasPlate): ?>
                                        <span class="trk-note"><span class="trk-plate"><?= esc(strtoupper($violatorPlate)) ?></span></span>
                                    <?php endif; ?>
                                    <span class="trk-bar"><span style="width:<?= $p ?>%; background:var(--dash-modal-amber-start);"></span></span>
                                </span>
                                <span class="trk-figure"><?= number_format((int) $vl['total_violations']) ?></span>
                            </a>
                            <?php $r++; endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- What those citations were for, ranked the same way. -->
                <div class="trk-pane is-active" id="trkPaneViolations" role="tabpanel">
                    <div class="trk-col-head">
                        <i class="bi bi-exclamation-triangle-fill text-danger"></i>
                        <span>Most Violations Committed &middot; CY <?= esc((string) $year) ?></span>
                        <span class="ms-auto text-lowercase fw-semibold" style="letter-spacing:0;">cases</span>
                    </div>
                    <?php $maxModalVio = !empty($top_violations_list) ? (int) $top_violations_list[0]['total_count'] : 1; ?>
                    <div class="trk-list">
                        <?php if (empty($top_violations_list)): ?>
                            <div class="trk-empty"><i class="bi bi-slash-circle d-block fs-4 mb-1 opacity-50"></i>No records yet.</div>
                        <?php else: ?>
                            <?php $r = 1; $medals = ['🥇', '🥈', '🥉']; foreach ($top_violations_list as $vio):
                                $p  = $maxModalVio > 0 ? round(($vio['total_count'] / $maxModalVio) * 100) : 0;
                                $rl = $r <= 3 ? $medals[$r - 1] : $r;
                            ?>
                            <a class="trk-row" href="<?= base_url('penalties/search?q=' . urlencode($vio['violation_type'])) ?>"
                               title="Find every citation for <?= esc($vio['violation_type'], 'attr') ?>">
                                <span class="trk-rank"><?= $rl ?></span>
                                <span class="trk-main">
                                    <span class="trk-name"><?= esc($vio['violation_type']) ?></span>
                                    <span class="trk-bar"><span style="width:<?= $p ?>%; background:var(--dash-chart-red);"></span></span>
                                </span>
                                <span class="trk-figure trk-figure--vio"><?= number_format((int) $vio['total_count']) ?></span>
                            </a>
                            <?php $r++; endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
<script>
    // The modal answers one question at a time: pick violators or violations
    // and that list appears, with no page load and no stacked scrolling.
    (function () {
        const modal = document.getElementById('topRankingsModal');
        if (!modal) return;

        const tabs  = Array.from(modal.querySelectorAll('.trk-tab'));
        const panes = Array.from(modal.querySelectorAll('.trk-pane'));

        modal.addEventListener('show.bs.modal', function (event) {
            const requestedTab = event.relatedTarget?.dataset.rankingsTab;
            const selectedTab = tabs.find(tab => tab.dataset.trkTab === requestedTab) || tabs[0];
            if (selectedTab && !selectedTab.classList.contains('is-active')) selectedTab.click();
        });

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                tabs.forEach(function (other) {
                    const on = other === tab;
                    other.classList.toggle('is-active', on);
                    other.setAttribute('aria-selected', on ? 'true' : 'false');
                });

                const wanted = 'trkPane' + (tab.dataset.trkTab || '').charAt(0).toUpperCase() + (tab.dataset.trkTab || '').slice(1);
                panes.forEach(function (pane) {
                    pane.classList.toggle('is-active', pane.id === wanted);
                });
            });
        });
    })();
</script>
<!-- End Top Rankings Modal -->

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('js/kpi-cards.js') ?>?v=<?= filemtime(FCPATH . 'js/kpi-cards.js') ?>" data-app-nav-once></script>
<script src="<?= base_url('vendor/chart.js/chart.umd.min.js') ?>" data-app-nav-once></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // The external KPI script is loaded once, but its delegated listeners
        // are page-scoped and are removed on every in-place swap. Re-arm them
        // as soon as the incoming dashboard controls exist.
        if (window.AppKpiCards && typeof window.AppKpiCards.init === 'function') {
            window.AppKpiCards.init();
        }

        // Initialize Bootstrap Tooltips
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el) {
            new bootstrap.Tooltip(el);
        });
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Several sections listen for a tab returning to the foreground. Without
        // a shared guard they all fired together, and on PHP's single-threaded
        // server those requests queued in front of the next sidebar click.
        let lastFocusRefresh = 0;
        const refreshOnFocus = (fn) => {
            const now = Date.now();
            if (now - lastFocusRefresh < 1500) return;
            lastFocusRefresh = now;
            fn();
        };

        // === Live Clock ===
        function updateClock() {
            const now = new Date();
            const opts = { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
            const el = document.getElementById('clockText');
            if (el) el.textContent = now.toLocaleString('en-PH', opts);
        }
        updateClock();
        const clockTimer = setInterval(updateClock, 1000);

        // === KPI numbers: a quick run-up on every dashboard load ===
        // PHP already renders the final figures into the markup, so the page
        // never waits on this: the rAF loop only swaps text after first paint.
        // Tabular figures keep digit widths identical, so nothing reflows or
        // scatters when a sidebar link brings the admin back here.
        const kpiEls = document.querySelectorAll('.kpi-countup');
        const runKpiCountUp = !prefersReducedMotion;

        if (!runKpiCountUp) {
            // Use the identical formatter so the settled value matches exactly
            // what the animation would have finished on.
            kpiEls.forEach(el => {
                const target   = parseFloat(el.dataset.target) || 0;
                const prefix   = el.dataset.prefix  || '';
                const suffix   = el.dataset.suffix  || '';
                const decimals = parseInt(el.dataset.decimals || '0', 10);
                el.textContent = prefix + (decimals > 0
                    ? target.toLocaleString('en-PH', { minimumFractionDigits: decimals, maximumFractionDigits: decimals })
                    : Math.round(target).toLocaleString('en-PH')) + suffix;
            });
        } else {
            const countUp = el => {
                const target    = parseFloat(el.dataset.target) || 0;
                const prefix    = el.dataset.prefix  || '';
                const suffix    = el.dataset.suffix  || '';
                const decimals  = parseInt(el.dataset.decimals || '0', 10);
                // Short enough to read as a single settle, not a loading delay.
                const duration  = Math.min(Number.parseInt(el.dataset.duration || '220', 10) || 220, 220);
                const format = value => prefix + (decimals > 0
                    ? value.toLocaleString('en-PH', { minimumFractionDigits: decimals, maximumFractionDigits: decimals })
                    : Math.round(value).toLocaleString('en-PH')) + suffix;
                const startedAt = performance.now();
                const tick = now => {
                    const progress = Math.min((now - startedAt) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = format(target * eased);
                    if (progress < 1) window.requestAnimationFrame(tick);
                    else el.textContent = format(target);
                };
                window.requestAnimationFrame(tick);
            };

            // Trigger count-up when visible
            const kpiObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        countUp(entry.target);
                        kpiObserver.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.3 });

            kpiEls.forEach(el => kpiObserver.observe(el));
        }

        // No card entrance animation here on purpose. A staggered opacity/translate
        // reveal used to be captured mid-flight by navigation and left the KPI
        // figures scattered. The cards are painted final from the first frame.

        // Shared Chart Settings
        const getCssToken = token => getComputedStyle(document.documentElement).getPropertyValue(token).trim();
        const reduceChartMotion = prefersReducedMotion;
        const chartTextColor = getCssToken('--dash-muted');
        const chartGridColor = getCssToken('--dash-chart-grid');
        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.font.size = 13;
        Chart.defaults.color = chartTextColor;
        Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(15, 23, 42, 0.92)';
        Chart.defaults.plugins.tooltip.padding = 10;
        Chart.defaults.plugins.tooltip.cornerRadius = 8;

        /* ── Local Chart.js plugins (no extra library) ─────────────────
           Both are called during the render pass, use canvas text only, and
           read their content from options.plugins — so switching Incidents /
           Revenue or Status / Roles needs no extra redraw logic. */
        const dashCenterLabelPlugin = {
            id: 'dashCenterLabel',
            afterDatasetsDraw(chart, _args, opts) {
                if (!opts || !opts.enabled) return;
                const slice = chart.getDatasetMeta(0)?.data?.[0];
                if (!slice) return;
                const ctx = chart.ctx;
                ctx.save();
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = getCssToken('--dash-text');
                // Currency totals (₱37,500.00) need a smaller size than a
                // plain count so the label always fits inside the hole.
                const value = opts.value || '';
                ctx.font = `800 ${value.length > 8 ? 19 : 24}px Inter, sans-serif`;
                ctx.fillText(value, slice.x, slice.y - 10);
                // A short hairline separates the headline figure from its
                // caption, so "61 / INCIDENTS" reads as one tidy unit.
                const ruleW = Math.min(20, Math.max(10, ctx.measureText(value).width * 0.6));
                ctx.strokeStyle = 'rgba(148, 163, 184, 0.42)';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(slice.x - ruleW / 2, slice.y + 4);
                ctx.lineTo(slice.x + ruleW / 2, slice.y + 4);
                ctx.stroke();
                ctx.fillStyle = opts.captionColor || chartTextColor;
                ctx.font = '700 10px Inter, sans-serif';
                ctx.fillText(opts.caption || '', slice.x, slice.y + 17);
                ctx.restore();
            }
        };

        const dashBarValuesPlugin = {
            id: 'dashBarValues',
            afterDatasetsDraw(chart) {
                const meta = chart.getDatasetMeta(0);
                if (!meta) return;
                const ctx = chart.ctx;
                const strong = getCssToken('--dash-text');
                ctx.save();
                ctx.textBaseline = 'middle';
                ctx.font = '600 11px Inter, sans-serif';
                meta.data.forEach((bar, i) => {
                    const label = natureFmt(chart.data.datasets[0].data[i], natureMode);
                    const width = ctx.measureText(label).width;
                    // Draw outside the bar when there is room; otherwise place
                    // it inside in white so it never runs off the chart area.
                    if (bar.x + 7 + width <= chart.chartArea.right) {
                        ctx.textAlign = 'left';
                        ctx.fillStyle = strong;
                        ctx.fillText(label, bar.x + 7, bar.y);
                    } else {
                        ctx.textAlign = 'right';
                        ctx.fillStyle = '#ffffff';
                        ctx.fillText(label, bar.x - 7, bar.y);
                    }
                });
                ctx.restore();
            }
        };

        /* The trend data is mostly zeros with a few sharp spikes, so labelling
           every point would be noise. This draws one small pill on the peak of
           each configured dataset — the headline number at a glance. */
        const dashPeakLabelPlugin = {
            id: 'dashPeakLabel',
            afterDatasetsDraw(chart, _args, opts) {
                if (!opts || !opts.enabled) return;
                const ctx = chart.ctx;
                // Pills drawn during this pass, used only to keep the two
                // callouts from overlapping each other.
                const placedPills = [];
                (opts.datasets || [0]).forEach(entry => {
                    const di = typeof entry === 'number' ? entry : entry.index;
                    const offsetX = entry && typeof entry === 'object' ? Number(entry.offsetX) || 0 : 0;
                    const offsetY = entry && typeof entry === 'object' ? Number(entry.offsetY) || 0 : 0;
                    // A legend-hidden series should not leave its peak callout
                    // floating over the chart.
                    if (!chart.isDatasetVisible(di)) return;

                    const meta = chart.getDatasetMeta(di);
                    const values = chart.data.datasets[di]?.data || [];
                    if (!meta || !values.length) return;
                    let maxIdx = -1, maxVal = 0;
                    values.forEach((v, i) => {
                        const n = Number(v) || 0;
                        if (n > maxVal) { maxVal = n; maxIdx = i; }
                    });
                    if (maxIdx < 0 || !meta.data[maxIdx]) return;
                    const point = meta.data[maxIdx];
                    const ds = chart.data.datasets[di];
                    const color = ds.borderColor || ds.backgroundColor || getCssToken('--dash-text');
                    const text = opts.formatter
                        ? opts.formatter(maxVal, maxIdx, di)
                        : String(maxVal);

                    ctx.save();

                    // Optional dashed guide from the peak down to the month axis.
                    if (opts.guide && chart.chartArea) {
                        ctx.beginPath();
                        ctx.setLineDash([3, 4]);
                        ctx.lineWidth = 1;
                        ctx.strokeStyle = natureRgba(color, 0.55);
                        ctx.moveTo(point.x, point.y + 5);
                        ctx.lineTo(point.x, chart.chartArea.bottom);
                        ctx.stroke();
                        ctx.setLineDash([]);
                    }

                    ctx.font = '700 11px Inter, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';

                    const width = ctx.measureText(text).width + 16;
                    // Only the Weekly Trend asks for float. Its own rAF loop
                    // redraws the pill, so no other chart is touched.
                    const st = chart.$weeklyMotion;
                    const floatY = opts.float && st && st.running && !st.entered
                        && (!st.motionQuery || !st.motionQuery.matches)
                        ? Math.sin((performance.now() - st.startAt) / 420 + maxIdx * 0.7) * 3
                        : 0;
                    const x = point.x + offsetX, y = point.y - 10 + offsetY + floatY;
                    // Keep the callout inside the plot on narrow cards; the
                    // guide line still points at the real peak x.
                    const area = chart.chartArea;
                    const half = width / 2;
                    const labelX = area
                        ? Math.max(area.left + half, Math.min(x, area.right - half))
                        : x;
                    const pillX = labelX - half;
                    const pillH = 18;
                    // Anchor the pill directly above its own peak. If two
                    // peaks share the same column, stack the second pill
                    // upward instead of sliding it sideways, so every badge
                    // stays aligned with the bar or line it belongs to.
                    let pillY = y - 17;
                    let stacks = 0;
                    while (stacks < 3) {
                        const hits = placedPills.filter(p =>
                            labelX + half > p.left && labelX - half < p.right &&
                            pillY + pillH > p.top && pillY < p.bottom
                        );
                        if (!hits.length) break;
                        // Lift just enough to clear the highest pill it hits,
                        // keeping the badge as close to its peak as possible.
                        const nextTop = Math.min(...hits.map(p => p.top)) - 4 - pillH;
                        if (nextTop < 2) break;
                        pillY = nextTop;
                        stacks++;
                    }
                    placedPills.push({
                        left: labelX - half,
                        right: labelX + half,
                        top: pillY,
                        bottom: pillY + pillH
                    });

                    // A surface-coloured pill keeps the peak readable over the
                    // filled area; monthly adds a thin ring in the series hue.
                    ctx.fillStyle = natureRgba(getCssToken('--dash-surface'), 0.96);
                    ctx.shadowColor = natureRgba(color, 0.22);
                    ctx.shadowBlur = 8;
                    ctx.shadowOffsetY = 3;
                    ctx.beginPath();
                    if (ctx.roundRect) ctx.roundRect(pillX, pillY, width, pillH, 9);
                    else ctx.rect(pillX, pillY, width, pillH);
                    ctx.fill();
                    ctx.shadowColor = 'transparent';
                    ctx.shadowBlur = 0;
                    ctx.shadowOffsetY = 0;

                    if (opts.pillBorder) {
                        ctx.strokeStyle = color;
                        ctx.lineWidth = 1.25;
                        ctx.stroke();
                    }

                    ctx.fillStyle = color;
                    ctx.fillText(text, labelX, pillY + pillH - 3);
                    ctx.restore();
                });
            }
        };

        /* ── Live endpoint marker ───────────────────────────────────────────
           The canvas stays untouched: this only parks a DOM span on the
           latest point, so the CSS halo can beat independently of the chart
           render loop. It hides itself while a tooltip is open and whenever
           the dataset (or the whole chart) has nothing to show. */
        const chartLivePulsePlugin = {
            id: 'chartLivePulse',
            afterDatasetsDraw(chart, _args, opts) {
                if (!opts || !opts.enabled) return;
                const el = document.querySelector(`[data-chart-live-pulse="${opts.key}"]`);
                if (!el) return;

                const hide = () => el.classList.remove('is-visible');
                const meta = chart.getDatasetMeta(opts.datasetIndex);
                const values = chart.data.datasets[opts.datasetIndex]?.data || [];

                if (!meta || !meta.data.length || !chart.isDatasetVisible(opts.datasetIndex)) {
                    hide();
                    return;
                }

                let index = opts.index;
                if (index === 'last') {
                    index = meta.data.length - 1;
                } else if (index === 'lastActive') {
                    index = -1;
                    values.forEach((value, i) => {
                        if (Number(value) > 0) index = i;
                    });
                    if (index < 0) index = meta.data.length - 1;
                }
                index = Number(index);

                const point = meta.data[index];
                if (!point || !Number.isFinite(point.x) || !Number.isFinite(point.y)) {
                    hide();
                    return;
                }

                // Keep the marker alive while the user inspects another point;
                // only step aside when the tooltip is showing its own index.
                const active = chart.tooltip && chart.tooltip.getActiveElements
                    ? chart.tooltip.getActiveElements()
                    : [];
                if (active.some(item => item && item.index === index)) {
                    hide();
                    return;
                }

                if (opts.color) el.style.setProperty('--live-color', opts.color);
                const transform = `translate3d(${point.x}px, ${point.y}px, 0)`;
                if (el.style.transform !== transform) el.style.transform = transform;
                el.classList.add('is-visible');
            }
        };

        const gridOptions = {
            color: chartGridColor,
            drawBorder: false,
        };
        const markChartShell = (key, hasData) => {
            const shell = document.querySelector(`[data-dashboard-chart-shell="${key}"]`);
            if (!shell) return;
            shell.classList.add('is-loaded');
            shell.classList.toggle('is-empty', !hasData);
        };

        /* Chart.js keeps its tick limit from creation, so a card that starts
           wide crowds its axis after a resize. Re-fit from the canvas width
           on every resize — no window listener, no extra redraw loop. */
        const fitChartTicks = (chart, compactLimit, fullLimit) => {
            if (!chart || !chart.options || !chart.options.scales || !chart.options.scales.x) return;
            const width = chart.width || (chart.canvas && chart.canvas.clientWidth) || 0;
            const compact = width > 0 && width < 430;
            const ticks = chart.options.scales.x.ticks;
            ticks.autoSkip = true;
            ticks.maxTicksLimit = compact ? compactLimit : fullLimit;
            ticks.font.size = compact ? 10 : 12;
        };

        /* ── Alive motion helpers ────────────────────────────────────────────
           Motion is decorative and runs beside the data, never in front of
           it. Doughnuts/lines paint instantly; only bars grow for a short,
           fixed 420ms. The CSS line reveal / bar shine are replayed on a
           toggle but cleaned up on animationend — no timers, no blocked
           clicks, and reduced motion switches everything off. */
        const dashMotionOK = !prefersReducedMotion;
        const chartAnim = false; // instant paints for doughnuts and line charts
        const chartBarAnim = dashMotionOK ? { duration: 420, easing: 'easeOutQuart' } : false;

        const playChartEntrance = (key, kind) => {
            if (!dashMotionOK) return;
            const shell = document.querySelector(`[data-dashboard-chart-shell="${key}"]`);
            if (!shell) return;

            // One delegated cleanup per shell, no 1500ms timer.
            if (!shell.dataset.animListening) {
                shell.dataset.animListening = '1';
                shell.addEventListener('animationend', (ev) => {
                    if (ev.animationName === 'ui-dash-line-draw' || ev.animationName === 'ui-dash-shine') {
                        shell.classList.remove('is-line-draw', 'is-shining');
                    }
                });
            }

            shell.classList.remove('is-line-draw', 'is-shining');
            window.requestAnimationFrame(() => {
                if (kind === 'line' || kind === 'bar-line') shell.classList.add('is-line-draw');
                if (kind === 'bar' || kind === 'bar-line') shell.classList.add('is-shining');
            });
        };

        /* Bars keep their own colour but borrow a soft halo while they grow. */
        const dashBarGlowPlugin = {
            id: 'dashBarGlow',
            beforeDatasetDraw(chart, args) {
                const ds = chart.data.datasets[args.index];
                if ((ds.type || chart.config.type) !== 'bar') return;
                chart.ctx.save();
                chart.$dashGlowSaved = true;
                chart.ctx.shadowColor = getCssToken('--ui-dash-bar-glow') || 'rgba(37, 99, 235, 0.55)';
                chart.ctx.shadowBlur = 14;
            },
            afterDatasetDraw(chart) {
                if (!chart.$dashGlowSaved) return;
                chart.ctx.restore();
                chart.$dashGlowSaved = false;
            }
        };

        /* ── Weekly Trend motion ───────────────────────────────────────────
           One self-contained canvas plugin for this card only. Bars rise in
           a tight stagger while the line uncovers left-to-right, both on a
           quartic ease so the delivery settles softly. The loop paints at
           display refresh rate and stops as soon as the reveal is done.
           Peak pills drift only during the reveal; reduced motion opts out. */
        const WEEKLY_MOTION = {
            BAR_GROW_MS: 780,
            BAR_STAGGER_MS: 40,
            LINE_DRAW_MS: 1200,
            FRAME_MS: 16
        };
        const weeklyClamp = (p) => Math.max(0, Math.min(1, p));
        const weeklyEaseOut = (p) => 1 - Math.pow(1 - weeklyClamp(p), 4);
        const weeklyEaseInOut = (p) => {
            const t = weeklyClamp(p);
            return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
        };

        const replayWeeklyMotion = (chart) => {
            const st = chart && chart.$weeklyMotion;
            if (!st || st.motionQuery.matches || document.hidden) return;
            if (!chart.isDatasetVisible(0) || !chart.isDatasetVisible(1)) return;
            if (st.frame) window.cancelAnimationFrame(st.frame);

            st.startAt = performance.now();
            st.lastPaint = 0;
            st.running = true;
            st.entered = false;
            const count = chart.data.datasets[1]?.data.length || 1;
            st.entranceMs = Math.max(
                WEEKLY_MOTION.LINE_DRAW_MS,
                (count - 1) * WEEKLY_MOTION.BAR_STAGGER_MS + WEEKLY_MOTION.BAR_GROW_MS
            ) + 80;

            const paint = (now) => {
                if (st.destroyed || document.hidden) {
                    st.frame = 0;
                    return;
                }
                const rect = chart.canvas && chart.canvas.getBoundingClientRect();
                const onScreen = !rect || (rect.bottom > 0 && rect.top < window.innerHeight);
                const elapsed = now - st.startAt;
                if (!st.entered && elapsed >= st.entranceMs) {
                    st.entered = true;
                    // The reveal is over; the canvas can now go idle.
                    st.running = false;
                    st.lastPaint = now;
                    chart.draw();
                    if (st.frame) window.cancelAnimationFrame(st.frame);
                    st.frame = 0;
                    return;
                }
                if (onScreen && now - st.lastPaint >= WEEKLY_MOTION.FRAME_MS) {
                    st.lastPaint = now;
                    chart.draw();
                }
                st.frame = window.requestAnimationFrame(paint);
            };
            st.tick = paint;
            st.frame = window.requestAnimationFrame(paint);
        };

        const weeklyTrendMotionPlugin = {
            id: 'weeklyTrendMotion',
            afterInit(chart) {
                const st = {
                    running: false,
                    startAt: 0,
                    entranceMs: 0,
                    entered: false,
                    frame: 0,
                    tick: null,
                    lastPaint: 0,
                    destroyed: false,
                    motionQuery: window.matchMedia('(prefers-reduced-motion: reduce)'),
                    replay: () => replayWeeklyMotion(chart)
                };
                chart.$weeklyMotion = st;

                st.onMotion = () => {
                    if (st.motionQuery.matches) {
                        if (st.frame) window.cancelAnimationFrame(st.frame);
                        st.frame = 0;
                        st.running = false;
                        chart.draw();
                    } else {
                        replayWeeklyMotion(chart);
                    }
                };
                if (st.motionQuery.addEventListener) {
                    st.motionQuery.addEventListener('change', st.onMotion);
                }

                st.onVisibility = () => {
                    if (document.hidden) {
                        if (st.frame) window.cancelAnimationFrame(st.frame);
                        st.frame = 0;
                    } else if (st.running && st.tick && !st.frame) {
                        st.frame = window.requestAnimationFrame(st.tick);
                    }
                };
                document.addEventListener('visibilitychange', st.onVisibility);
            },
            beforeDatasetDraw(chart, args) {
                const st = chart.$weeklyMotion;
                if (!st || !st.running || st.motionQuery.matches) return;
                const ds = chart.data.datasets[args.index];
                const meta = chart.getDatasetMeta(args.index);
                if (!ds || !meta) return;

                if ((ds.type || chart.config.type) === 'bar') {
                    st.barY = [];
                    const elapsed = performance.now() - st.startAt;
                    meta.data.forEach((bar, i) => {
                        if (!bar || bar.skip || bar.base == null || bar.y == null) return;
                        st.barY[i] = bar.y;
                        const p = weeklyEaseOut((elapsed - i * WEEKLY_MOTION.BAR_STAGGER_MS) / WEEKLY_MOTION.BAR_GROW_MS);
                        bar.y = bar.base - (bar.base - bar.y) * p;
                    });
                } else if (args.index === 1 && chart.chartArea) {
                    const area = chart.chartArea;
                    const p = weeklyEaseInOut((performance.now() - st.startAt) / WEEKLY_MOTION.LINE_DRAW_MS);
                    st.clipX = area.left + (area.right - area.left) * p;
                    const ctx = chart.ctx;
                    ctx.save();
                    ctx.beginPath();
                    ctx.rect(area.left, area.top - 40, st.clipX - area.left, area.bottom - area.top + 80);
                    ctx.clip();
                    st.clipped = true;

                }
            },
            afterDatasetDraw(chart, args) {
                const st = chart.$weeklyMotion;
                if (!st || !st.running) return;
                const ds = chart.data.datasets[args.index];
                if (!ds) return;
                if ((ds.type || chart.config.type) === 'bar' && st.barY) {
                    const meta = chart.getDatasetMeta(args.index);
                    if (meta) meta.data.forEach((bar, i) => {
                        if (st.barY[i] != null) {
                            bar.y = st.barY[i];
                            st.barY[i] = null;
                        }
                    });
                }
                if (st.clipped) {
                    chart.ctx.restore();
                    st.clipped = false;
                }
            },
            beforeDestroy(chart) {
                const st = chart.$weeklyMotion;
                if (!st) return;
                st.destroyed = true;
                if (st.frame) window.cancelAnimationFrame(st.frame);
                st.frame = 0;
                st.running = false;
                if (st.onVisibility) document.removeEventListener('visibilitychange', st.onVisibility);
                if (st.onMotion && st.motionQuery && st.motionQuery.removeEventListener) {
                    st.motionQuery.removeEventListener('change', st.onMotion);
                }
                chart.$weeklyMotion = null;
            }
        };

        /* ── Highlighted pattern dots for the green revenue line ─────────────
           Chart.js positions one DOM dot per data point. Every dot is a plain
           solid green circle — no pulse, no rings, no white rim and no canvas
           redraw loop. */
        const chartDotsPatternPlugin = {
            id: 'chartDotsPattern',
            afterDatasetsDraw(chart) {
                const host = chart.canvas && chart.canvas.parentElement
                    ? chart.canvas.parentElement.querySelector('[data-chart-dots-pattern]')
                    : null;
                if (! host) return;

                const meta = chart.isDatasetVisible(1) ? chart.getDatasetMeta(1) : null;
                const values = chart.data.datasets[1] && chart.data.datasets[1].data
                    ? chart.data.datasets[1].data
                    : [];
                const hasData = meta && meta.data.length && values.some(v => Number(v) > 0);

                if (! hasData) {
                    while (host.firstChild) host.removeChild(host.firstChild);
                    return;
                }

                while (host.children.length > meta.data.length) {
                    host.removeChild(host.lastElementChild);
                }
                while (host.children.length < meta.data.length) {
                    host.appendChild(document.createElement('span')).className = 'chart-dot-pattern';
                }

                meta.data.forEach((point, i) => {
                    const dot = host.children[i];
                    if (! point || ! Number.isFinite(point.x) || ! Number.isFinite(point.y)) {
                        dot.style.display = 'none';
                        return;
                    }
                    dot.style.display = '';
                    dot.style.left = point.x + 'px';
                    dot.style.top  = point.y + 'px';
                });
            },
            beforeDestroy(chart) {
                const host = chart.canvas && chart.canvas.parentElement
                    ? chart.canvas.parentElement.querySelector('[data-chart-dots-pattern]')
                    : null;
                if (host) while (host.firstChild) host.removeChild(host.firstChild);
            }
        };

        /* #rrggbb -> rgba(), used for the bar gradient stops. natureColorForIndex
           already hands back six-digit hex, so the conversion is cheap. */
        const natureRgba = (hex, alpha) => {
            const n = parseInt(String(hex).replace('#', ''), 16);
            return `rgba(${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255}, ${alpha})`;
        };

        /* A faint full-width "track" behind every bar turns the horizontal
           chart into a set of progress bars: the grey rail is the scale maximum,
           the coloured bar is the value. It makes small counts comparable at a
           glance without adding another label. */
        const natureBarTrackPlugin = {
            id: 'natureBarTrack',
            beforeDatasetsDraw(chart) {
                const meta = chart.getDatasetMeta(0);
                if (!meta || chart.config.type !== 'bar') return;
                const ctx = chart.ctx;
                const area = chart.chartArea;
                if (!area) return;
                ctx.save();
                ctx.fillStyle = getCssToken('--dash-chart-grid') || 'rgba(148, 163, 184, 0.18)';
                meta.data.forEach(bar => {
                    if (bar.y == null) return;
                    const h = Math.min(10, Math.max(4, bar.height || 8));
                    const y = bar.y - h / 2;
                    ctx.beginPath();
                    if (ctx.roundRect) ctx.roundRect(area.left, y, area.right - area.left, h, h / 2);
                    else ctx.rect(area.left, y, area.right - area.left, h);
                    ctx.fill();
                });
                ctx.restore();
            }
        };

        /* One reusable brush for the click pulse: it clips a soft white band
           to a single horizontal bar. There is no ambient cascade. */
        const NATURE_SHIMMER_PULSE_MS = 900;   // click feedback on one bar
        const NATURE_SHIMMER_FRAME_MS = 33;    // ~30fps is plenty for a soft light

        const paintBarShimmer = (ctx, bar, progress, band, peakAlpha) => {
            if (!bar || bar.skip || bar.height == null) return;
            const left = Math.min(bar.x, bar.base);
            const right = Math.max(bar.x, bar.base);
            const width = right - left;
            const height = bar.height;
            if (width < 2 || height <= 0) return;

            const top = bar.y - height / 2;
            const center = left - band + (width + band * 2) * progress;
            const gradient = ctx.createLinearGradient(center - band, 0, center + band, 0);
            gradient.addColorStop(0, 'rgba(255, 255, 255, 0)');
            gradient.addColorStop(0.38, `rgba(255, 255, 255, ${peakAlpha * 0.24})`);
            gradient.addColorStop(0.5, `rgba(255, 255, 255, ${peakAlpha})`);
            gradient.addColorStop(0.62, `rgba(255, 255, 255, ${peakAlpha * 0.24})`);
            gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');

            ctx.save();
            ctx.beginPath();
            if (ctx.roundRect) ctx.roundRect(left, top, width, height, Math.min(8, height / 2));
            else ctx.rect(left, top, width, height);
            ctx.clip();
            ctx.fillStyle = gradient;
            ctx.fillRect(left, top, width, height);
            ctx.restore();
        };

        /* Clicking a bar plays a short band of light across just that bar.
           Geometry is read from Chart.js on every frame, so the pulse follows
           resizes, breakpoints and the Incidents/Revenue toggle without
           hard-coded pixels. Nothing runs until the user clicks, and
           reduced-motion users keep still bars. */
        const natureBarShimmerPlugin = {
            id: 'natureBarShimmer',
            afterInit(chart) {
                if (!dashMotionOK) return;

                const state = {
                    visible: true,
                    destroyed: false,
                    observer: null,
                    motionQuery: null,
                    pulses: new Map(),
                    pulseFrame: 0,
                    pulseLastPaint: 0
                };
                chart.$natureShimmer = state;

                const pause = () => {
                    if (state.pulseFrame) cancelAnimationFrame(state.pulseFrame);
                    state.pulseFrame = 0;
                    state.pulses.clear();
                    // Repaint once so no half-finished streak is left frozen
                    // on the bars while the card is off-screen or paused.
                    if (!state.destroyed && chart.canvas) chart.draw();
                };

                /* A click pulses only the bar under the pointer. */
                const pulsePaint = (now) => {
                    if (state.destroyed || document.hidden || !state.visible) {
                        state.pulseFrame = 0;
                        return;
                    }
                    let active = false;
                    state.pulses.forEach((start, index) => {
                        if (now - start >= NATURE_SHIMMER_PULSE_MS) state.pulses.delete(index);
                        else active = true;
                    });
                    if (now - state.pulseLastPaint >= NATURE_SHIMMER_FRAME_MS) {
                        state.pulseLastPaint = now;
                        chart.draw();
                    }
                    if (active) {
                        state.pulseFrame = requestAnimationFrame(pulsePaint);
                    } else {
                        state.pulseFrame = 0;
                        chart.draw(); // wipe the last sliver of light
                    }
                };

                const pulse = (index) => {
                    if (state.destroyed || document.hidden || !state.visible) return;
                    if (state.motionQuery && state.motionQuery.matches) return;
                    state.pulses.set(index, performance.now());
                    if (!state.pulseFrame) {
                        state.pulseLastPaint = 0;
                        state.pulseFrame = requestAnimationFrame(pulsePaint);
                    }
                };
                state.pulse = pulse;

                if ('IntersectionObserver' in window) {
                    state.observer = new IntersectionObserver((entries) => {
                        state.visible = entries.some(entry => entry.isIntersecting);
                        if (!state.visible) pause();
                    }, { threshold: 0.05 });
                    state.observer.observe(chart.canvas);
                }

                state.onVisibility = () => {
                    if (document.hidden) pause();
                };
                document.addEventListener('visibilitychange', state.onVisibility);

                // Print should capture settled bars, never a light caught
                // halfway across them.
                state.onBeforePrint = pause;
                window.addEventListener('beforeprint', state.onBeforePrint);

                state.motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
                state.onMotion = () => {
                    if (state.motionQuery.matches) pause();
                };
                if (state.motionQuery.addEventListener) {
                    state.motionQuery.addEventListener('change', state.onMotion);
                }
            },
            afterDatasetsDraw(chart) {
                const meta = chart.getDatasetMeta(0);
                const area = chart.chartArea;
                if (!meta || !area || chart.config.type !== 'bar') return;

                const pulses = chart.$natureShimmer && chart.$natureShimmer.pulses;
                if (!pulses || pulses.size === 0) return;

                const ctx = chart.ctx;
                const band = Math.max(26, Math.min(96, area.width * 0.16));
                const now = performance.now();

                meta.data.forEach((bar, index) => {
                    const pulseStart = pulses.get(index);
                    if (pulseStart != null) {
                        const pulseProgress = Math.min(1, (now - pulseStart) / NATURE_SHIMMER_PULSE_MS);
                        paintBarShimmer(ctx, bar, pulseProgress, band, 0.7);
                    }
                });
            },
            beforeDestroy(chart) {
                const state = chart.$natureShimmer;
                if (!state) return;
                state.destroyed = true;
                if (state.pulseFrame) cancelAnimationFrame(state.pulseFrame);
                state.pulses.clear();
                if (state.observer) state.observer.disconnect();
                if (state.onVisibility) document.removeEventListener('visibilitychange', state.onVisibility);
                if (state.onBeforePrint) window.removeEventListener('beforeprint', state.onBeforePrint);
                if (state.motionQuery && state.onMotion && state.motionQuery.removeEventListener) {
                    state.motionQuery.removeEventListener('change', state.onMotion);
                }
                chart.$natureShimmer = null;
            }
        };

        /* Generated figures count up to the real value already in the markup. */
        const animateNumberText = (el) => {
            if (!dashMotionOK || !el || el.dataset.countAnimated === 'true') return;
            const finalText = el.textContent;
            const target = Number.parseFloat(el.dataset.uiCount);
            const match = finalText.match(/^([^\d-]*)(-?[\d,]+(?:\.\d+)?)(.*)$/);
            if (!Number.isFinite(target) || !match) return;
            const prefix = match[1];
            const suffix = match[3];
            const decimals = (match[2].split('.')[1] || '').length;
            const format = value => prefix + value.toLocaleString('en-PH', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            }) + suffix;
            el.dataset.countAnimated = 'true';
            const startedAt = performance.now();
            const duration = 220;
            const tick = now => {
                const progress = Math.min((now - startedAt) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = format(target * eased);
                if (progress < 1) window.requestAnimationFrame(tick);
                else el.textContent = finalText;
            };
            window.requestAnimationFrame(tick);
        };

        const animateNumbersIn = (root) => {
            if (!dashMotionOK || !root) return;
            root.querySelectorAll('[data-ui-count]').forEach(animateNumberText);
        };

        const flashLastUpdated = () => {
            if (!dashMotionOK) return;
            const el = document.getElementById('natureLastUpdated');
            if (!el) return;
            el.classList.remove('is-ticking');
            window.requestAnimationFrame(() => el.classList.add('is-ticking'));
            window.setTimeout(() => el.classList.remove('is-ticking'), 220);
        };

        const dashboardHighlightBand = {
            id: 'dashboardHighlightBand',
            beforeDatasetsDraw(chart) {
                const active = chart.tooltip && chart.tooltip.getActiveElements();
                if (!active || active.length === 0 || !chart.scales.x || chart.data.labels.length === 0) return;
                const index = active[0].index;
                const xScale = chart.scales.x;
                const center = xScale.getPixelForValue(index);
                const next = index < chart.data.labels.length - 1
                    ? Math.abs(xScale.getPixelForValue(index + 1) - center)
                    : 0;
                const previous = index > 0
                    ? Math.abs(center - xScale.getPixelForValue(index - 1))
                    : 0;
                const step = next || previous || chart.chartArea.right - chart.chartArea.left;
                const left = Math.max(chart.chartArea.left, center - step / 2);
                const right = Math.min(chart.chartArea.right, center + step / 2);
                chart.ctx.save();
                chart.ctx.fillStyle = getCssToken('--dash-highlight');
                chart.ctx.fillRect(
                    left,
                    chart.chartArea.top,
                    right - left,
                    chart.chartArea.bottom - chart.chartArea.top
                );
                chart.ctx.restore();
            }
        };

        // --- Trend Chart: one card, switchable between Weekly and Daily ---
        // Reassigned (not frozen) because the month dropdown loads another slice
        // from api/dashboard-trend and redraws this card in place.
        let weeklyData = <?= json_encode($weekly_trend) ?>;
        let weekLabels = weeklyData.map(w => w.label);
        let weekCounts = weeklyData.map(w => w.count);
        // Revenue means money actually collected, which is how the Revenue
        // Report counts it: pending fines are owed, not received.
        let weekRevenues = weeklyData.map(w => w.paid_revenue);

        let dailyData = <?= json_encode($daily_trend) ?>;
        let dailyLabels = dailyData.map(d => d.short_label);
        // Tickets, not offense rows: the Daily Report's month sheet counts one
        // apprehension per ticket, so the dashboard bars read the same number.
        let dailyCounts = dailyData.map(d => d.ticket_count ?? d.count);
        let dailyCollected = dailyData.map(d => d.paid_revenue);

        // Weekly view: bars are tickets issued, the line is money collected.
        // Built fresh for every render so switching back and forth never reuses
        // a config object a destroyed chart already mutated.
        const weeklyTrendConfig = () => ({
            type: 'bar',
            data: {
                labels: weekLabels,
                datasets: [
                    {
                        label: 'Violations',
                        data: weekCounts,
                        backgroundColor: getCssToken('--dash-blue'),
                        borderRadius: 4,
                        order: 2,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Revenue (₱ collected)',
                        data: weekRevenues,
                        type: 'line',
                        borderColor: getCssToken('--dash-green'),
                        backgroundColor: 'transparent',
                        borderWidth: 3.5,
                        tension: 0.4,
                        cubicInterpolationMode: 'monotone',
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: getCssToken('--dash-green'),
                        pointBorderColor: getCssToken('--dash-green'),
                        pointBorderWidth: 0,
                        pointHoverBackgroundColor: getCssToken('--dash-green'),
                        pointHoverBorderColor: getCssToken('--dash-green'),
                        pointHoverBorderWidth: 0,
                        order: 1,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                // Instant paint: no grow-in wait on reload or mode switch.
                animation: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', onClick: Chart.defaults.plugins.legend.onClick, labels: { font: { size: 13 }, padding: 18 } },
                    dashPeakLabel: {
                        enabled: true,
                        float: true,
                        datasets: [
                            { index: 0 },
                            { index: 1 }
                        ],
                        formatter: (v, i, di) => di === 1 ? '₱' + Number(v).toLocaleString() : Number(v).toLocaleString() + ' tickets'
                    },
                    chartLivePulse: {
                        enabled: true,
                        key: 'weekly',
                        datasetIndex: 1,
                        index: 'lastActive'
                    },
                    tooltip: {
                        callbacks: {
                            title: function(items) {
                                if (!items.length) return '';
                                const idx = items[0].dataIndex;
                                const item = weeklyData[idx];
                                if (item && item.date_range) {
                                    return item.label + ' (' + item.date_range + ')';
                                }
                                if (item && item.week_start && item.week_end) {
                                    return item.label + ' (' + item.week_start + ' to ' + item.week_end + ')';
                                }
                                return items[0].label;
                            },
                            label: function(ctx) {
                                if (ctx.dataset.yAxisID === 'y1') {
                                    const item = weeklyData[ctx.dataIndex] || {};
                                    let txt = ' Collected: ₱' + Number(ctx.raw || 0).toLocaleString();
                                    if (item.revenue !== undefined) {
                                        txt += ' · Fines: ₱' + Number(item.revenue || 0).toLocaleString();
                                    }
                                    return txt;
                                }
                                return ' Tickets: ' + Number(ctx.raw || 0);
                            }
                        }
                    }
                },
                layout: { padding: { top: 40 } },
                scales: {
                    x: {
                        grid: { display: false },
                        // Twelve rotated labels were hard to scan; flatten
                        // them and let Chart.js skip alternates as needed.
                        ticks: { maxRotation: 0, minRotation: 0, autoSkip: true, maxTicksLimit: 8, font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        grace: '20%',
                        grid: gridOptions,
                        ticks: { font: { size: 12, color: getCssToken('--dash-blue') } },
                        title: { display: true, text: 'Count', font: { size: 12, weight: '600', color: getCssToken('--dash-blue') } }
                    },
                    y1: {
                        beginAtZero: true,
                        grace: '12%',
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: {
                            font: { size: 12, color: getCssToken('--dash-green') },
                            callback: v => '₱' + Number(v).toLocaleString()
                        },
                        title: { display: true, text: 'Revenue (₱)', font: { size: 12, weight: '600', color: getCssToken('--dash-green') } }
                    }
                }
            },
            plugins: [weeklyTrendMotionPlugin, dashPeakLabelPlugin, chartDotsPatternPlugin]
        });

        // Daily view: one point per day, same shape as the weekly chart —
        // violations issued (bars) and money collected (line).
        const dailyTrendConfig = () => ({
            type: 'bar',
            data: {
                labels: dailyLabels,
                datasets: [
                    {
                        label: 'Violations',
                        data: dailyCounts,
                        backgroundColor: getCssToken('--dash-blue'),
                        borderRadius: 3,
                        order: 2,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Revenue (₱ collected)',
                        data: dailyCollected,
                        type: 'line',
                        borderColor: getCssToken('--dash-green'),
                        backgroundColor: 'transparent',
                        borderWidth: 3.5,
                        tension: 0.4,
                        cubicInterpolationMode: 'monotone',
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: getCssToken('--dash-green'),
                        pointBorderColor: getCssToken('--dash-green'),
                        pointBorderWidth: 0,
                        pointHoverBackgroundColor: getCssToken('--dash-green'),
                        pointHoverBorderColor: getCssToken('--dash-green'),
                        pointHoverBorderWidth: 0,
                        order: 1,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                // Instant paint: no grow-in wait on reload or mode switch.
                animation: false,
                interaction: { mode: 'index', intersect: false },
                layout: { padding: { top: 40 } },
                plugins: {
                    legend: { position: 'top', onClick: Chart.defaults.plugins.legend.onClick, labels: { font: { size: 13 }, padding: 18 } },
                    dashPeakLabel: {
                        enabled: true,
                        float: true,
                        datasets: [
                            { index: 0 },
                            { index: 1 }
                        ],
                        formatter: (v, i, di) => di === 1 ? '₱' + Number(v).toLocaleString() : Number(v).toLocaleString() + ' tickets'
                    },
                    chartLivePulse: {
                        enabled: true,
                        key: 'weekly',
                        datasetIndex: 1,
                        index: 'lastActive'
                    },
                    tooltip: {
                        callbacks: {
                            title: function(items) {
                                if (!items.length) return '';
                                const item = dailyData[items[0].dataIndex];
                                return item ? item.label : items[0].label;
                            },
                            label: function(ctx) {
                                if (ctx.dataset.yAxisID === 'y1') {
                                    const item = dailyData[ctx.dataIndex] || {};
                                    let txt = ' Collected: ₱' + Number(ctx.raw || 0).toLocaleString();
                                    if (item.revenue !== undefined) {
                                        txt += ' · Fines: ₱' + Number(item.revenue || 0).toLocaleString();
                                    }
                                    return txt;
                                }
                                return ' Tickets: ' + Number(ctx.raw || 0);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 14, font: { size: 12 } }
                    },
                    y: {
                        beginAtZero: true,
                        grace: '12%',
                        grid: gridOptions,
                        ticks: { font: { size: 12, color: getCssToken('--dash-blue') }, precision: 0 },
                        title: { display: true, text: 'Count', font: { size: 12, weight: '600', color: getCssToken('--dash-blue') } }
                    },
                    y1: {
                        beginAtZero: true,
                        grace: '12%',
                        position: 'right',
                        stacked: false,
                        grid: { drawOnChartArea: false },
                        ticks: {
                            font: { size: 12, color: getCssToken('--dash-green') },
                            callback: v => '₱' + Number(v).toLocaleString()
                        },
                        title: { display: true, text: 'Revenue (₱)', font: { size: 12, weight: '600', color: getCssToken('--dash-green') } }
                    }
                }
            },
            plugins: [weeklyTrendMotionPlugin, dashPeakLabelPlugin, chartDotsPatternPlugin]
        });

        const trendCanvas = document.getElementById('weeklyChart');
        const trendTitle = document.getElementById('trendModeTitle');
        const trendPeriod = document.getElementById('trendPeriodLabel');
        const btnTrendWeekly = document.getElementById('btnTrendWeekly');
        const btnTrendDaily = document.getElementById('btnTrendDaily');
        let trendChart = null;
        let trendMode = 'weekly';

        // One canvas, one chart. Toggles replay the staggered entrance; a
        // month refresh simply glides the new values into place. Neither path
        // destroys or recreates the chart, so the card never blinks.
        const applyTrendChart = (isDaily, animate = true) => {
            const labels = isDaily ? dailyLabels : weekLabels;
            const counts = isDaily ? dailyCounts : weekCounts;
            const collected = isDaily ? dailyCollected : weekRevenues;
            // Fewer ticks on a narrow card; re-fit on every resize.
            const compactLimit = isDaily ? 7 : 5;
            const fullLimit = isDaily ? 14 : 8;
            const fitTrendTicks = () => fitChartTicks(trendChart, compactLimit, fullLimit);

            if (!trendChart) {
                trendChart = new Chart(trendCanvas, isDaily ? dailyTrendConfig() : weeklyTrendConfig());
                trendChart.options.onResize = fitTrendTicks;
                fitTrendTicks();
                return;
            }

            trendChart.data.labels = labels;
            trendChart.data.datasets[0].data = counts;
            trendChart.data.datasets[1].data = collected;
            trendChart.options.onResize = fitTrendTicks;
            fitTrendTicks();
            trendChart.options.scales.y.grace = isDaily ? '12%' : '20%';
            // An explicit entrance replay needs the final geometry at once;
            // a data-only refresh eases the bars and line to their new values.
            trendChart.options.animation = animate
                ? false
                : { duration: 520, easing: 'easeOutQuart' };
            trendChart.update(animate ? 'none' : undefined);
        };

        const renderTrendChart = (mode, animate = true) => {
            const isDaily = mode === 'daily';

            applyTrendChart(isDaily, animate);
            if (animate && trendChart && trendChart.$weeklyMotion) {
                trendChart.$weeklyMotion.replay();
            }

            trendMode = mode;
            trendTitle.textContent = isDaily ? 'Daily Trend' : 'Weekly Trend';
            trendPeriod.innerHTML = isDaily ? trendPeriod.dataset.daily : trendPeriod.dataset.weekly;

            // The monthly totals banner describes the weekly breakdown, so it
            // is hidden rather than shown with mismatched numbers. Re-queried
            // on every render because an in-place month switch creates it.
            const monthSummary = document.getElementById('trendMonthSummary');
            if (monthSummary) {
                monthSummary.classList.toggle('d-none', isDaily);
            }

            btnTrendWeekly.classList.toggle('active', !isDaily);
            btnTrendDaily.classList.toggle('active', isDaily);
            btnTrendWeekly.setAttribute('aria-pressed', String(!isDaily));
            btnTrendDaily.setAttribute('aria-pressed', String(isDaily));

            const hasData = isDaily
                ? dailyData.some(d => Number(d.count)) || dailyCollected.some(Number)
                : weekCounts.some(Number) || weekRevenues.some(Number);
            markChartShell('weekly', hasData);
        };

        btnTrendWeekly.addEventListener('click', () => renderTrendChart('weekly'));
        btnTrendDaily.addEventListener('click', () => renderTrendChart('daily'));
        renderTrendChart('weekly');

        // Month dropdown and the monthly chart now load their slice from the
        // JSON endpoint and redraw this card, so the dashboard header, KPI
        // cards and the other chart never reload.
        const trendMonthSelect = document.getElementById('trendMonthSelect');
        const trendShell = document.querySelector('[data-dashboard-chart-shell="weekly"]');
        let trendRequest = null;

        const formatTrendDay = (iso) => {
            const parts = String(iso || '').split('-');
            if (parts.length !== 3) return iso || '';
            return new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]))
                .toLocaleDateString(undefined, { month: 'short', day: '2-digit', year: 'numeric' });
        };

        const loadTrend = function (params) {
            const url = new URL('<?= base_url('api/dashboard-trend') ?>', window.location.href);
            const year = params.year || '<?= (int) $year ?>';

            url.searchParams.set('year', year);
            if (params.month) url.searchParams.set('month', params.month);

            // Shared fallback: a plain visit to the same address, so a failed
            // request still lands on the right data.
            const fallback = () => {
                const next = new URL(window.location.href);
                next.searchParams.set('year', year);
                if (params.month) next.searchParams.set('month', params.month);
                else next.searchParams.delete('month');
                if (window.AppNavigation) window.AppNavigation.navigate(next.toString(), { skipCache: true });
                else window.location.assign(next.toString());
            };

            if (trendRequest) trendRequest.abort();

            const controller = new AbortController();
            trendRequest     = controller;
            if (trendShell) trendShell.classList.add('is-loading');

            fetch(url.toString(), {
                signal: controller.signal,
                // Prevent CI from treating this poll as a page load (which can
                // rotate the session ID and drop the login of another tab).
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(response => {
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    return response.json();
                })
                .then(payload => {
                    weeklyData = payload.weekly_trend || [];
                    weekLabels = weeklyData.map(w => w.label);
                    weekCounts = weeklyData.map(w => w.count);
                    weekRevenues = weeklyData.map(w => w.paid_revenue);

                    dailyData = payload.daily_trend || [];
                    dailyLabels = dailyData.map(d => d.short_label);
                    dailyCounts = dailyData.map(d => d.ticket_count ?? d.count);
                    dailyCollected = dailyData.map(d => d.paid_revenue);

                    if (trendPeriod) {
                        trendPeriod.dataset.weekly = payload.month_name
                            ? '(' + payload.month_name + ' ' + payload.year + ')'
                            : (Number(payload.year) === new Date().getFullYear()
                                ? '(Last 12 Weeks)'
                                : '(Last 12 Weeks of ' + payload.year + ')');
                        trendPeriod.dataset.daily = dailyData.length
                            ? '(' + formatTrendDay(dailyData[0].date) + ' \u2013 ' + formatTrendDay(dailyData[dailyData.length - 1].date) + ')'
                            : '';
                    }

                    // The month strip above the chart is server-rendered for a
                    // month view; switching months in place keeps it honest.
                    const chartBody   = trendShell ? trendShell.closest('.card-body') : null;
                    let monthSummary  = document.getElementById('trendMonthSummary');

                    if (chartBody && payload.month_name) {
                        if (!monthSummary) {
                            monthSummary = document.createElement('div');
                            monthSummary.id = 'trendMonthSummary';
                            monthSummary.className = 'd-flex flex-wrap align-items-center justify-content-between mb-3 px-3 py-2 chart-panel-muted rounded-3 border border-light-subtle gap-2';
                            chartBody.insertBefore(monthSummary, chartBody.firstChild);
                        }

                        const monthTickets = weeklyData.reduce((sum, w) => sum + Number(w.count || 0), 0);
                        const monthPaid    = weeklyData.reduce((sum, w) => sum + Number(w.paid_revenue || 0), 0);

                        monthSummary.innerHTML =
                            '<div class="d-flex align-items-center flex-wrap gap-2">' +
                                '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1">' +
                                    '<i class="bi bi-ticket-perforated me-1"></i>' + monthTickets + ' Violations in ' + payload.month_name +
                                '</span>' +
                                '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1">' +
                                    '<i class="bi bi-cash-stack me-1"></i>\u20b1' + monthPaid.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' Paid' +
                                '</span>' +
                            '</div>' +
                            '<span class="small text-muted" style="font-size: 0.78rem;">' +
                                '<i class="bi bi-calendar-check me-1"></i>Weekly Breakdown' +
                            '</span>';
                    } else if (monthSummary) {
                        monthSummary.remove();
                    }

                    renderTrendChart(trendMode, false);

                    const next = new URL(window.location.href);
                    next.searchParams.set('year', payload.year);
                    if (payload.month) next.searchParams.set('month', payload.month);
                    else next.searchParams.delete('month');
                    window.history.replaceState({ trendMonth: payload.month }, '', next.toString());
                })
                .catch(error => {
                    if (error && error.name === 'AbortError') return;
                    fallback();
                })
                .finally(() => {
                    if (trendRequest === controller) trendRequest = null;
                    if (trendShell) trendShell.classList.remove('is-loading');
                });
        };

        trendMonthSelect?.addEventListener('change', function () {
            loadTrend({ month: this.value });
        });

        // The "Reset to Last 12 Weeks" link keeps its address for a plain
        // visit, but clicks reload the trend card instead of the page.
        document.addEventListener('click', function (event) {
            const reset = event.target.closest && event.target.closest('.trend-reset');
            if (!reset) return;

            event.preventDefault();
            if (trendMonthSelect) trendMonthSelect.value = '';
            loadTrend({});
        });

        // The monthly chart used to navigate on click; it now fills the month
        // dropdown and redraws the trend card on the spot.
        window.loadDashboardTrend = loadTrend;

        // --- Monthly Breakdown Chart (Line) ---
        const monthlyData = <?= json_encode(array_values($monthly_breakdown)) ?>;
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const monthlyCounts = monthlyData.map(m => Number(m.count) || 0);
        const monthlyPaid = monthlyData.map(m => Number(m.paid) || 0);
        const monthlyPending = monthlyData.map(m => Number(m.pending) || 0);

        // The live marker follows the current month when this card is showing
        // the current year and that month already has activity. Past/future
        // slices fall back to the last month that actually moved.
        const monthlyViewYear = <?= (int) $year ?>;
        const monthlyCurrentIndex = new Date().getMonth();
        const monthlyLiveIndex = (monthlyViewYear === new Date().getFullYear()
            && Number(monthlyCounts[monthlyCurrentIndex]) > 0)
            ? monthlyCurrentIndex
            : 'lastActive';

        // Soft indigo wash under the issued line, fading into the baseline.
        // A scriptable background is re-evaluated on every update, so the
        // gradient follows the light/dark tokens without extra wiring.
        const monthlyIssuedFill = context => {
            const { ctx, chartArea } = context.chart;
            const indigo = getCssToken('--dash-indigo');
            if (!chartArea) return natureRgba(indigo, 0.12);

            const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
            gradient.addColorStop(0, natureRgba(indigo, 0.30));
            gradient.addColorStop(0.45, natureRgba(indigo, 0.12));
            gradient.addColorStop(1, natureRgba(indigo, 0.015));
            return gradient;
        };

        const monthlyChart = new Chart(document.getElementById('monthlyChart'), {
            type: 'line',
            data: {
                labels: monthNames,
                datasets: [
                    {
                        label: 'Total Issued',
                        data: monthlyCounts,
                        borderColor: getCssToken('--dash-indigo'),
                        backgroundColor: monthlyIssuedFill,
                        fill: true,
                        tension: 0.4,
                        cubicInterpolationMode: 'monotone',
                        borderWidth: 4,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        pointHitRadius: 16,
                        pointBackgroundColor: getCssToken('--dash-indigo'),
                        pointBorderColor: getCssToken('--dash-surface'),
                        pointBorderWidth: 2
                    },
                    {
                        label: 'Paid',
                        data: monthlyPaid,
                        borderColor: getCssToken('--dash-green'),
                        borderDash: [7, 5],
                        tension: 0.4,
                        cubicInterpolationMode: 'monotone',
                        borderWidth: 3,
                        pointRadius: 4.5,
                        pointHoverRadius: 6.5,
                        pointHitRadius: 16,
                        pointBackgroundColor: getCssToken('--dash-green'),
                        pointBorderColor: getCssToken('--dash-surface'),
                        pointBorderWidth: 2
                    },
                    {
                        label: 'Pending',
                        data: monthlyPending,
                        borderColor: getCssToken('--dash-chart-amber'),
                        borderDash: [1, 4],
                        borderCapStyle: 'round',
                        tension: 0.4,
                        cubicInterpolationMode: 'monotone',
                        borderWidth: 3,
                        pointRadius: 4.5,
                        pointHoverRadius: 6.5,
                        pointHitRadius: 16,
                        pointBackgroundColor: getCssToken('--dash-chart-amber'),
                        pointBorderColor: getCssToken('--dash-surface'),
                        pointBorderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: chartAnim,
                interaction: { mode: 'index', intersect: false },
                layout: { padding: { top: 34 } },
                onClick: (e, elements) => {
                    // The hint promises the whole month band is clickable, so
                    // resolve the nearest x value even when the pointer is
                    // between points instead of only on a 3px dot.
                    const points = monthlyChart.getElementsAtEventForMode(
                        e, 'index', { intersect: false }, true
                    );
                    const index = points.length ? points[0].index
                        : (elements && elements.length ? elements[0].index : -1);

                    if (index < 0) return;

                    const monthNum = index + 1;
                    const select   = document.getElementById('trendMonthSelect');

                    if (select) select.value = String(monthNum);

                    if (typeof window.loadDashboardTrend === 'function') {
                        window.loadDashboardTrend({ month: monthNum });
                        return;
                    }

                    const url = new URL(window.location.href);
                    url.searchParams.set('year', '<?= esc($year) ?>');
                    url.searchParams.set('month', monthNum);
                    if (window.AppNavigation) window.AppNavigation.navigate(url.toString(), { skipCache: true });
                    else window.location.href = url.toString();
                },
                onHover: (e, elements) => {
                    if (e.native && e.native.target) {
                        e.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                    }
                },
                onResize: (chart) => fitChartTicks(chart, 6, 12),
                plugins: {
                    // The card uses its own HTML legend so each series can
                    // carry its outlined / dashed / dotted swatch.
                    legend: { display: false },
                    dashPeakLabel: {
                        enabled: true,
                        datasets: [0],
                        guide: true,
                        pillBorder: true,
                        formatter: v => Number(v).toLocaleString() + ' tickets'
                    },
                    chartLivePulse: {
                        enabled: true,
                        key: 'monthly',
                        datasetIndex: 0,
                        index: monthlyLiveIndex
                    },
                    tooltip: {
                        callbacks: {
                            title: function(items) {
                                if (!items.length) return '';
                                return items[0].label + ' (Click to view weekly breakdown)';
                            },
                            // Every point is one citation ticket, not one
                            // offense line, so the tooltip states the unit.
                            label: function(context) {
                                const count = Number(context.parsed.y) || 0;
                                return ' ' + context.dataset.label + ': ' + count + ' ticket' + (count === 1 ? '' : 's');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            autoSkip: true,
                            maxTicksLimit: 12,
                            maxRotation: 0,
                            minRotation: 0,
                            font: { size: 12 }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: gridOptions,
                        border: { display: false },
                        ticks: {
                            precision: 0,
                            padding: 6,
                            font: { size: 12 }
                        },
                        title: {
                            display: true,
                            text: 'Count',
                            font: { size: 12, weight: '600' }
                        }
                    }
                }
            },
            plugins: [dashboardHighlightBand, chartLivePulsePlugin, dashPeakLabelPlugin]
        });
        fitChartTicks(monthlyChart, 6, 12);
        markChartShell('monthly', monthlyCounts.some(Number) || monthlyPaid.some(Number) || monthlyPending.some(Number));
        playChartEntrance('monthly', 'line');

        // The reference card's legend is plain HTML so each series can carry
        // its own outlined / dashed / dotted swatch. Clicking a swatch toggles
        // that dataset and mirrors the state on the button for assistive tech.
        const monthlyLegend = document.getElementById('monthlyChartLegend');
        monthlyLegend?.querySelectorAll('[data-monthly-series]').forEach(button => {
            button.addEventListener('click', () => {
                const index = Number(button.dataset.monthlySeries);
                const dataset = monthlyChart.data.datasets[index];
                if (!dataset) return;

                dataset.hidden = !dataset.hidden;
                button.setAttribute('aria-pressed', String(!dataset.hidden));
                monthlyChart.update();
            });
        });

        // ── Monthly Breakdown — live refresh ───────────────────────────
        // A citation issued or paid on another tab must move this month's
        // point without a full dashboard reload. Polling keeps the chart in
        // step with the same ticket counts the KPI cards use.
        const MONTHLY_API_URL    = '<?= base_url('api/monthly-breakdown') ?>?year=<?= (int) $year ?>';
        const MONTHLY_REFRESH_MS = 30000;
        let monthlyRefreshTimer  = null;
        let monthlyInFlight      = false;
        let monthlyRequest       = null;

        function monthlySetRefreshing(on) {
            const badge = document.getElementById('monthlyLiveBadge');
            if (badge) badge.classList.toggle('nature-live-syncing', on);
        }

        async function refreshMonthlyBreakdown() {
            if (monthlyInFlight || document.hidden) return;

            monthlyInFlight = true;
            monthlySetRefreshing(true);
            // Keep a handle so a sidebar click can abort this request instead
            // of letting it occupy the one-threaded dev server.
            if (monthlyRequest) monthlyRequest.abort();
            const controller = new AbortController();
            monthlyRequest   = controller;

            try {
                const res  = await fetch(MONTHLY_API_URL, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store',
                    signal: controller.signal
                });
                const json = await res.json();

                if (json.status !== 'ok' || !Array.isArray(json.data)) return;

                const counts  = json.data.map(m => Number(m.count) || 0);
                const paid    = json.data.map(m => Number(m.paid) || 0);
                const pending = json.data.map(m => Number(m.pending) || 0);

                const changed = counts.some((v, i) => v !== monthlyCounts[i])
                    || paid.some((v, i) => v !== monthlyPaid[i])
                    || pending.some((v, i) => v !== monthlyPending[i]);

                monthlyCounts.splice(0, monthlyCounts.length, ...counts);
                monthlyPaid.splice(0, monthlyPaid.length, ...paid);
                monthlyPending.splice(0, monthlyPending.length, ...pending);

                monthlyChart.data.datasets[0].data = monthlyCounts;
                monthlyChart.data.datasets[1].data = monthlyPaid;
                monthlyChart.data.datasets[2].data = monthlyPending;
                // A real change gets the normal transition; an unchanged poll
                // redraws silently so the card does not twitch every 30s.
                monthlyChart.update(changed ? undefined : 'none');
                if (changed) playChartEntrance('monthly', 'line');

                markChartShell('monthly', counts.some(Number) || paid.some(Number) || pending.some(Number));
            } catch (e) {
                // Keep the last good chart when the network or session hiccups.
                console.warn('Monthly breakdown refresh failed:', e);
            } finally {
                monthlyInFlight = false;
                // An aborted older request must not clear the newer handle.
                if (monthlyRequest === controller) monthlyRequest = null;
                monthlySetRefreshing(false);
            }
        }

        function startMonthlyRefresh() {
            if (monthlyRefreshTimer !== null) return;
            monthlyRefreshTimer = window.setInterval(refreshMonthlyBreakdown, MONTHLY_REFRESH_MS);
        }

        function stopMonthlyRefresh() {
            if (monthlyRefreshTimer !== null) {
                window.clearInterval(monthlyRefreshTimer);
                monthlyRefreshTimer = null;
            }
        }

        startMonthlyRefresh();

        // Background tabs do not need to poll; returning to the tab fetches
        // once immediately and then resumes the 30-second cadence.
        const onMonthlyVisibility = function () {
            if (document.hidden) {
                stopMonthlyRefresh();
            } else {
                refreshOnFocus(refreshMonthlyBreakdown);
                startMonthlyRefresh();
            }
        };
        document.addEventListener('visibilitychange', onMonthlyVisibility);

        document.querySelectorAll('.dashboard-collection-progress').forEach(bar => {
            const width = Math.max(0, Math.min(Number(bar.dataset.targetWidth) || 0, 100));
            if (reduceChartMotion) bar.style.width = width + '%';
            else requestAnimationFrame(() => { bar.style.width = width + '%'; });
        });
        document.querySelector('.chart-hint-dismiss')?.addEventListener('click', () => {
            document.querySelector('.chart-month-hint')?.remove();
        });

        // ═══════════════════════════════════════════════════════════════
        // NATURE OF VIOLATION — REAL-TIME ENGINE
        // ═══════════════════════════════════════════════════════════════
        const NATURE_API_URL   = '<?= base_url('api/nature-summary') ?>?year=<?= (int) ($summary['report_year'] ?? $year) ?>';
        const NATURE_REFRESH_MS = 30000; // 30 seconds

        // ── Coherent palette for the Nature charts ────────────────────
        // One amber accent for the #1 violation (echoes the amber KPI card),
        // then a single indigo → purple ramp. Reading the index against the
        // FULL row count keeps the bar, doughnut and legend in sync even
        // though the charts only plot the top 8.
        const NATURE_TOP_N = 8;
        const NATURE_OTHERS_COLOR = '#94a3b8';
        const natureColorForIndex = (index, total) => {
            if (index === 0) return '#d97706';
            const from = [79, 70, 229];   // indigo-600
            const to   = [168, 85, 247];  // purple-500
            const t = (index - 1) / Math.max(1, total - 2);
            // Return hex (not rgb()) because the legend appends an alpha
            // suffix like "22" to tint its percentage pill.
            return '#' + from.map((c, k) => {
                const v = Math.round(c + (to[k] - c) * t);
                return v.toString(16).padStart(2, '0');
            }).join('');
        };

        // Chart.js accepts an array of strings as a multi-line tick label.
        // 24 chars per line and slash-as-boundary fits names like "Invalid or
        // Suspended/Revoked/Expired CR" in two lines with no "…" cut-off.
        const wrapLabel = (label, perLine = 24) => {
            const words = String(label || '').split(/[\s/]+/).filter(Boolean);
            const lines = [];
            let current = '';
            words.forEach(word => {
                if (!current) { current = word; return; }
                if ((current + ' ' + word).length <= perLine) current += ' ' + word;
                else { lines.push(current); current = word; }
            });
            if (current) lines.push(current);
            if (lines.length > 2) {
                lines.length = 2;
                lines[1] = lines[1].slice(0, perLine - 1) + '…';
            }
            return lines;
        };

        let natureMode         = 'count';   // 'count' | 'revenue'
        let natureLiveData     = <?= json_encode($nature_summary ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let naturePrevData     = null;       // previous fetch for spike detection
        let natureBarInstance  = null;
        let natureDoughnutInstance = null;
        let natureFilterText   = '';
        let natureRefreshTimer = null;
        let natureRequest      = null;

        // ── Helpers ────────────────────────────────────────────────────
        function natureFmt(val, mode) {
            return mode === 'revenue'
                ? '₱' + Number(val).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                : Number(val).toLocaleString('en-PH');
        }

        function natureVal(row, mode) {
            // Revenue mode uses paid_amount ONLY (matches the KPI card "Total Revenue")
            // Incidents mode uses count
            return mode === 'revenue' ? (parseFloat(row.paid_amount) || 0) : (parseInt(row.count) || 0);
        }

        // Escapes user-entered labels before they are interpolated into HTML.
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, ch => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));
        }

        // ── KPI Summary Strip ──────────────────────────────────────────
        function renderNatureKpi(data) {
            const strip = document.getElementById('natureKpiStrip');
            if (!strip || !data.length) return;

            const totalInc   = data.reduce((s, d) => s + (parseInt(d.count) || 0), 0);
            const totalPaid  = data.reduce((s, d) => s + (parseFloat(d.paid_amount) || 0), 0);
            const totalPend  = data.reduce((s, d) => s + (parseFloat(d.pending_amount) || 0), 0);
            const topType    = [...data].sort((a,b) => natureVal(b, natureMode) - natureVal(a, natureMode))[0];
            const typeCount  = data.length;

            strip.innerHTML = `
                <div class="nature-kpi-chip" title="Total distinct violation types">
                    <i class="bi bi-list-ul text-primary"></i>
                    <span class="fw-bold" data-ui-count="${typeCount}">${typeCount}</span>
                    <span class="text-muted">Types</span>
                </div>
                <div class="nature-kpi-chip" title="Total recorded violations">
                    <i class="bi bi-exclamation-circle text-warning"></i>
                    <span class="fw-bold" data-ui-count="${totalInc}">${totalInc.toLocaleString('en-PH')}</span>
                    <span class="text-muted">Incidents</span>
                </div>
                <div class="nature-kpi-chip" title="Collected revenue from Paid violations (matches Total Revenue KPI)">
                    <i class="bi bi-cash-stack text-success"></i>
                    <span class="fw-bold" data-ui-count="${Number(totalPaid)}">₱${Number(totalPaid).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
                    <span class="text-muted">Revenue (Paid)</span>
                </div>
                <div class="nature-kpi-chip" title="Outstanding fines from Pending violations">
                    <i class="bi bi-hourglass-split text-warning"></i>
                    <span class="fw-bold nature-pending-value" data-ui-count="${Number(totalPend)}">₱${Number(totalPend).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
                    <span class="text-muted">Pending</span>
                </div>
                ${topType ? `
                <div class="nature-kpi-chip nature-kpi-top" title="Top violation by ${natureMode === 'revenue' ? 'collected revenue' : 'incidents'}">
                    <i class="bi bi-trophy-fill text-danger"></i>
                    <span class="fw-bold text-truncate" style="max-width:140px;" title="${escapeHtml(topType.violation_type)}">${escapeHtml(topType.violation_type)}</span>
                    <span class="text-muted">Top</span>
                </div>` : ''}
            `;
        }

        // ── Spike Detection ────────────────────────────────────────────
        function detectSpike(prev, curr) {
            if (!prev || !prev.length) return null;
            const prevMap = {};
            prev.forEach(r => { prevMap[r.violation_type] = parseInt(r.count) || 0; });
            let worst = null, worstDelta = 0;
            curr.forEach(r => {
                const old = prevMap[r.violation_type] || 0;
                const now = parseInt(r.count) || 0;
                if (old > 0 && now > old) {
                    const delta = now - old;
                    if (delta > worstDelta) { worstDelta = delta; worst = r.violation_type; }
                } else if (old === 0 && now > 2) {
                    if (now > worstDelta) { worstDelta = now; worst = r.violation_type; }
                }
            });
            return worst ? { type: worst, delta: worstDelta } : null;
        }

        function showSpikeAlert(spike) {
            const el  = document.getElementById('natureSpikeAlert');
            const msg = document.getElementById('natureSpikeMsg');
            if (!el || !spike) { if (el) el.classList.add('d-none'); return; }
            msg.textContent = `⚠ Spike detected: "${spike.type}" increased by ${spike.delta} incident${spike.delta > 1 ? 's' : ''} since last refresh.`;
            el.classList.remove('d-none');
            setTimeout(() => el.classList.add('d-none'), 12000);
        }

        // ── Trend Badge helper ─────────────────────────────────────────
        function trendBadge(prev, curr) {
            if (prev === null) return '';
            if (curr > prev) return `<span class="badge bg-danger-subtle text-danger ms-1" style="font-size:0.6rem;">▲ +${curr - prev}</span>`;
            if (curr < prev) return `<span class="badge bg-success-subtle text-success ms-1" style="font-size:0.6rem;">▼ -${prev - curr}</span>`;
            return '';
        }

        // ── Build prev count map ───────────────────────────────────────
        function buildPrevMap(data) {
            const m = {};
            if (data) data.forEach(r => { m[r.violation_type] = parseInt(r.count) || 0; });
            return m;
        }

        // ── Main Render ────────────────────────────────────────────────
        function renderNatureCharts(data, prevData, animateNumbers = false) {
            if (!data || data.length === 0) {
                markChartShell('nature-bar', false);
                markChartShell('nature-doughnut', false);
                const legend = document.getElementById('natureLegendContainer');
                if (legend) legend.innerHTML = '<div class="empty-state"><i class="bi bi-clipboard2-check"></i><div class="empty-state-title">No violation data yet</div><span>Violation records will appear here when available.</span></div>';
                const count = document.getElementById('natureRecordCount');
                if (count) count.textContent = '0';
                return;
            }
            const prevMap = buildPrevMap(prevData);

            // Apply search filter
            const filter = natureFilterText.toLowerCase().trim();
            const filtered = filter
                ? data.filter(d => d.violation_type.toLowerCase().includes(filter))
                : data;

            // Sort by active mode
            const sortedData = [...filtered].sort((a, b) => natureVal(b, natureMode) - natureVal(a, natureMode));
            const hasNatureValues = sortedData.some(row => natureVal(row, natureMode) > 0);

            // Update meta
            const countEl = document.getElementById('natureRecordCount');
            if (countEl) countEl.textContent = data.length;

            renderNatureKpi(data);
            if (animateNumbers) animateNumbersIn(document.getElementById('natureKpiStrip'));

            // ── 1. Horizontal Bar Chart (top 8) ───────────────────────
            // Eight rows leave room for two-line labels. The legend below the
            // doughnut mirrors the same eight rows; the complete catalogue
            // lives in the violation-type dropdown/report, not in this card.
            const topRows = sortedData.slice(0, NATURE_TOP_N);
            const barLabels = topRows.map(d => d.violation_type);
            const barValues = topRows.map(d => natureVal(d, natureMode));
            const barColors = topRows.map((_, i) => natureColorForIndex(i, sortedData.length));

            if (natureBarInstance) natureBarInstance.destroy();
            const barCtx = document.getElementById('natureBarChart').getContext('2d');
            natureBarInstance = new Chart(barCtx, {
                type: 'bar',
                plugins: [natureBarTrackPlugin, natureBarShimmerPlugin, dashBarValuesPlugin, dashBarGlowPlugin],
                data: {
                    labels: barLabels,
                    datasets: [{
                        label: natureMode === 'revenue' ? 'Collected Revenue (₱)' : 'Total Incidents',
                        data: barValues,
                        // Colour deepens along the value: a light tail at the
                        // axis, the full palette hue at the end of the bar.
                        backgroundColor: (c) => {
                            const base = barColors[c.dataIndex] || '#6366f1';
                            const area = c.chart.chartArea;
                            if (!area) return natureRgba(base, 0.78);
                            const grad = c.chart.ctx.createLinearGradient(area.left, 0, area.right, 0);
                            grad.addColorStop(0, natureRgba(base, 0.55));
                            grad.addColorStop(1, base);
                            return grad;
                        },
                        hoverBackgroundColor: barColors.map(c => natureRgba(c, 0.95)),
                        borderColor: barColors,
                        borderWidth: 1.5,
                        borderRadius: 8,
                        borderSkipped: false,
                        barPercentage: 0.82
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    layout: { padding: { right: 48 } },
                    onClick: (event, elements, chart) => {
                        if (!elements || !elements.length) return;
                        const shimmer = chart.$natureShimmer;
                        if (shimmer && shimmer.pulse) shimmer.pulse(elements[0].index);
                    },
                    onHover: (event, elements, chart) => {
                        const interactive = chart.$natureShimmer && elements && elements.length;
                        const next = interactive ? 'pointer' : 'default';
                        if (chart.canvas.style.cursor !== next) chart.canvas.style.cursor = next;
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            onClick: Chart.defaults.plugins.legend.onClick,
                            labels: { boxWidth: 12, font: { size: 13 }, padding: 12 }
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => {
                                    const row = topRows[ctx.dataIndex];
                                    const pct = row ? Math.round((natureVal(row, natureMode) / sortedData.reduce((s,r) => s+natureVal(r,natureMode),0)) * 100) : 0;
                                    return ` ${natureFmt(ctx.parsed.x, natureMode)} (${pct}%)`;
                                },
                                afterLabel: ctx => {
                                    const row = topRows[ctx.dataIndex];
                                    if (!row) return '';
                                    const parts = [];
                                    if (natureMode === 'count') {
                                        parts.push(`Paid: ${row.paid_count || 0}`, `Pending: ${row.pending_count || 0}`);
                                    } else {
                                        // Revenue mode: show collected vs outstanding
                                        parts.push(
                                            `Collected: ₱${Number(row.paid_amount || 0).toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2})}`,
                                            `Pending:   ₱${Number(row.pending_amount || 0).toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2})}`
                                        );
                                    }
                                    const old = prevMap[row.violation_type];
                                    if (old !== undefined && old !== parseInt(row.count)) {
                                        const diff = parseInt(row.count) - old;
                                        parts.push(`Change: ${diff > 0 ? '+' : ''}${diff} since last refresh`);
                                    }
                                    return parts;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: gridOptions,
                            ticks: { font: { size: 13 }, callback: v => natureMode === 'revenue' ? '₱' + Number(v).toLocaleString() : v }
                        },
                        y: {
                            grid: { display: false },
                            ticks: {
                                font: { size: 11 },
                                // Category ticks receive the index as the
                                // first argument — look up the real label.
                                callback: (value, index) => wrapLabel(barLabels[index] || '', 24)
                            }
                        }
                    }
                }
            });

            // ── 2. Doughnut (top 8 + "Others") ────────────────────────────
            // Eight tiny slices were unreadable; the remainder is one neutral
            // segment. The complete breakdown lives in the dropdown/report.
            const doughnutLabels = topRows.map(d => d.violation_type);
            const doughnutValues = topRows.map(d => natureVal(d, natureMode));
            const otherRows = sortedData.slice(NATURE_TOP_N);
            if (otherRows.length) {
                doughnutLabels.push('Others');
                doughnutValues.push(otherRows.reduce((s, r) => s + natureVal(r, natureMode), 0));
            }
            const doughnutColors = doughnutLabels.map((_, i) =>
                i === NATURE_TOP_N ? NATURE_OTHERS_COLOR : natureColorForIndex(i, sortedData.length)
            );
            const totalSum = doughnutValues.reduce((a, b) => a + b, 0);

            if (natureDoughnutInstance) natureDoughnutInstance.destroy();
            const dCtx = document.getElementById('natureDoughnutChart').getContext('2d');
            natureDoughnutInstance = new Chart(dCtx, {
                type: 'doughnut',
                plugins: [dashCenterLabelPlugin],
                data: {
                    labels: doughnutLabels,
                    datasets: [{
                        data: doughnutValues,
                        backgroundColor: doughnutColors,
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        borderRadius: 6,
                        spacing: 1.5,
                        hoverBorderColor: '#ffffff',
                        hoverOffset: 9
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    animation: chartAnim,
                    plugins: {
                        legend: { display: false },
                        dashCenterLabel: {
                            enabled: true,
                            value: natureFmt(totalSum, natureMode),
                            caption: natureMode === 'count' ? 'INCIDENTS' : 'COLLECTED'
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => {
                                    const val = ctx.parsed;
                                    const pct = totalSum > 0 ? Math.round((val / totalSum) * 100) : 0;
                                    return ` ${ctx.label}: ${natureFmt(val, natureMode)} (${pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
            markChartShell('nature-bar', hasNatureValues);
            markChartShell('nature-doughnut', hasNatureValues);
            // The bars stay still; only a click plays the brief pulse.

            // ── 3. Scrollable Legend (top eight, full names) ────────────
            const legendBox = document.getElementById('natureLegendContainer');
            if (legendBox) {
                let html = '';
                topRows.forEach((row, idx) => {
                    const lbl    = row.violation_type;
                    const val    = natureVal(row, natureMode);
                    const pct    = totalSum > 0 ? Math.round((val / totalSum) * 100) : 0;
                    const col    = natureColorForIndex(idx, sortedData.length);
                    const oldCnt = prevMap[lbl];
                    const trend  = (oldCnt !== undefined && natureMode === 'count') ? trendBadge(oldCnt, parseInt(row.count) || 0) : '';
                    const isTop  = idx === 0 ? 'fw-bold' : '';
                    const paidPending = natureMode === 'count'
                        ? `<span class="text-muted" style="font-size:0.64rem;">Paid: ${row.paid_count||0} &bull; Pend: ${row.pending_count||0}</span>`
                        : `<span class="text-muted" style="font-size:0.64rem;">Pend: ₱${Number(row.pending_amount||0).toLocaleString('en-PH')}</span>`;
                    html += `
                    <div class="nature-legend-row ${idx === 0 ? 'nature-legend-top' : ''}" title="${escapeHtml(lbl)}" style="--share:${pct}%;--row-color:${col}">
                        <div class="d-flex align-items-center gap-1" style="max-width:210px;">
                            <span class="nature-legend-dot" style="background:${col}"></span>
                            <span class="${isTop} text-dark" style="font-size:0.78rem; line-height:1.2;">${escapeHtml(lbl)}</span>
                            ${trend}
                        </div>
                        <div class="text-end" style="flex-shrink:0;">
                            <div class="fw-bold" style="font-size:0.78rem;">${natureFmt(val, natureMode)}</div>
                            ${paidPending}
                            <span class="badge rounded-pill" style="background:${col}22; color:${col}; font-size:0.6rem;">${pct}%</span>
                        </div>
                    </div>`;
                });
                const caption = html
                    ? `<div class="nature-legend-caption">Top ${topRows.length} ${topRows.length === 1 ? 'violation type' : 'violation types'}</div>`
                    : '';
                legendBox.innerHTML = caption + (html || '<p class="text-muted small text-center py-3">No violations match your search.</p>');
            }
        }

        // ── Fetch & Refresh ────────────────────────────────────────────
        function natureSetRefreshing(on) {
            const icon = document.getElementById('natureRefreshIcon');
            const badge = document.getElementById('natureLiveBadge');
            if (icon) icon.className = on ? 'bi bi-arrow-clockwise nature-spinning' : 'bi bi-arrow-clockwise';
            if (badge) badge.classList.toggle('nature-live-syncing', on);
        }

        async function natureFetch() {
            // Do not poll from a hidden tab: the dev server handles one
            // request at a time, so a background poll can sit in front of a
            // navigation request in another tab.
            if (document.hidden) return;

            natureSetRefreshing(true);
            // A stale poll must not hold the server when the admin clicks a
            // sidebar link. Abort it here and again on pagehide below.
            if (natureRequest) natureRequest.abort();
            const controller = new AbortController();
            natureRequest    = controller;
            try {
                const res  = await fetch(NATURE_API_URL, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal
                });
                const json = await res.json();
                if (json.status === 'ok') {
                    const spike = detectSpike(natureLiveData, json.data);
                    naturePrevData = natureLiveData;
                    natureLiveData = json.data;

                    renderNatureCharts(natureLiveData, naturePrevData, true);
                    showSpikeAlert(spike);

                    const el = document.getElementById('natureLastUpdated');
                    if (el) {
                        el.textContent = new Date().toLocaleTimeString('en-PH');
                        flashLastUpdated();
                    }
                }
            } catch(e) {
                console.warn('Nature summary fetch error:', e);
            } finally {
                if (natureRequest === controller) natureRequest = null;
                natureSetRefreshing(false);
            }
        }

        // Initial render with server-side data
        renderNatureCharts(natureLiveData, null, true);
        const initialUpdated = document.getElementById('natureLastUpdated');
        if (initialUpdated) {
            initialUpdated.textContent = new Date().toLocaleTimeString('en-PH');
            flashLastUpdated();
        }

        // Start auto-refresh
        natureRefreshTimer = setInterval(natureFetch, NATURE_REFRESH_MS);

        // Returning to the tab fetches once immediately; hidden tabs stay quiet.
        const onNatureVisibility = function () {
            if (!document.hidden) refreshOnFocus(natureFetch);
        };
        document.addEventListener('visibilitychange', onNatureVisibility);

        // Manual refresh button
        const btnRefresh = document.getElementById('btnNatureRefresh');
        if (btnRefresh) btnRefresh.addEventListener('click', function () {
            // Spin even when the fetch is skipped (hidden tab or cached poll).
            const icon = document.getElementById('natureRefreshIcon');
            if (icon && dashMotionOK) {
                icon.classList.remove('nature-spinning');
                window.requestAnimationFrame(() => icon.classList.add('nature-spinning'));
                window.setTimeout(() => icon.classList.remove('nature-spinning'), 320);
            }
            natureFetch();
        });

        // Search filter
        const searchInput = document.getElementById('natureSearchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                natureFilterText = this.value;
                renderNatureCharts(natureLiveData, naturePrevData);
            });
        }

        // Mode Toggles
        const btnCount   = document.getElementById('btnNatureCount');
        const btnRevenue = document.getElementById('btnNatureRevenue');
        if (btnCount && btnRevenue) {
            btnCount.addEventListener('click', function() {
                if (natureMode === 'count') return;
                natureMode = 'count';
                btnCount.classList.add('active');
                btnRevenue.classList.remove('active');
                renderNatureCharts(natureLiveData, naturePrevData, true);
            });
            btnRevenue.addEventListener('click', function() {
                if (natureMode === 'revenue') return;
                natureMode = 'revenue';
                btnRevenue.classList.add('active');
                btnCount.classList.remove('active');
                renderNatureCharts(natureLiveData, naturePrevData, true);
            });
        }

        // --- Secondary Chart Controller (Status and Roles) ---
        // Cancelled violators are left out of this doughnut: the chart reports
        // only what is still Pending or already Paid.
        const statusData = <?= json_encode($status_distribution) ?>.filter(s => s.status !== 'Cancelled');
        const statusLabels = statusData.map(s => s.status);
        const statusValues = statusData.map(s => s.count);

        const roleData = <?= json_encode($user_role_distribution ?? []) ?>;
        const roleLabels = roleData.map(r => r.role);
        const roleCounts = roleData.map(r => r.count);

        /* Draw the ring as one linear sweep from 12 o'clock. Each arc gets a
           slice of the 1400ms budget proportional to its value and starts at
           the exact moment the previous arc finishes, so the leading edge
           never jumps. The data, order and colours are untouched. */
        const donutSweepAnimation = (values, finalSpacing, finalRadius) => {
            if (prefersReducedMotion) return false;

            const weights = values.map(v => Math.max(0, Number(v) || 0));
            const total = weights.reduce((sum, value) => sum + value, 0);
            if (!total) return false;

            let elapsed = 0;
            const timings = weights.map(value => {
                const duration = (value / total) * 1400;
                const timing = { duration, delay: elapsed };
                elapsed += duration;
                return timing;
            });

            const timingFor = (ctx) => (ctx && timings[ctx.dataIndex]) || null;
            return {
                duration: (ctx) => {
                    const timing = timingFor(ctx);
                    return timing ? timing.duration : 0;
                },
                delay: (ctx) => {
                    const timing = timingFor(ctx);
                    return timing ? timing.delay : 0;
                },
                easing: 'linear',
                animateRotate: true,
                animateScale: false,
                // The ring draws with zero spacing/radius so the hand-off is
                // seamless, then the card's normal slice styling snaps back
                // on the final frame. Reduced motion never enters this path.
                onComplete: (animation) => {
                    if (!animation.initial) return;
                    const dataset = animation.chart.data.datasets[0];
                    if (dataset.__sweepRestored) return;
                    dataset.__sweepRestored = true;
                    dataset.spacing = finalSpacing;
                    dataset.borderRadius = finalRadius;
                    animation.chart.update('none');
                }
            };
        };

        let secondaryChart;
        const secondaryCtx = document.getElementById('secondaryAnalyticsChart').getContext('2d');
        const rightChartTitle = document.getElementById('rightChartTitle');

        /* The doughnut's hole is a natural place for the headline number, and
           the space below it now carries a compact, readable breakdown. This
           replaces Chart.js' bottom legend, which was drawn inside the canvas
           and often sat below the fold. A small identity glyph per row — a
           shield for the admin, a badge for the enforcer — gives the role view
           its own visual language while the colour still carries the meaning. */
        const iconForStatus = (label) => {
            const key = String(label || '').toLowerCase();
            if (key === 'paid')      return 'bi-check-circle-fill';
            if (key === 'pending')   return 'bi-hourglass-split';
            if (key === 'cancelled') return 'bi-x-circle-fill';
            return 'bi-circle-half';
        };
        const iconForRole = (role) => {
            const key = String(role || '').toLowerCase();
            if (key === 'admin')    return 'bi-shield-check';
            if (key === 'enforcer') return 'bi-person-badge';
            return 'bi-person';
        };

        const renderSecondaryBreakdown = (items, total, emptyText, showPercent = true, animateNumbers = false) => {
            const box = document.getElementById('secondaryBreakdown');
            if (!box) return;
            box.classList.toggle('no-percent', !showPercent);
            const rows = items.filter(item => Number(item.value) > 0);
            if (!rows.length || !total) {
                box.innerHTML = `<div class="secondary-breakdown-empty">${escapeHtml(emptyText)}</div>`;
                return;
            }
            box.innerHTML = rows.map(item => {
                const pct   = Math.round((Number(item.value) / total) * 100);
                const share = Math.min(100, (Number(item.value) / total) * 100);
                const badge = item.icon
                    ? `<span class="secondary-breakdown-ico" style="background:${item.color}1c;color:${item.color}"><i class="bi ${item.icon}" aria-hidden="true"></i></span>`
                    : `<span class="secondary-breakdown-dot" style="background:${item.color}"></span>`;
                return `<div class="secondary-breakdown-row ${item.icon ? 'has-ico' : ''}">
                    ${badge}
                    <span class="secondary-breakdown-label">${escapeHtml(item.label)}</span>
                    <span class="secondary-breakdown-value" data-ui-count="${Number(item.value)}">${Number(item.value).toLocaleString()}</span>
                    ${showPercent ? `<span class="secondary-breakdown-pct" data-ui-count="${pct}">${pct}%</span>` : ''}
                    <span class="secondary-breakdown-share" aria-hidden="true"><span style="width:${share}%;background:${item.color}"></span></span>
                </div>`;
            }).join('');
            if (animateNumbers) animateNumbersIn(box);
        };

        const statusColorFor = (label) => {
            if (label === 'Pending') return getCssToken('--dash-status-pending');
            if (label === 'Paid')    return getCssToken('--dash-status-paid');
            return getCssToken('--dash-status-neutral');
        };

        function showStatusChart(animateNumbers = false) {
            if (secondaryChart) secondaryChart.destroy();

            rightChartTitle.innerHTML = '<i class="bi bi-pie-chart me-2 text-success section-icon"></i>Violator Status (<?= (int) $year ?>)';
            document.getElementById('btnStatus').classList.add('active');
            document.getElementById('btnRole').classList.remove('active');
            document.getElementById('violatorStatusCard')?.classList.remove('is-roles-mode');

            const total = statusValues.reduce((a, b) => a + Number(b), 0);
            secondaryChart = new Chart(secondaryCtx, {
                type: 'doughnut',
                plugins: [dashCenterLabelPlugin],
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusValues,
                        backgroundColor: statusLabels.map(statusColorFor),
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        // Sweep as one unbroken ring; onComplete restores the
                        // normal 6px radius / 1.5px spacing on the last frame.
                        borderRadius: prefersReducedMotion ? 6 : 0,
                        spacing: prefersReducedMotion ? 1.5 : 0,
                        hoverBorderColor: '#ffffff',
                        hoverOffset: 9
                    }]
                },
                options: {
                    responsive: true,
                    animation: donutSweepAnimation(statusValues, 1.5, 6),
                    // Pin each arc's start angle so it grows from the point
                    // where the previous arc finished, not from 12 o'clock.
                    animations: { startAngle: { duration: 0 } },
                    cutout: '62%',
                    plugins: {
                        legend: { display: false },
                        dashCenterLabel: { enabled: true, value: total.toLocaleString(), caption: 'VIOLATORS' }
                    }
                }
            });
            renderSecondaryBreakdown(
                statusLabels.map((label, i) => ({ label, value: statusValues[i], color: statusColorFor(label), icon: iconForStatus(label) })),
                total,
                'No violator status data yet',
                true,
                animateNumbers
            );
            markChartShell('secondary', statusValues.some(Number));
        }

        // Role identity colors: admin is electric blue, enforcer is lime green.
        const roleColorFor = (role) => {
            const key = String(role || '').toLowerCase();
            if (key === 'admin') return getCssToken('--dash-role-admin');
            if (key === 'enforcer') return getCssToken('--dash-role-enforcer');
            return getCssToken('--dash-role-driver');
        };

        function showRoleChart(animateNumbers = false) {
            if (secondaryChart) secondaryChart.destroy();

            rightChartTitle.innerHTML = '<i class="bi bi-people me-2 text-secondary section-icon"></i>Users by Role';
            document.getElementById('btnRole').classList.add('active');
            document.getElementById('btnStatus').classList.remove('active');
            document.getElementById('violatorStatusCard')?.classList.add('is-roles-mode');

            const total = roleCounts.reduce((a, b) => a + Number(b), 0);
            secondaryChart = new Chart(secondaryCtx, {
                type: 'doughnut',
                plugins: [dashCenterLabelPlugin],
                data: {
                    labels: roleLabels,
                    datasets: [{
                        data: roleCounts,
                        backgroundColor: roleLabels.map(roleColorFor),
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        // Sweep as one unbroken ring; onComplete restores the
                        // normal 6px radius / 1.5px spacing on the last frame.
                        borderRadius: prefersReducedMotion ? 6 : 0,
                        spacing: prefersReducedMotion ? 1.5 : 0,
                        hoverBorderColor: '#ffffff',
                        hoverOffset: 9
                    }]
                },
                options: {
                    responsive: true,
                    animation: donutSweepAnimation(roleCounts, 1.5, 6),
                    // Pin each arc's start angle so it grows from the point
                    // where the previous arc finished, not from 12 o'clock.
                    animations: { startAngle: { duration: 0 } },
                    cutout: '62%',
                    plugins: {
                        legend: { display: false },
                        dashCenterLabel: { enabled: true, value: total.toLocaleString(), caption: 'USERS' }
                    }
                }
            });
            renderSecondaryBreakdown(
                roleLabels.map((label, i) => ({ label, value: roleCounts[i], color: roleColorFor(label), icon: iconForRole(label) })),
                total,
                'No user role data yet',
                false, // role counts are small — percentages add noise, not insight
                animateNumbers
            );
            markChartShell('secondary', roleCounts.some(Number));
        }

        // Initialize Secondary Chart
        showStatusChart(true);

        // Event Listeners for Secondary Chart
        document.getElementById('btnStatus').addEventListener('click', () => showStatusChart(true));
        document.getElementById('btnRole').addEventListener('click', () => showRoleChart(true));

        window.addEventListener('themechange', () => {
            Chart.defaults.color = getCssToken('--dash-muted');
            gridOptions.color = getCssToken('--dash-chart-grid');
            if (trendChart) {
                // Both views draw violations bars + a collected-revenue line.
                const trendSets = trendChart.data.datasets;
                trendSets[0].backgroundColor = getCssToken('--dash-blue');
                const trendGreen = getCssToken('--dash-green');
                trendSets[1].borderColor = trendGreen;
                trendSets[1].pointBackgroundColor = trendGreen;
                trendSets[1].pointBorderColor = trendGreen;
                trendSets[1].pointHoverBackgroundColor = trendGreen;
                trendSets[1].pointHoverBorderColor = trendGreen;
                trendChart.update('none');
            }
            // Keep the scriptable gradient (not a flat colour) so the fill
            // picks up the new theme's indigo on the same update.
            monthlyChart.data.datasets[0].backgroundColor = monthlyIssuedFill;
            monthlyChart.data.datasets[0].borderColor = getCssToken('--dash-indigo');
            monthlyChart.data.datasets[0].pointBackgroundColor = getCssToken('--dash-indigo');
            monthlyChart.data.datasets[0].pointBorderColor = getCssToken('--dash-surface');
            monthlyChart.data.datasets[1].borderColor = getCssToken('--dash-green');
            monthlyChart.data.datasets[1].pointBackgroundColor = getCssToken('--dash-green');
            monthlyChart.data.datasets[1].pointBorderColor = getCssToken('--dash-surface');
            monthlyChart.data.datasets[2].borderColor = getCssToken('--dash-chart-amber');
            monthlyChart.data.datasets[2].pointBackgroundColor = getCssToken('--dash-chart-amber');
            monthlyChart.data.datasets[2].pointBorderColor = getCssToken('--dash-surface');
            monthlyChart.update('none');
            renderNatureCharts(natureLiveData, naturePrevData);
            if (document.getElementById('btnRole').classList.contains('active')) showRoleChart();
            else showStatusChart();
        });

        // ── Manual light/dark toggle ────────────────────────────────────
        // The shell already defaults to the device setting and owns the saved
        // preference. This button only flips that same preference by hand, so
        // the sidebar select, the no-flash first paint and chart colours all
        // stay in sync without a reload.
        const themeBtn  = document.getElementById('dashboardThemeToggle');
        const themeIcon = document.getElementById('dashboardThemeIcon');
        const THEME_STORAGE_KEY = 'trafficThemePreference';
        const syncThemeButton = function () {
            if (!themeBtn || !themeIcon) return;
            const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            themeIcon.textContent = dark ? '☀' : '☾';
            const label = dark ? 'Switch to light theme' : 'Switch to dark theme';
            themeBtn.setAttribute('aria-label', label);
            themeBtn.setAttribute('title', label);
        };
        syncThemeButton();
        if (themeBtn) {
            themeBtn.addEventListener('click', function () {
                const root = document.documentElement;
                const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                root.setAttribute('data-theme', next);
                root.setAttribute('data-bs-theme', next);
                try { localStorage.setItem(THEME_STORAGE_KEY, next); } catch (e) {}
                ['themeSelectDesktop', 'themeSelectMobile'].forEach(function (id) {
                    const select = document.getElementById(id);
                    if (select) select.value = next;
                });
                syncThemeButton();
                window.dispatchEvent(new CustomEvent('themechange', { detail: { mode: next } }));
            });
        }
        window.addEventListener('themechange', syncThemeButton);

        // ── Instant navigation ──────────────────────────────────────────
        // `spark serve` handles one request at a time. A dashboard poll that
        // is still running when you click a sidebar link can sit in front of
        // the next page's HTML and read as a slow reload. Stop every timer and
        // abort every in-flight request the moment this page is left; nothing
        // here delays the click itself.
        const onDashboardPageHide = function () {
            clearInterval(clockTimer);
            stopMonthlyRefresh();
            if (natureRefreshTimer !== null) {
                window.clearInterval(natureRefreshTimer);
                natureRefreshTimer = null;
            }
            if (trendRequest)   { trendRequest.abort();   trendRequest   = null; }
            if (monthlyRequest) { monthlyRequest.abort(); monthlyRequest = null; }
            if (natureRequest)  { natureRequest.abort();  natureRequest  = null; }

            // The scripts are re-evaluated on every in-place return to the
            // dashboard. Drop the listeners owned by this page generation so
            // revisits cannot stack duplicate polls (a stale listener keeps
            // firing on tab switches and queues extra requests on the server).
            document.removeEventListener('visibilitychange', onMonthlyVisibility);
            document.removeEventListener('visibilitychange', onNatureVisibility);
            window.removeEventListener('pagehide', onDashboardPageHide);
        };
        window.addEventListener('pagehide', onDashboardPageHide);
    });
</script>

<style>
/* ── ADMIN ANALYTICS TOGGLE BAR (SEAMLESS INLINE) ───────── */
.admin-analytics-toggle-bar {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    padding: 0 0.2rem;
}
.admin-analytics-toggle-label {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    color: var(--text-strong, #1e293b);
    font-size: 0.95rem;
    font-weight: 700;
}
.admin-analytics-visible-pill {
    display: none;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 0.2rem 0.6rem;
    border-radius: 20px;
    background: rgba(148, 163, 184, 0.14);
    color: #64748b;
    border: 1px solid rgba(148, 163, 184, 0.3);
}
.admin-analytics-visible-pill.hidden-state {
    display: inline-flex;
    align-items: center;
}
.btn-admin-analytics-toggle {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.82rem;
    font-weight: 600;
    padding: 0.38rem 0.9rem;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
    cursor: pointer;
    transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
}
.btn-admin-analytics-toggle:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #2563eb;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
}
.btn-admin-analytics-toggle:active { transform: scale(0.97); }
.btn-admin-analytics-toggle.is-hidden { background: #f0fdf4; border-color: #86efac; color: #059669; }
.btn-admin-analytics-toggle.is-hidden:hover { background: #dcfce7; border-color: #4ade80; color: #047857; }

/* ── ZERO-LAG CSS GRID COLLAPSE & EXPAND ──────────────── */
.admin-analytics-section-wrap {
    display: grid;
    grid-template-rows: 1fr;
    transition: grid-template-rows 0.08s linear, opacity 0.08s linear;
    opacity: 1; transform: none;
}
.admin-analytics-section-wrap.analytics-collapsed {
    grid-template-rows: 0fr; opacity: 0; pointer-events: none;
}
.admin-analytics-inner { overflow: hidden; min-height: 0; }

/* ════════════════════════════════════════════════════════════
   NATURE OF VIOLATION — REAL-TIME UI
   ════════════════════════════════════════════════════════════ */

/* Live Badge */
.nature-live-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.62rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #16a34a;
    background: #dcfce7;
    border: 1px solid #86efac;
    border-radius: 20px;
    padding: 0.18rem 0.55rem;
    cursor: default;
    user-select: none;
    transition: opacity 0.3s;
}
.nature-live-badge.nature-live-syncing { opacity: 0.55; }
.nature-live-dot {
    display: inline-block;
    width: 7px; height: 7px;
    border-radius: 50%;
    background: #16a34a;
    animation: nature-pulse 1.4s ease-in-out infinite;
}
@keyframes nature-pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.45; transform: scale(0.75); }
}

/* Spin animation for refresh icon */
@keyframes nature-spin { to { transform: rotate(360deg); } }
.nature-spinning { animation: nature-spin 0.7s linear infinite; display: inline-block; }

/* KPI Chips */
.nature-kpi-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.25rem 0.65rem;
    font-size: 0.78rem;
    white-space: nowrap;
}
.nature-kpi-top {
    background: #fff7ed;
    border-color: #fed7aa;
    color: #c2410c;
}
.nature-pending-value {
    color: #854d0e;
}
/* Dark palette: the chips are light surfaces by default, which read as holes
   in the dark card. */
[data-bs-theme="dark"] .nature-kpi-chip {
    background: #0f2a44;
    border-color: #1e4976;
    color: #cbd5e1;
}
[data-bs-theme="dark"] .nature-kpi-top {
    background: rgba(251, 146, 60, 0.12);
    border-color: rgba(251, 146, 60, 0.35);
    color: #fdba74;
}
[data-bs-theme="dark"] .nature-pending-value {
    color: #fdba74;
}
[data-bs-theme="dark"] .nature-legend-row {
    color: #e2e8f0;
}
[data-bs-theme="dark"] .nature-legend-row:hover,
[data-bs-theme="dark"] .nature-legend-top {
    background: #1e293b;
}
[data-bs-theme="dark"] .nature-legend-row .text-dark {
    color: #f8fafc !important;
}
/* Header accents that are inline-coloured for the light palette. */
[data-bs-theme="dark"] #liveClock {
    color: #93c5fd !important;
    background: rgba(99, 102, 241, 0.22) !important;
}
[data-bs-theme="dark"] .btn-admin-analytics-toggle {
    color: #cbd5e1;
    border-color: var(--border-soft);
    background: var(--surface-muted);
}

/* Spike Alert Banner */
.nature-spike-alert {
    background: linear-gradient(90deg, #fef3c7 0%, #fde68a 100%);
    border-left: 4px solid #eab308;
    border-radius: 8px;
    padding: 0.55rem 1rem;
    font-size: 0.8rem;
    font-weight: 600;
    color: #92400e;
    margin-bottom: 0.5rem;
    animation: slideInDown 0.4s ease;
}
@keyframes slideInDown {
    from { opacity: 0; transform: translateY(-8px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* Scrollable Legend */
.nature-legend-caption {
    padding: 0.15rem 0.4rem 0.45rem;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--text-muted, var(--dash-muted));
}
.nature-legend-scroll {
    max-height: 220px;
    overflow-y: auto;
    padding-right: 2px;
    scrollbar-width: thin;
    scrollbar-color: #e2e8f0 transparent;
}
.nature-legend-scroll::-webkit-scrollbar { width: 4px; }
.nature-legend-scroll::-webkit-scrollbar-track { background: transparent; }
.nature-legend-scroll::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 4px; }

/* Legend Rows */
.nature-legend-row {
    position: relative;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 6px;
    padding: 0.3rem 0.4rem 0.5rem;
    border-radius: 6px;
    transition: background 0.15s;
    cursor: default;
}
/* A 2px rail mirrors the chart's share bar: the coloured part is this
   type's portion, the grey remainder is everyone else. */
.nature-legend-row::after {
    content: "";
    position: absolute;
    left: 0.4rem; right: 0.4rem; bottom: 2px;
    height: 2px;
    border-radius: 2px;
    background: linear-gradient(to right,
        var(--row-color, #6366f1) var(--share, 0%),
        rgba(148, 163, 184, 0.18) var(--share, 0%));
    opacity: 0.85;
}
.nature-legend-row:hover { background: #f8fafc; }
.nature-legend-top { background: #fafaf5; }
.nature-legend-dot {
    display: inline-block;
    width: 10px; height: 10px;
    border-radius: 2px;
    flex-shrink: 0;
    margin-top: 3px;
}

/* ── Compact status / role breakdown ───────────────────────────────────
   Sits under the doughnut in the space the tall card already had. Counts
   are always visible; percentages only appear for status (roles omit them). */
.secondary-breakdown {
    max-width: 260px;
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}
.secondary-breakdown.no-percent .secondary-breakdown-row {
    grid-template-columns: 10px 1fr auto;
}
.secondary-breakdown-row {
    display: grid;
    grid-template-columns: 10px 1fr auto auto;
    align-items: center;
    gap: 0.55rem;
    padding: 0.4rem 0.6rem;
    background: var(--surface-muted, var(--dash-panel));
    border: 1px solid var(--border-soft, rgba(148, 163, 184, 0.25));
    border-radius: 9px;
    font-size: 0.82rem;
}
.secondary-breakdown-dot {
    width: 9px; height: 9px;
    border-radius: 50%;
}
.secondary-breakdown-label {
    color: var(--text-strong, var(--dash-text));
    font-weight: 600;
}
.secondary-breakdown-value {
    color: var(--text-strong, var(--dash-text));
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.secondary-breakdown-pct {
    min-width: 2.8em;
    text-align: right;
    color: var(--text-muted, var(--dash-muted));
    font-size: 0.75rem;
    font-variant-numeric: tabular-nums;
}
.secondary-breakdown-empty {
    width: 100%;
    text-align: center;
    color: var(--text-muted, var(--dash-muted));
    font-size: 0.8rem;
}
/* Role / status rows carry a small icon tile instead of a bare dot, plus a
   hairline share bar that encodes each slice's portion of the whole. */
.secondary-breakdown-row.has-ico { grid-template-columns: 22px 1fr auto auto; }
.secondary-breakdown.no-percent .secondary-breakdown-row.has-ico { grid-template-columns: 22px 1fr auto; }
.secondary-breakdown-ico {
    width: 22px; height: 22px;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: 7px;
    font-size: 0.72rem;
    line-height: 1;
}
.secondary-breakdown-share {
    grid-column: 1 / -1;
    height: 3px;
    border-radius: 99px;
    background: rgba(148, 163, 184, 0.16);
    overflow: hidden;
}
.secondary-breakdown-share > span {
    display: block;
    height: 100%;
    border-radius: inherit;
    opacity: 0.9;
}
[data-bs-theme="dark"] .secondary-breakdown-share { background: rgba(148, 163, 184, 0.24); }
[data-bs-theme="dark"] .secondary-breakdown-ico { filter: brightness(1.15); }

/* ════════════════════════════════════════════════════════════
   INTERACTIVE LAYER — the controls that were still static.

   The KPI cards and the sidebar already have their own motion. This
   block brings the four analytics cards and everything inside them
   to life: a per-card accent, a one-shot light sweep on hover,
   tactile toggles, a focus ring on search, and hover feedback on the
   data rows. Nothing here animates on load — a page must appear as
   one settled block the moment it paints, with no stagger for a view
   transition to catch.

   Rules follow the file's existing contract: scoped to .admin-dashboard,
   only transform / box-shadow / opacity (no reflow, no digit jitter,
   no canvas resize), no opacity:0 state on first paint, and every
   animation is switched off for reduced motion and print.
   ════════════════════════════════════════════════════════════ */

/* Each card borrows the hue of the chart it hosts. */
.admin-dashboard .dashboard-live-card { --card-accent: 37, 99, 235; }
.admin-dashboard .dashboard-live-card:has(.bi-calendar-month) { --card-accent: 5, 150, 105; }
.admin-dashboard #natureViolationCard { --card-accent: 99, 102, 241; }
.admin-dashboard .dashboard-live-card:has(.bi-pie-chart) { --card-accent: 5, 150, 105; }

/* A single soft light sweeps across a card once on hover — quieter
   than the KPI sheen so the chart canvas stays perfectly legible. */
.admin-dashboard .dashboard-live-card::after {
    content: "";
    position: absolute;
    inset: 0;
    z-index: 5;
    pointer-events: none;
    background: linear-gradient(115deg, transparent 38%, rgba(255, 255, 255, .07) 50%, transparent 62%);
    transform: translateX(-120%);
}
@keyframes dash-card-sweep { to { transform: translateX(120%); } }

/* Header icon tiles react as one family, tinted by their own card. */
.admin-dashboard .dashboard-live-card .card-header h5 > i.bi,
.admin-dashboard .dashboard-live-card .card-header > div > i.bi {
    transition: transform .24s var(--dash-ease), background .24s var(--dash-ease), box-shadow .24s var(--dash-ease);
}
.admin-dashboard .dashboard-live-card canvas { transition: filter .3s var(--dash-ease); }

/* Mode toggles: hover tint + icon pop, active keeps a soft accent glow. */
.admin-dashboard .card-header .btn-group .btn {
    position: relative;
    transition: transform .18s var(--dash-ease), box-shadow .22s var(--dash-ease),
                background .22s var(--dash-ease), color .22s var(--dash-ease), border-color .22s var(--dash-ease);
}
.admin-dashboard .card-header .btn-group .btn i { display: inline-block; transition: transform .22s var(--dash-ease); }
.admin-dashboard .card-header .btn-group .btn.active { box-shadow: 0 6px 14px -7px rgba(var(--card-accent), .7); }
.admin-dashboard .card-header .btn-group .btn:focus-visible,
.admin-dashboard #btnNatureRefresh:focus-visible { outline: 2px solid rgb(var(--card-accent)); outline-offset: 2px; }

/* Manual refresh gets its own gentle nudge (the click spin is unchanged). */
.admin-dashboard #btnNatureRefresh { transition: transform .2s var(--dash-ease), box-shadow .2s var(--dash-ease); }
.admin-dashboard #btnNatureRefresh i { display: inline-block; transition: transform .25s var(--dash-ease); }

/* LIVE badge: still in its resting state. The existing dot pulse already
   says "live"; no new animation starts on page load. */
.admin-dashboard .nature-live-badge {
    transition: transform .2s var(--dash-ease), box-shadow .2s var(--dash-ease), opacity .3s;
}

/* Search focus: a coloured ring and a search glyph that leans in. */
.admin-dashboard #natureSearchInput {
    transition: box-shadow .25s var(--dash-ease), background .25s var(--dash-ease), transform .25s var(--dash-ease);
}
.admin-dashboard .position-relative:has(> #natureSearchInput) > i.bi-search {
    transition: transform .25s var(--dash-ease), color .25s var(--dash-ease);
}
.admin-dashboard #natureSearchInput:focus {
    outline: none;
    background: var(--dash-surface) !important;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .14), 0 6px 16px -8px rgba(37, 99, 235, .6);
    transform: translateY(-1px);
}
.admin-dashboard .position-relative:has(> #natureSearchInput:focus) > i.bi-search {
    color: var(--dash-blue) !important;
    transform: translateY(-50%) translateX(3px) scale(1.15);
}

/* Chips, legend rows and breakdown rows land in their final position
   immediately. Their only motion is on hover — no stagger, no delay, and
   nothing caught mid-flight if you navigate away mid-refresh. */

.admin-dashboard .nature-kpi-chip {
    transition: transform .2s var(--dash-ease), box-shadow .2s var(--dash-ease), border-color .2s;
}
.admin-dashboard .nature-kpi-chip i,
.admin-dashboard .nature-legend-dot,
.admin-dashboard .secondary-breakdown-dot { display: inline-block; transition: transform .2s var(--dash-ease), box-shadow .2s; }
.admin-dashboard .nature-legend-row {
    transition: background .18s var(--dash-ease), transform .18s var(--dash-ease), box-shadow .18s var(--dash-ease);
}
.admin-dashboard .secondary-breakdown-row {
    transition: transform .2s var(--dash-ease), box-shadow .2s var(--dash-ease), background .2s var(--dash-ease);
}

/* Doughnuts breathe outward a touch when you point at them. */
.admin-dashboard [data-dashboard-chart-shell="nature-doughnut"],
.admin-dashboard [data-dashboard-chart-shell="secondary"] {
    transition: transform .3s var(--dash-ease), filter .3s var(--dash-ease);
}

@media (hover: hover) and (prefers-reduced-motion: no-preference) {
    .admin-dashboard .dashboard-live-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 38px -18px rgba(var(--card-accent), .55),
                    0 0 0 1px rgba(var(--card-accent), .16) !important;
    }
    .admin-dashboard .dashboard-live-card:hover::after { animation: dash-card-sweep 900ms var(--dash-ease) 1 both; }
    .admin-dashboard .dashboard-live-card:hover canvas { filter: saturate(1.08); }
    .admin-dashboard .dashboard-live-card:hover .card-header h5 > i.bi,
    .admin-dashboard .dashboard-live-card:hover .card-header > div > i.bi {
        transform: scale(1.12) rotate(-6deg);
        background: rgba(var(--card-accent), .16);
        box-shadow: 0 6px 14px -6px rgba(var(--card-accent), .5);
    }
    .admin-dashboard .card-header .btn-group .btn:not(.active):hover {
        transform: translateY(-2px);
        background: rgba(var(--card-accent), .08);
        border-color: rgba(var(--card-accent), .4);
        color: rgb(var(--card-accent));
    }
    .admin-dashboard .card-header .btn-group .btn:hover i { transform: scale(1.14) rotate(-4deg); }
    .admin-dashboard #btnNatureRefresh:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px -8px rgba(var(--card-accent), .6);
    }
    .admin-dashboard #btnNatureRefresh:hover i { transform: rotate(40deg) scale(1.12); }
    .admin-dashboard .nature-live-badge:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px -4px rgba(22, 163, 74, .5);
    }
    .admin-dashboard .nature-kpi-chip:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px -10px rgba(37, 99, 235, .45);
        border-color: rgba(37, 99, 235, .35);
    }
    .admin-dashboard .nature-kpi-chip:hover i { transform: scale(1.15) rotate(-6deg); }
    .admin-dashboard .nature-legend-row:hover {
        transform: translateX(4px);
        box-shadow: inset 3px 0 0 var(--dash-blue);
    }
    .admin-dashboard .nature-legend-row:hover .nature-legend-dot {
        transform: scale(1.35);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, .18);
    }
    .admin-dashboard .secondary-breakdown-row:hover {
        transform: translateX(4px);
        box-shadow: 0 8px 16px -10px rgba(15, 23, 42, .5), inset 3px 0 0 var(--dash-blue);
    }
    .admin-dashboard .secondary-breakdown-row:hover .secondary-breakdown-dot { transform: scale(1.4); }
    .admin-dashboard [data-dashboard-chart-shell="nature-doughnut"]:hover,
    .admin-dashboard [data-dashboard-chart-shell="secondary"]:hover {
        transform: scale(1.03);
        filter: drop-shadow(0 10px 16px rgba(var(--card-accent), .22));
    }
}

@media (prefers-reduced-motion: reduce) {
    .admin-dashboard .dashboard-live-card::after { display: none !important; }
}
@media print {
    .admin-dashboard .dashboard-live-card::after { display: none !important; }
}

/* ════════════════════════════════════════════════════════════════════
   ALIVE — POINTER LIGHT ON ANALYTICS CARDS

   Hover-only, so nothing paints on load. The glow borrows the card's own
   --card-accent token, keeping light and dark themes in sync. Motion is
   suppressed for reduced-motion users and never printed.
   ════════════════════════════════════════════════════════════════════ */
@media (hover: hover) and (prefers-reduced-motion: no-preference) {
    .admin-dashboard .dashboard-live-card {
        --mouse-x: 50%;
        --mouse-y: 50%;
        background-image: radial-gradient(
            circle 240px at var(--mouse-x) var(--mouse-y),
            rgba(var(--card-accent), .10),
            transparent 70%
        );
    }
}
@media (prefers-reduced-motion: reduce), print {
    .admin-dashboard .dashboard-live-card { background-image: none !important; }
}

/* ════════════════════════════════════════════════════════════════════
   CALM SURFACES

   The dashboard keeps its coloured accents, but decorative idle motion
   is reserved for interaction. The old travelling edge light and floating
   summary chips made a full page of cards feel busy while the user was
   trying to read the figures.
   ════════════════════════════════════════════════════════════════════ */
@media (prefers-reduced-motion: reduce), print {
    .admin-dashboard .dashboard-live-card::before {
        background-position: 0 0 !important;
    }
    .admin-dashboard .nature-kpi-chip { translate: none !important; }
}

/* ════════════════════════════════════════════════════════════════════
   NATURE OF VIOLATION — ONE MOTION, NOT MANY

   The card opts out of the ambient loops above: the top edge settles
   into a static accent, the chips stop floating, and the live/legend
   dots hold still. The single remaining motion is the brief light
   that runs along a bar after it is clicked (drawn from live Chart.js
   geometry, so it follows every resize and breakpoint). Hover feedback
   is untouched.
   ════════════════════════════════════════════════════════════════════ */
.admin-dashboard #natureViolationCard::before {
    animation: none !important;
    background: linear-gradient(90deg, rgba(99, 102, 241, .9), rgba(99, 102, 241, 0) 85%);
    background-position: 0 0 !important;
}
.admin-dashboard #natureViolationCard .nature-kpi-chip {
    animation: none !important;
    translate: none !important;
}
.admin-dashboard #natureViolationCard .nature-live-dot,
.admin-dashboard #natureViolationCard .nature-legend-dot {
    animation: none !important;
}
.admin-dashboard #natureViolationCard .nature-live-dot {
    box-shadow: 0 0 0 3px rgba(22, 163, 74, .16);
}

/* ════════════════════════════════════════════════════════════════════════
   ALIVE — CHART LIVE PULSE

   A DOM marker rides the latest point on the monthly and trend charts. The
   Chart.js plugin only positions it, so the beat itself is pure CSS and
   keeps running while the canvas is idle. The ring is clipped by the chart
   shell, so it stays inside the card at every breakpoint.
   ════════════════════════════════════════════════════════════════════════ */

.admin-dashboard .chart-live-pulse {
    --live-color: var(--dash-indigo);
    position: absolute;
    left: 0;
    top: 0;
    width: 0;
    height: 0;
    z-index: 3;
    pointer-events: none;
    opacity: 0;
    transform: translate3d(-999px, -999px, 0);
    transition: opacity 220ms var(--dash-ease);
    will-change: transform;
}

.admin-dashboard .chart-live-pulse.is-visible { opacity: 1; }

/* Each card owns its live hue; the token resolves on theme change without
   the canvas plugin having to read computed styles on every frame. */
.admin-dashboard .chart-live-pulse[data-chart-live-pulse="monthly"] {
    --live-color: var(--dash-indigo);
}

.admin-dashboard .chart-live-pulse[data-chart-live-pulse="weekly"] {
    /* The clean Weekly Trend concept has no live dot — nothing to pulse. */
    display: none;
    --live-color: var(--dash-green);
}

.admin-dashboard .chart-live-pulse-core,
.admin-dashboard .chart-live-pulse::before,
.admin-dashboard .chart-live-pulse::after {
    position: absolute;
    left: 0;
    top: 0;
    border-radius: 50%;
    transform: translate(-50%, -50%);
}

.admin-dashboard .chart-live-pulse-core {
    width: 11px;
    height: 11px;
    box-sizing: border-box;
    background: var(--live-color);
    border: 2px solid var(--dash-surface);
    box-shadow:
        0 0 0 4px color-mix(in srgb, var(--live-color) 16%, transparent),
        0 0 16px color-mix(in srgb, var(--live-color) 65%, transparent);
    z-index: 2;
}

.admin-dashboard .chart-live-pulse::before,
.admin-dashboard .chart-live-pulse::after {
    content: "";
    width: 15px;
    height: 15px;
    border: 2px solid var(--live-color);
    opacity: 0;
}

@keyframes chart-live-beat {
    0% {
        transform: translate(-50%, -50%) scale(0.45);
        opacity: 0;
    }
    16% { opacity: 0.55; }
    100% {
        transform: translate(-50%, -50%) scale(2);
        opacity: 0;
    }
}

@media (prefers-reduced-motion: no-preference) {
    .admin-dashboard .chart-live-pulse::before {
        animation: chart-live-beat 2.1s cubic-bezier(.22, .61, .36, 1) infinite;
    }
    .admin-dashboard .chart-live-pulse::after {
        animation: chart-live-beat 2.1s cubic-bezier(.22, .61, .36, 1) 1.05s infinite;
    }
}

/* Loading and empty states own the shell; the marker waits for data. */
.admin-dashboard .dashboard-chart-shell:not(.is-loaded) .chart-live-pulse,
.admin-dashboard .dashboard-chart-shell.is-empty .chart-live-pulse {
    opacity: 0 !important;
}

@media (prefers-reduced-motion: reduce) {
    .admin-dashboard .chart-live-pulse {
        transition: none;
    }
    .admin-dashboard .chart-live-pulse::before,
    .admin-dashboard .chart-live-pulse::after {
        animation: none !important;
        opacity: 0 !important;
    }
    .admin-dashboard .chart-live-pulse-core {
        box-shadow: 0 0 0 4px color-mix(in srgb, var(--live-color) 14%, transparent);
    }
}

@media print {
    .admin-dashboard .chart-live-pulse { display: none !important; }
}

/* ── Weekly trend: highlighted pattern dots ─────────────────────────────
   One DOM dot sits on every green revenue point; Chart.js only positions
   them. Each dot is a plain solid green circle — no pulse, no rings and no
   white rim, so the marker stays quiet over the line and bars. */
.admin-dashboard .chart-dots-pattern {
    position: absolute;
    inset: 0;
    z-index: 3;
    pointer-events: none;
    overflow: hidden;
}

.admin-dashboard .chart-dot-pattern {
    --dot-color: var(--dash-green);
    position: absolute;
    width: 8px;
    height: 8px;
    margin: -4px 0 0 -4px;
    border-radius: 50%;
    background: var(--dot-color);
    opacity: 0;
    transition: opacity 220ms var(--dash-ease);
}

.admin-dashboard .dashboard-chart-shell.is-loaded .chart-dot-pattern { opacity: 1; }

@media print {
    .admin-dashboard .chart-dots-pattern { display: none !important; }
}

/* ════════════════════════════════════════════════════════════════════════
   MONTHLY BREAKDOWN — REFERENCE CARD TREATMENT

   Scoped to #monthlyBreakdownCard so the weekly card and the rest of the
   dashboard keep their current look. Every colour is a theme token, so the
   gradient wash, legend swatches and peak callout follow light/dark mode.
   ════════════════════════════════════════════════════════════════════════ */

.admin-dashboard #monthlyBreakdownCard {
    --card-accent: 99, 102, 241;
    overflow: hidden;
}

.admin-dashboard #monthlyBreakdownCard .card-header {
    padding: 1rem 1.15rem 0.55rem !important;
    border-bottom: 0 !important;
}

.admin-dashboard #monthlyBreakdownCard .monthly-chart-heading {
    min-width: 0;
}

.admin-dashboard #monthlyBreakdownCard .monthly-chart-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    flex: 0 0 auto;
    border-radius: 11px;
    background: linear-gradient(145deg, rgba(99, 102, 241, 0.17), rgba(99, 102, 241, 0.07));
    color: var(--dash-indigo);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.7), 0 6px 14px -10px rgba(99, 102, 241, 0.65);
    font-size: 1rem;
    transition: transform 240ms var(--dash-ease), box-shadow 240ms var(--dash-ease);
}

.admin-dashboard #monthlyBreakdownCard .dashboard-chart-title {
    font-size: 1.06rem;
    letter-spacing: -0.01em;
}

.admin-dashboard #monthlyBreakdownCard .monthly-live-badge {
    gap: 6px;
    padding: 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
    color: var(--dash-text);
    font-size: 0.68rem;
    letter-spacing: 0.09em;
}

.admin-dashboard #monthlyBreakdownCard .monthly-live-badge .nature-live-dot {
    width: 8px;
    height: 8px;
    background: var(--dash-chart-red);
    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.12);
}

.admin-dashboard #monthlyBreakdownCard .chart-month-hint {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.28rem 0.3rem 0.28rem 0.7rem;
    border: 1px solid rgba(148, 163, 184, 0.34);
    border-radius: 999px;
    background: var(--dash-surface);
    color: var(--dash-text);
    font-size: 0.66rem;
    font-weight: 800;
    letter-spacing: 0.07em;
    line-height: 1;
    text-transform: uppercase;
    box-shadow: 0 5px 14px -10px rgba(15, 23, 42, 0.55);
    user-select: none;
}

.admin-dashboard #monthlyBreakdownCard .chart-month-hint > .bi-cursor {
    color: var(--dash-muted);
    font-size: 0.72rem;
}

.admin-dashboard #monthlyBreakdownCard .chart-hint-dismiss {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: var(--dash-panel);
    color: var(--dash-muted);
    font-size: 0.56rem;
    line-height: 1;
    transition: background 180ms var(--dash-ease), color 180ms var(--dash-ease),
                transform 180ms var(--dash-ease);
}

.admin-dashboard #monthlyBreakdownCard .chart-hint-dismiss:hover {
    background: rgba(239, 68, 68, 0.12);
    color: var(--dash-chart-red);
    transform: rotate(90deg);
}

.admin-dashboard #monthlyBreakdownCard .chart-hint-dismiss:focus-visible {
    outline: 2px solid var(--dash-indigo);
    outline-offset: 2px;
}

.admin-dashboard #monthlyBreakdownCard .monthly-chart-body {
    padding: 0.1rem 1rem 0.85rem !important;
    background:
        radial-gradient(130% 74% at 50% 0%, rgba(99, 102, 241, 0.075), transparent 64%);
}

.admin-dashboard #monthlyBreakdownCard .monthly-chart-legend {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: clamp(0.75rem, 3vw, 1.9rem);
    padding: 0.1rem 0.25rem 0.45rem;
}

.admin-dashboard #monthlyBreakdownCard .monthly-legend-item {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.25rem 0.35rem;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--dash-text);
    font-size: 0.78rem;
    font-weight: 600;
    line-height: 1.2;
    transition: opacity 200ms var(--dash-ease), background 200ms var(--dash-ease),
                transform 200ms var(--dash-ease);
}

.admin-dashboard #monthlyBreakdownCard .monthly-legend-item:hover {
    background: rgba(99, 102, 241, 0.07);
}

.admin-dashboard #monthlyBreakdownCard .monthly-legend-item[aria-pressed="false"] {
    opacity: 0.38;
}

.admin-dashboard #monthlyBreakdownCard .monthly-legend-item:focus-visible {
    outline: 2px solid var(--dash-indigo);
    outline-offset: 2px;
}

.admin-dashboard #monthlyBreakdownCard .monthly-legend-swatch {
    width: 26px;
    height: 14px;
    flex: 0 0 auto;
    border-radius: 4px;
    background: var(--dash-surface);
}

.admin-dashboard #monthlyBreakdownCard .monthly-legend-swatch.is-issued {
    border: 2px solid var(--dash-indigo);
    background: rgba(99, 102, 241, 0.10);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.5);
}

.admin-dashboard #monthlyBreakdownCard .monthly-legend-swatch.is-paid {
    border: 2px dashed var(--dash-green);
}

.admin-dashboard #monthlyBreakdownCard .monthly-legend-swatch.is-pending {
    border: 2px dotted var(--dash-chart-amber);
}

.admin-dashboard #monthlyBreakdownCard [data-dashboard-chart-shell="monthly"] {
    border-radius: 14px;
    background:
        linear-gradient(180deg,
            rgba(99, 102, 241, 0.095) 0%,
            rgba(99, 102, 241, 0.035) 26%,
            rgba(99, 102, 241, 0) 58%);
}

/* Dark theme keeps the same hierarchy without the light-only white glints. */
html[data-bs-theme="dark"] .admin-dashboard #monthlyBreakdownCard .monthly-chart-icon,
html[data-theme="dark"] .admin-dashboard #monthlyBreakdownCard .monthly-chart-icon {
    background: linear-gradient(145deg, rgba(129, 140, 248, 0.22), rgba(129, 140, 248, 0.08));
    color: #c7d2fe;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.06), 0 8px 18px -12px rgba(0, 0, 0, 0.8);
}

html[data-bs-theme="dark"] .admin-dashboard #monthlyBreakdownCard .monthly-chart-body,
html[data-theme="dark"] .admin-dashboard #monthlyBreakdownCard .monthly-chart-body {
    background:
        radial-gradient(130% 74% at 50% 0%, rgba(129, 140, 248, 0.11), transparent 64%);
}

html[data-bs-theme="dark"] .admin-dashboard #monthlyBreakdownCard [data-dashboard-chart-shell="monthly"],
html[data-theme="dark"] .admin-dashboard #monthlyBreakdownCard [data-dashboard-chart-shell="monthly"] {
    background:
        linear-gradient(180deg,
            rgba(129, 140, 248, 0.13) 0%,
            rgba(129, 140, 248, 0.045) 26%,
            rgba(129, 140, 248, 0) 58%);
}

html[data-bs-theme="dark"] .admin-dashboard #monthlyBreakdownCard .monthly-legend-swatch.is-issued,
html[data-theme="dark"] .admin-dashboard #monthlyBreakdownCard .monthly-legend-swatch.is-issued {
    background: rgba(165, 180, 252, 0.14);
    box-shadow: none;
}

html[data-bs-theme="dark"] .admin-dashboard #monthlyBreakdownCard .chart-month-hint,
html[data-theme="dark"] .admin-dashboard #monthlyBreakdownCard .chart-month-hint {
    border-color: var(--dash-chart-grid);
    background: var(--dash-panel);
    box-shadow: 0 6px 16px -12px rgba(0, 0, 0, 0.9);
}

html[data-bs-theme="dark"] .admin-dashboard #monthlyBreakdownCard .chart-hint-dismiss,
html[data-theme="dark"] .admin-dashboard #monthlyBreakdownCard .chart-hint-dismiss {
    background: rgba(148, 163, 184, 0.14);
    color: var(--dash-muted);
}

@media (hover: hover) and (prefers-reduced-motion: no-preference) {
    .admin-dashboard #monthlyBreakdownCard:hover .monthly-chart-icon {
        transform: translateY(-1px) scale(1.06) rotate(-4deg);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.7), 0 10px 20px -10px rgba(99, 102, 241, 0.75);
    }

    .admin-dashboard #monthlyBreakdownCard .monthly-legend-item:hover {
        transform: translateY(-1px);
    }

    .admin-dashboard #monthlyBreakdownCard .monthly-live-badge:hover {
        transform: none;
        box-shadow: none;
    }
}

@media (max-width: 575.98px) {
    .admin-dashboard #monthlyBreakdownCard .card-header {
        padding: 0.85rem 0.9rem 0.5rem !important;
    }

    .admin-dashboard #monthlyBreakdownCard .dashboard-chart-title {
        font-size: 1rem;
    }

    .admin-dashboard #monthlyBreakdownCard .monthly-chart-body {
        padding: 0.05rem 0.55rem 0.75rem !important;
    }

    .admin-dashboard #monthlyBreakdownCard .monthly-chart-legend {
        gap: 0.55rem;
        padding-bottom: 0.3rem;
    }

    .admin-dashboard #monthlyBreakdownCard .monthly-legend-item {
        gap: 0.35rem;
        font-size: 0.72rem;
    }

    .admin-dashboard #monthlyBreakdownCard .monthly-legend-swatch {
        width: 22px;
        height: 12px;
    }
}

@media print {
    .admin-dashboard #monthlyBreakdownCard .monthly-chart-body,
    .admin-dashboard #monthlyBreakdownCard [data-dashboard-chart-shell="monthly"] {
        background: transparent;
    }
}
</style>

<script>
// ═══ ADMIN ANALYTICS SECTION TOGGLE (ZERO-DELAY & SMOOTH ANIMATION) ═══
(function () {
    const STORAGE_KEY = 'admin_analytics_hidden';
    const section = document.getElementById('adminAnalyticsSection');
    const btn     = document.getElementById('adminAnalyticsToggleBtn');
    const icon    = document.getElementById('adminAnalyticsToggleIcon');
    const text    = document.getElementById('adminAnalyticsToggleText');
    const pill    = document.getElementById('adminAnalyticsVisiblePill');

    if (!section || !btn) return;

    // Direct landing or clicking on Dashboard resets hidden state so the dashboard opens visibly with no delay
    try {
        localStorage.removeItem(STORAGE_KEY);
    } catch(e) {}

    function setHidden(hidden, animate) {
        if (hidden) {
            section.classList.add('analytics-collapsed');
            if (icon) icon.className = 'bi bi-eye me-1';
            if (text) text.textContent = 'Show';
            if (pill) {
                pill.textContent = 'Hidden';
                pill.classList.add('hidden-state');
            }
            btn.classList.add('is-hidden');
            try { localStorage.setItem(STORAGE_KEY, '1'); } catch(e) {}
        } else {
            section.classList.remove('analytics-collapsed');
            if (icon) icon.className = 'bi bi-eye-slash me-1';
            if (text) text.textContent = 'Hide';
            if (pill) {
                pill.textContent = '';
                pill.classList.remove('hidden-state');
            }
            btn.classList.remove('is-hidden');
            try { localStorage.removeItem(STORAGE_KEY); } catch(e) {}

            // One resize on the next frame is enough for crisp chart bounds.
            window.requestAnimationFrame(function () {
                window.dispatchEvent(new Event('resize'));
            });
        }
    }

    // Always start visible immediately without flash or delay
    setHidden(false, false);

    // Interactive animated click
    btn.addEventListener('click', function () {
        const isCollapsed = section.classList.contains('analytics-collapsed');
        setHidden(!isCollapsed, true);
    });

    // ═══ POINTER LIGHT: ONE DELEGATED, rAF-THROTTLED HANDLER ═══
    // Replaces per-card mousemove listeners: at most one style write per
    // frame, no matter how many cards are visible. Skipped for reduced motion.
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const root = document.querySelector('.admin-dashboard');
        const glowTargets = '.dashboard-kpi, .dashboard-live-card';
        let pendingCard = null;
        let pendingPoint = null;
        let glowFrame = 0;

        const paintPointerLight = function () {
            glowFrame = 0;
            if (!pendingCard || !pendingPoint) return;
            const rect = pendingCard.getBoundingClientRect();
            pendingCard.style.setProperty('--mouse-x', (pendingPoint.x - rect.left) + 'px');
            pendingCard.style.setProperty('--mouse-y', (pendingPoint.y - rect.top) + 'px');
            pendingCard = null;
            pendingPoint = null;
        };

        if (root) {
            root.addEventListener('pointermove', function (e) {
                if (e.pointerType === 'touch' || !e.target.closest) return;
                const card = e.target.closest(glowTargets);
                if (!card) return;
                pendingCard = card;
                pendingPoint = { x: e.clientX, y: e.clientY };
                if (!glowFrame) glowFrame = requestAnimationFrame(paintPointerLight);
            }, { passive: true });
        }
    }

    // ═══ KPI SHINE ═══
    // The shine replayed on every in-place return to the dashboard and held a
    // 1500ms cleanup timer. It is purely decorative, so KPI cards now render
    // in their final state immediately and hover feedback remains the only
    // motion on them.
})();
</script>
<?= $this->endSection() ?>
