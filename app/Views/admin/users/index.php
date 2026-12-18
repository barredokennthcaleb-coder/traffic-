<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>User Management - Admin<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
// Keep links origin-relative so the app works on whatever host/port is
// serving it (e.g. localhost:8080) rather than the configured baseURL host.
$routePath = static function (string $route): string {
    $path = parse_url(base_url($route), PHP_URL_PATH);

    return is_string($path) && $path !== '' ? $path : '/' . ltrim($route, '/');
};
$usersPath          = $routePath('users');
?>

<style>
    /* Entrance & Reveal Animations */
    @keyframes fadeSlideUp {
        0% {
            opacity: 0;
            transform: translateY(16px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Content is delivered in place and must be readable on the first frame.
       A finite entrance animation made each section look like it was still
       loading, so the classes are kept for markup compatibility but never
       hold the page back. */
    .anim-fade-up {
        animation: none;
    }

    .anim-delay-1,
    .anim-delay-2,
    .anim-delay-3 { animation-delay: 0s; }

    /* Stats & KPI Cards */
    .stat-chip {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 16px;
        padding: 16px 20px;
        transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1), 
                    box-shadow 0.28s cubic-bezier(0.16, 1, 0.3, 1), 
                    border-color 0.28s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 14px;
        color: inherit;
        position: relative;
        overflow: hidden;
    }

    .stat-chip::before {
        content: '';
        position: absolute;
        inset: 0;
        opacity: 0;
        transition: opacity 0.3s ease;
        pointer-events: none;
        border-radius: 16px;
    }

    .stat-chip:hover {
        transform: translateY(-4px);
        color: inherit;
    }

    /* Total Users Chip */
    .stat-chip.chip-total:hover {
        border-color: #818cf8;
        box-shadow: 0 14px 28px -6px rgba(99, 102, 241, 0.18);
    }
    .stat-chip.chip-total:hover::before {
        background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.1), transparent 70%);
        opacity: 1;
    }
    .stat-chip.chip-total.active {
        border-color: #4f46e5;
        background: linear-gradient(145deg, #eff6ff 0%, #ffffff 100%);
        box-shadow: 0 8px 22px -4px rgba(79, 70, 229, 0.25);
    }

    /* Admin Chip — electric blue */
    .stat-chip.chip-admin:hover {
        border-color: #7fb3ff;
        box-shadow: 0 14px 28px -6px rgba(0, 102, 255, 0.18);
    }
    .stat-chip.chip-admin:hover::before {
        background: radial-gradient(circle at top right, rgba(0, 102, 255, 0.1), transparent 70%);
        opacity: 1;
    }
    .stat-chip.chip-admin.active {
        border-color: #0066ff;
        background: linear-gradient(145deg, #eef4ff 0%, #ffffff 100%);
        box-shadow: 0 8px 22px -4px rgba(0, 102, 255, 0.25);
    }

    /* Enforcer Chip — lime green */
    .stat-chip.chip-enforcer:hover {
        border-color: #bef264;
        box-shadow: 0 14px 28px -6px rgba(132, 204, 22, 0.18);
    }
    .stat-chip.chip-enforcer:hover::before {
        background: radial-gradient(circle at top right, rgba(132, 204, 22, 0.12), transparent 70%);
        opacity: 1;
    }
    .stat-chip.chip-enforcer.active {
        border-color: #84cc16;
        background: linear-gradient(145deg, #f7fee7 0%, #ffffff 100%);
        box-shadow: 0 8px 22px -4px rgba(132, 204, 22, 0.25);
    }

    .stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        flex-shrink: 0;
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .stat-chip:hover .stat-icon {
        transform: scale(1.12) rotate(-4deg);
    }

    /* Primary Action Button */
    .btn-add-user {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        border: none;
        color: #ffffff;
        font-weight: 600;
        border-radius: 12px;
        /* On a tablet the header is a row inside the already-narrow content
           column; keep the label on one line instead of stacking three. */
        white-space: nowrap;
        flex: 0 0 auto;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
    }

    .btn-add-user:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(37, 99, 235, 0.42);
        color: #ffffff;
    }

    .btn-add-user:active {
        transform: translateY(1px) scale(0.98);
    }

    /* Filter Toolbar */
    .filter-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 16px;
        box-shadow: 0 4px 18px -4px rgba(15, 23, 42, 0.05);
        transition: box-shadow 0.25s ease;
    }

    .search-input-wrap {
        position: relative;
    }

    .search-input-wrap i.search-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-subtle, #5c6b80);
        pointer-events: none;
        font-size: 0.95rem;
        transition: color 0.2s ease;
    }

    .search-input-wrap .form-control {
        padding-left: 42px;
        padding-right: 36px;
        height: 44px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        font-size: 0.9rem;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .search-input-wrap .form-control:focus {
        background-color: #ffffff;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    }

    .search-input-wrap .form-control:focus ~ i.search-icon {
        color: #3b82f6;
    }

    .search-clear-btn {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        color: var(--text-subtle, #5c6b80);
        cursor: pointer;
        padding: 4px;
        display: none;
        transition: color 0.18s, transform 0.18s;
    }

    .search-clear-btn:hover {
        color: #475569;
        transform: translateY(-50%) scale(1.15);
    }

    .role-select {
        height: 44px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        font-size: 0.9rem;
        font-weight: 500;
        color: #334155;
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .role-select:focus {
        background-color: #ffffff;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    }

    .btn-reset-filter {
        height: 44px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.88rem;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .btn-reset-filter:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #0f172a;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
    }

    .btn-reset-filter i {
        display: inline-block;
        transition: transform 0.45s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .btn-reset-filter:hover i {
        transform: rotate(180deg);
    }

    /* Table Container & Row Styling */
    .users-table-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 20px;
        box-shadow: 0 10px 30px -10px rgba(15, 23, 42, 0.08);
        overflow: hidden;
    }

    .table thead th {
        background: #f8fafc;
        color: #64748b;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        padding: 14px 18px;
        border-bottom: 1px solid #e2e8f0;
    }

    .table tbody td {
        padding: 15px 18px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.9rem;
    }

    .table tbody tr:last-child td {
        border-bottom: none;
    }

    .user-row {
        transition: background-color 0.22s ease, box-shadow 0.22s ease;
    }

    .user-row:hover {
        background-color: rgba(59, 130, 246, 0.04) !important;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.9rem;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.07);
        transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.25s ease;
    }

    .user-row:hover .user-avatar {
        transform: scale(1.08);
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.12);
    }

    /* Role Badges */
    .role-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        transition: transform 0.2s ease;
    }

    .role-pill:hover {
        transform: scale(1.05);
    }

    .role-pill.admin {
        background: rgba(0, 102, 255, 0.1);
        color: #0066ff;
        border: 1px solid rgba(0, 102, 255, 0.2);
    }

    .role-pill.enforcer {
        background: rgba(132, 204, 22, 0.14);
        color: #4d7c0f;
        border: 1px solid rgba(132, 204, 22, 0.28);
    }

    /* Status Pills with Pulse */
    @keyframes pulseGreen {
        0% {
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.6);
        }
        70% {
            box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
        }
    }

    .status-dot-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .status-dot-pill.active {
        background: #ecfdf5;
        color: #059669;
        border: 1px solid rgba(16, 185, 129, 0.25);
    }

    .status-dot-pill.active .dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #10b981;
        animation: pulseGreen 2.2s infinite;
    }

    .status-dot-pill.inactive {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }

    .status-dot-pill.inactive .dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: var(--text-subtle, #5c6b80);
    }

    /* Enforcer duty status — read-only. The enforcer sets it in the officer
       portal; the admin list only displays (and live-refreshes) the value. */
    @keyframes pulseAmber {
        0%   { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.55); }
        70%  { box-shadow: 0 0 0 6px rgba(245, 158, 11, 0); }
        100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
    }

    .duty-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid transparent;
        background: none;
        font-family: inherit;
        cursor: default;
        user-select: none;
    }

    .duty-status-pill .dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .duty-status-pill.active-patrol {
        background: #ecfdf5;
        color: #059669;
        border-color: rgba(16, 185, 129, 0.25);
    }
    .duty-status-pill.active-patrol .dot {
        background-color: #10b981;
        animation: pulseGreen 2.2s infinite;
    }

    .duty-status-pill.on-break {
        background: #fffbeb;
        color: #b45309;
        border-color: rgba(245, 158, 11, 0.3);
    }
    .duty-status-pill.on-break .dot {
        background-color: #f59e0b;
        animation: pulseAmber 2.2s infinite;
    }

    .duty-status-pill.off-duty {
        background: #f1f5f9;
        color: #64748b;
        border-color: #e2e8f0;
    }
    .duty-status-pill.off-duty .dot {
        background-color: #94a3b8;
    }

    /* Field Status dialog (same three choices the enforcer sees) */
    .duty-status-swal {
        max-width: 430px !important;
        padding: 1.2rem 1rem 0.9rem !important;
        border-radius: 20px !important;
    }
    .duty-status-swal-title {
        display: flex !important;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.2rem;
        width: 100%;
        padding: 0 0.1rem 0.8rem !important;
        border-bottom: 1px solid #e2e8f0;
        text-align: left !important;
    }
    .duty-status-title-kicker {
        color: #64748b;
        font-size: 0.64rem;
        font-weight: 700;
        letter-spacing: 0.06em;
    }
    .duty-status-title-main {
        color: #0f172a;
        font-size: 0.9rem;
        font-weight: 800;
    }
    .duty-status-title-main i {
        color: #0066ff;
        margin-right: 0.2rem;
    }
    .duty-status-swal-html {
        margin: 0.75rem 0 0 !important;
        text-align: left !important;
    }
    .duty-status-swal-options {
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }
    .duty-status-swal-options .duty-option {
        display: flex;
        align-items: center;
        gap: 0.7rem;
        width: 100%;
        min-height: 54px;
        padding: 0.6rem 0.7rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        background: #fff;
        font: inherit;
        color: inherit;
        text-align: left;
        cursor: pointer;
        transition: border-color 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
    }
    .duty-status-swal-options .duty-option:hover {
        border-color: #bfdbfe;
        background: #f8fafc;
        transform: translateY(-1px);
    }
    .duty-status-swal-options .duty-option.is-selected {
        border-color: #0066ff;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.12);
    }
    .duty-status-swal-options .duty-option.is-selected .fw-bold {
        color: #0052cc !important;
    }
    .duty-option-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        flex-shrink: 0;
        background: #10b981;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
    }
    .duty-dot-on-break {
        background: #ca8a04;
        box-shadow: 0 0 0 4px rgba(202, 138, 4, 0.15);
    }
    .duty-dot-off-duty {
        background: #94a3b8;
        box-shadow: 0 0 0 4px rgba(148, 163, 184, 0.18);
    }
    .duty-option-check {
        color: #0066ff;
        opacity: 0;
        transform: scale(0.7);
        transition: opacity 0.18s ease, transform 0.18s ease;
    }
    .duty-status-swal-options .duty-option.is-selected .duty-option-check {
        opacity: 1;
        transform: scale(1);
    }
    .duty-status-swal-note {
        display: block;
        margin-top: 0.8rem;
        color: #64748b;
        font-size: 0.7rem;
    }

    /* Action Buttons with Vibrant Hover Glow */
    .action-btn {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #64748b;
        transition: all 0.24s cubic-bezier(0.34, 1.56, 0.64, 1);
        text-decoration: none;
    }

    .action-btn i {
        font-size: 0.95rem;
        transition: transform 0.2s ease;
    }

    .action-btn:hover {
        transform: translateY(-3px) scale(1.08);
    }

    .action-btn.btn-view:hover {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.35);
    }

    .action-btn.btn-edit:hover {
        background: #4f46e5;
        border-color: #4f46e5;
        color: #ffffff;
        box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
    }

    .action-btn.btn-reset:hover {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
        box-shadow: 0 6px 16px rgba(217, 119, 6, 0.35);
    }

    .action-btn.btn-delete:hover {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
        box-shadow: 0 6px 16px rgba(220, 38, 38, 0.35);
    }

    .action-btn:active {
        transform: translateY(0) scale(0.96);
    }

    /* Mobile Cards */
    .user-mobile-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px;
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease;
    }

    .user-mobile-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.07);
    }

    /* Mobile card actions: two deliberate tiers instead of one row that
       wraps into a ragged tail. View/Edit share the top row; the account
       tools sit in an even grid below and wrap to two rows on narrow
       phones rather than clipping their labels. Labels stay visible and
       every tile is at least 44px tall. */
    .user-card-actions {
        display: flex;
        flex-direction: column;
        gap: 0.55rem;
    }
    .user-card-actions-primary {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.55rem;
    }
    .user-card-actions-primary > :only-child {
        grid-column: 1 / -1;
    }
    .user-card-actions-secondary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(76px, 1fr));
        gap: 0.5rem;
    }
    .user-card-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        min-width: 0;
        min-height: 44px;
        padding: 0.45rem 0.5rem;
        border: 1px solid transparent;
        border-radius: 10px;
        font-size: 0.78rem;
        font-weight: 700;
        line-height: 1.15;
        text-align: center;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.18s ease, border-color 0.18s ease,
                    color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
    }
    .user-card-btn i {
        flex-shrink: 0;
        font-size: 0.95rem;
        line-height: 1;
    }
    .user-card-btn span {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .user-card-btn:active {
        transform: translateY(1px);
    }
    .user-card-btn--view {
        border-color: #a5f3fc;
        background: #ecfeff;
        color: #0e7490;
    }
    .user-card-btn--view:hover,
    .user-card-btn--view:focus-visible {
        border-color: #0891b2;
        background: #0891b2;
        color: #ffffff;
    }
    .user-card-btn--edit {
        border-color: #bfdbfe;
        background: #eff6ff;
        color: #1d4ed8;
    }
    .user-card-btn--edit:hover,
    .user-card-btn--edit:focus-visible {
        border-color: #2563eb;
        background: #2563eb;
        color: #ffffff;
    }
    .user-card-btn--password {
        border-color: #ddd6fe;
        background: #f5f3ff;
        color: #6d28d9;
    }
    .user-card-btn--password:hover,
    .user-card-btn--password:focus-visible {
        border-color: #7c3aed;
        background: #7c3aed;
        color: #ffffff;
    }
    .user-card-btn--delete {
        border-color: #fecaca;
        background: #fef2f2;
        color: #b91c1c;
    }
    .user-card-btn--delete:hover,
    .user-card-btn--delete:focus-visible {
        border-color: #dc2626;
        background: #dc2626;
        color: #ffffff;
    }
    /* The three smaller tools keep their full words on a phone: icon above,
       label below, so nothing reads as a cryptic "Pass..." stub. */
    .user-card-actions-secondary .user-card-btn {
        flex-direction: column;
        gap: 0.15rem;
        min-height: 52px;
        padding: 0.4rem 0.3rem;
        font-size: 0.72rem;
    }
    .user-card-actions-secondary .user-card-btn i {
        font-size: 1rem;
    }

    /* Results are swapped in place by fetch(), so the page never reloads.
       aria-busy + a faint fade give immediate feedback without a layout jump. */
    #usersResults {
        transition: opacity 0.14s ease;
    }
    #usersResults[aria-busy="true"] {
        opacity: 0.55;
        pointer-events: none;
    }
    .visually-hidden {
        position: absolute !important;
        width: 1px; height: 1px;
        padding: 0; margin: -1px;
        overflow: hidden; clip: rect(0, 0, 0, 0);
        white-space: nowrap; border: 0;
    }
    /* Keyboard focus must always be visible on custom controls. */
    .btn:focus-visible, .action-btn:focus-visible, a:focus-visible,
    button:focus-visible, select:focus-visible, input:focus-visible {
        outline: 3px solid rgba(0, 102, 255, 0.55);
        outline-offset: 2px;
    }
    /* 44px minimum hit area for every icon-only control. */
    .action-btn { width: 44px; height: 44px; }
    #mobileUsersRegion .btn { min-height: 44px; min-width: 44px; }
    .dropdown-item.btn-change-password,
    .dropdown-item.btn-delete-user {
        cursor: pointer;
    }
    /* The row action menu is portalled to <body> and positioned explicitly
       from the three-dots button (see the show.bs.dropdown handler). Fixed
       coordinates override Popper so the menu appears in one place — right at
       the button — with no flash or jump. Above the fixed sidebar (1000/1001),
       below Bootstrap modals (1055). */
    .dropdown-menu.user-actions-menu {
        position: fixed !important;
        left: var(--action-menu-left, 0) !important;
        top: var(--action-menu-top, 0) !important;
        right: auto !important;
        bottom: auto !important;
        margin: 0 !important;
        transform: none !important;
        z-index: 1040 !important;
    }
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
            scroll-behavior: auto !important;
        }
    }

    /* ── Add New User modal ───────────────────────────────────────────
       Quick Gmail registration. The admin sets a password from the user's row
       actions after the account is created. */
    .add-user-modal .modal-header {
        align-items: flex-start;
        padding: 1.2rem 1.6rem 0.85rem;
    }
    .add-user-modal .modal-body {
        padding: 1rem 1.6rem 1.35rem;
    }
    .add-user-modal .modal-footer {
        padding: 0.85rem 1.6rem;
    }
    .add-user-modal .modal-title {
        color: var(--text-strong);
        letter-spacing: -0.01em;
    }
    /* Keep the dialog inside the viewport and pin the action bar while the
       optional profile fields scroll. This keeps Confirm & Register visible
       on laptops and small screens. */
    .add-user-modal .modal-dialog,
    .add-user-modal .modal-content,
    .add-user-modal #addUserForm {
        max-height: calc(100vh - 2rem);
        max-height: calc(100dvh - 2rem);
    }
    .add-user-modal #addUserForm {
        display: flex;
        flex-direction: column;
        min-height: 0;
    }
    .add-user-modal #addUserForm > .modal-header,
    .add-user-modal #addUserForm > .modal-footer {
        flex: 0 0 auto;
    }
    .add-user-modal #addUserForm > .modal-body {
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
    }
    .add-user-modal #addUserForm > .modal-footer {
        position: relative;
        z-index: 2;
        box-shadow: 0 -8px 20px rgba(15, 23, 42, 0.06);
    }
    .add-user-modal #addUserSuccess {
        max-height: calc(100vh - 2rem);
        max-height: calc(100dvh - 2rem);
        overflow-y: auto;
    }
    .add-user-subtitle {
        color: var(--text-muted);
        font-size: 0.82rem;
        line-height: 1.5;
        max-width: 620px;
    }
    .add-user-email-help {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.35rem;
    }
    .add-user-email-hint {
        color: var(--text-muted);
        font-size: 0.74rem;
        line-height: 1.45;
    }
    .add-user-inline-link {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.1rem 0.15rem;
        border-radius: 4px;
        color: #2563eb;
        font-size: 0.76rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }
    .add-user-inline-link:hover {
        color: #1d4ed8;
        text-decoration: underline;
    }
    .add-user-inline-link:focus-visible {
        outline: 3px solid rgba(59, 130, 246, 0.4);
        outline-offset: 2px;
    }
    [data-bs-theme="dark"] .add-user-inline-link {
        color: #93c5fd;
    }
    .add-user-step {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        margin: 1.15rem 0 0.6rem;
    }
    #addUserErrors + .add-user-step {
        margin-top: 0.1rem;
    }
    .add-user-step-text {
        color: var(--text-strong);
        font-size: 0.88rem;
        font-weight: 700;
    }
    .add-user-step-num {
        display: grid;
        flex: 0 0 auto;
        place-items: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #e8f0ff;
        color: #1d4ed8;
        font-size: 0.72rem;
        font-weight: 800;
    }
    .add-user-step-num--sm {
        width: 22px;
        height: 22px;
        font-size: 0.68rem;
    }
    [data-bs-theme="dark"] .add-user-step-num {
        background: rgba(59, 130, 246, 0.2);
        color: #93c5fd;
    }
    .add-user-modal .form-label {
        margin-bottom: 0.3rem;
        color: var(--text-body);
        font-size: 0.78rem;
        font-weight: 600;
    }
    .add-user-modal .form-control,
    .add-user-modal .form-select {
        min-height: 42px;
        border-radius: 10px;
    }
    .add-user-modal .form-text {
        color: var(--text-muted);
        font-size: 0.74rem;
    }
    .add-user-modal .input-group-text {
        border-color: var(--border-soft);
        color: var(--text-muted);
    }

    /* Optional account e-signature inside the Add New User modal. */
    .add-user-signature-panel {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem;
        border: 1px solid var(--border-soft);
        border-radius: 12px;
        background: rgba(148, 163, 184, 0.06);
    }
    .add-user-signature-preview {
        display: flex;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        width: 190px;
        min-height: 64px;
        padding: 0.35rem;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
    }
    .add-user-signature-preview img {
        max-width: 100%;
        max-height: 56px;
        object-fit: contain;
    }
    .add-user-signature-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }
    #addUserSigCanvas {
        display: block;
        width: 100%;
        max-width: 520px;
        height: auto;
        margin: 0 auto;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        cursor: crosshair;
        touch-action: none;
    }
    [data-bs-theme="dark"] .add-user-signature-preview,
    [data-bs-theme="dark"] #addUserSigCanvas {
        background: #0f172a;
    }
    @media (max-width: 575.98px) {
        .add-user-signature-preview {
            width: 100%;
        }
    }

    /* Role cards — native radios keep keyboard + screen-reader semantics. */
    .add-user-role-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.65rem;
    }
    .add-user-role-option {
        margin: 0;
    }
    .add-user-role-input {
        position: absolute;
        width: 1px;
        height: 1px;
        margin: -1px;
        padding: 0;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }
    .add-user-role-card {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        height: 100%;
        padding: 0.8rem 0.95rem;
        border: 1.5px solid var(--border-soft);
        border-radius: 12px;
        background: var(--surface-card);
        cursor: pointer;
        transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }
    .add-user-role-card:hover {
        border-color: #93c5fd;
        transform: translateY(-1px);
    }
    .add-user-role-input:checked + .add-user-role-card {
        border-color: #3b82f6;
        background: linear-gradient(145deg, #eff6ff 0%, var(--surface-card) 100%);
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.13);
    }
    .add-user-role-input:focus-visible + .add-user-role-card {
        outline: 3px solid rgba(59, 130, 246, 0.4);
        outline-offset: 2px;
    }
    .add-user-role-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.1rem;
    }
    .add-user-role-icon {
        display: grid;
        place-items: center;
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background: #eff6ff;
        color: #2563eb;
        font-size: 0.95rem;
    }
    .add-user-role-check {
        display: grid;
        place-items: center;
        width: 19px;
        height: 19px;
        border-radius: 50%;
        background: #3b82f6;
        color: #fff;
        font-size: 0.7rem;
        opacity: 0;
        transform: scale(0.7);
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .add-user-role-input:checked + .add-user-role-card .add-user-role-check {
        opacity: 1;
        transform: scale(1);
    }
    .add-user-role-title {
        color: var(--text-strong);
        font-size: 0.88rem;
        font-weight: 700;
        line-height: 1.25;
    }
    .add-user-role-desc {
        color: var(--text-muted);
        font-size: 0.74rem;
        line-height: 1.35;
    }
    [data-bs-theme="dark"] .add-user-role-input:checked + .add-user-role-card {
        background: rgba(59, 130, 246, 0.16);
    }
    [data-bs-theme="dark"] .add-user-role-icon {
        background: rgba(59, 130, 246, 0.18);
        color: #93c5fd;
    }

    /* Optional profile toggle — a full-width button-like label backed by a
       real checkbox, so clicking, keyboard focus, and screen readers all
       behave the way they should. */
    .add-user-optional {
        margin-top: 1.15rem;
    }
    .add-user-profile-checkbox {
        position: absolute;
        width: 1px;
        height: 1px;
        margin: -1px;
        padding: 0;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }
    .add-user-profile-toggle {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        width: 100%;
        padding: 0.65rem 0.8rem;
        border: 1px solid var(--border-soft);
        border-radius: 12px;
        background: var(--surface-muted);
        cursor: pointer;
        transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
    }
    .add-user-profile-toggle:hover {
        border-color: #93c5fd;
        background: rgba(59, 130, 246, 0.04);
    }
    .add-user-profile-checkbox:checked + .add-user-profile-toggle {
        border-color: #93c5fd;
        background: linear-gradient(145deg, rgba(59, 130, 246, 0.07), var(--surface-card));
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
    .add-user-profile-checkbox:focus-visible + .add-user-profile-toggle {
        outline: 3px solid rgba(59, 130, 246, 0.4);
        outline-offset: 2px;
    }
    .add-user-profile-check {
        display: grid;
        flex: 0 0 auto;
        place-items: center;
        width: 24px;
        height: 24px;
        border: 1.5px solid #cbd5e1;
        border-radius: 7px;
        background: var(--surface-card);
        color: transparent;
        transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease;
    }
    .add-user-profile-checkbox:checked + .add-user-profile-toggle .add-user-profile-check {
        border-color: #2563eb;
        background: #2563eb;
        color: #fff;
    }
    .add-user-profile-toggle-text {
        flex: 1 1 auto;
        min-width: 0;
    }
    .add-user-profile-toggle-title {
        display: block;
        color: var(--text-strong);
        font-size: 0.86rem;
        font-weight: 700;
        line-height: 1.3;
    }
    .add-user-profile-toggle-hint {
        display: block;
        color: var(--text-muted);
        font-size: 0.74rem;
        line-height: 1.35;
    }
    .add-user-profile-chevron {
        flex: 0 0 auto;
        color: var(--text-muted);
        transition: transform 0.2s ease;
    }
    .add-user-profile-checkbox:checked + .add-user-profile-toggle .add-user-profile-chevron {
        transform: rotate(180deg);
    }
    .add-user-profile-fields {
        min-width: 0;
        margin: 0;
        padding: 0;
        border: 0;
    }
    [data-bs-theme="dark"] .add-user-profile-toggle:hover {
        background: rgba(59, 130, 246, 0.09);
    }
    [data-bs-theme="dark"] .add-user-profile-checkbox:checked + .add-user-profile-toggle {
        background: rgba(59, 130, 246, 0.13);
    }
    [data-bs-theme="dark"] .add-user-profile-check {
        border-color: #475569;
    }

    /* Keep optional profile details in their own subsection so the section
       reads as a deliberate choice instead of one long form. */
    .add-user-subsection + .add-user-subsection {
        margin-top: 1.1rem;
        padding-top: 1rem;
        border-top: 1px solid var(--border-soft);
    }
    .add-user-subsection-title {
        display: flex;
        align-items: center;
        gap: 0.1rem;
        margin-bottom: 0.6rem;
        color: var(--text-strong);
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.055em;
        text-transform: uppercase;
    }
    .add-user-subsection-title i {
        color: #64748b;
        font-size: 0.9rem;
    }
    .add-user-success-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 62px;
        height: 62px;
        border-radius: 50%;
        background: #ecfdf5;
        color: #059669;
        font-size: 1.9rem;
        box-shadow: 0 0 0 8px rgba(16, 185, 129, 0.1);
    }
    .add-user-meta {
        padding: 0.5rem 0.95rem;
        border: 1px solid var(--border-soft);
        border-radius: 12px;
        background: var(--surface-muted);
        text-align: left;
    }
    .add-user-meta > div + div {
        border-top: 1px solid var(--border-soft);
    }
    .add-user-help {
        color: var(--text-muted);
        font-size: 0.76rem;
        line-height: 1.45;
    }

    /* Inline Gmail feedback: availability, typo suggestions, and server errors. */
    .add-user-field-feedback {
        margin-top: 0.4rem;
        font-size: 0.76rem;
        line-height: 1.4;
    }
    .add-user-field-feedback .add-user-feedback-action {
        padding: 0;
        border: 0;
        background: none;
        color: inherit;
        font-weight: 700;
        text-decoration: underline;
        text-underline-offset: 2px;
    }
    .add-user-field-feedback .add-user-feedback-action:focus-visible {
        outline: 3px solid rgba(59, 130, 246, 0.4);
        outline-offset: 2px;
        border-radius: 4px;
    }
    .add-user-error-hint {
        margin-top: 0.45rem;
        font-size: 0.76rem;
        line-height: 1.45;
    }

    .add-user-success-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 0.5rem;
    }

    @media (max-width: 575.98px) {
        .add-user-modal .modal-header,
        .add-user-modal .modal-body,
        .add-user-modal .modal-footer {
            padding-left: 1.1rem;
            padding-right: 1.1rem;
        }
        .add-user-modal .modal-header {
            padding-top: 1rem;
            padding-bottom: 0.75rem;
        }
        .add-user-modal .modal-body {
            padding-top: 0.9rem;
            padding-bottom: 1.1rem;
        }
        .add-user-role-grid {
            grid-template-columns: 1fr;
        }
        .add-user-modal #addUserForm > .modal-footer,
        .add-user-modal #addUserSuccess .modal-footer {
            gap: 0.5rem;
        }
        .add-user-modal #addUserForm > .modal-footer {
            flex-wrap: nowrap;
        }
        .add-user-modal #addUserForm > .modal-footer .btn:first-child {
            flex: 0 0 auto;
        }
        .add-user-modal #addUserForm > .modal-footer .btn:last-child {
            flex: 1 1 auto;
            min-width: 0;
            padding-left: 0.75rem;
            padding-right: 0.75rem;
            font-size: 0.85rem;
        }
        .add-user-modal #addUserSuccess .modal-footer {
            flex-direction: column;
            align-items: stretch;
        }
        .add-user-success-actions {
            width: 100%;
        }
        .add-user-success-actions .btn {
            flex: 1 1 auto;
        }
        .add-user-modal #addUserSuccess .modal-footer .btn:last-child {
            flex: 1 1 auto;
            min-width: 0;
        }
    }
</style>

<div class="container-fluid py-4">
    <!-- Top Page Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 anim-fade-up">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1 rounded-pill" style="font-size: 0.72rem; font-weight: 700;">
                    <i class="bi bi-shield-lock me-1"></i> ACCESS MANAGEMENT
                </span>
            </div>
            <h3 class="fw-bold mb-1 text-dark">User Management</h3>
            <p class="text-muted small mb-0">Manage credentials, permissions, and roles for administrators and traffic enforcers.</p>
        </div>
        <!-- JS opens the quick-registration modal; without JS the href is a
             working link to the full create page. -->
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= esc($usersPath) ?>/create" id="addUserBtn" class="btn btn-add-user px-4 py-2.5 shadow-sm d-inline-flex align-items-center justify-content-center"
               data-bs-toggle="modal" data-bs-target="#addUserModal" aria-controls="addUserModal">
                <i class="bi bi-person-plus-fill me-2 fs-6"></i>
                <span>Add New User</span>
            </a>
        </div>
    </div>

    <!-- Quick Stats Cards (3 Columns: Total Users, Admins, Enforcers) -->
    <?php 
        $currentRole = $selectedRole ?? '';
        $currentDuty = $selectedDuty ?? '';
        $currentSearch = (string) ($selectedSearch ?? '');
        $statsTotal = $stats['total'] ?? count($users);
        $statsAdmin = $stats['admin'] ?? 0;
        $statsEnforcer = $stats['enforcer'] ?? 0;
        $dutyStats = $stats['duty'] ?? [];
        $dutyStatuses = $dutyStatuses ?? ['Active Patrol', 'On Break', 'Off Duty'];

        // One place that maps a saved duty_status to its pill style/label,
        // used by both the table and the mobile cards.
        $dutyMeta = static function (string $status): array {
            return match ($status) {
                'Active Patrol' => ['class' => 'active-patrol', 'label' => 'Active Patrol'],
                'On Break'      => ['class' => 'on-break', 'label' => 'On Break'],
                'Off Duty'      => ['class' => 'off-duty', 'label' => 'Off Duty'],
                default         => ['class' => 'off-duty', 'label' => 'Off Duty'],
            };
        };
    ?>
    <div class="row g-3 mb-4 anim-fade-up anim-delay-1">
        <div class="col-12 col-md-4">
            <a href="<?= esc($usersPath) ?>" class="stat-chip chip-total js-filter-link <?= $currentRole === '' ? 'active' : '' ?>">
                <div class="stat-icon bg-indigo bg-opacity-10 text-primary" style="background: rgba(99, 102, 241, 0.1); color: #4f46e5 !important;">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;">Total Users</div>
                    <div class="fw-bold fs-4 text-dark lh-1 mt-1"><?= esc($statsTotal) ?></div>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-4">
            <a href="<?= esc($usersPath) ?>?role=admin" class="stat-chip chip-admin js-filter-link <?= $currentRole === 'admin' ? 'active' : '' ?>">
                <div class="stat-icon" style="background: rgba(0, 102, 255, 0.1); color: #0066ff;">
                    <i class="bi bi-shield-check"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;">Admins</div>
                    <div class="fw-bold fs-4 text-dark lh-1 mt-1"><?= esc($statsAdmin) ?></div>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-4">
            <a href="<?= esc($usersPath) ?>?role=enforcer" class="stat-chip chip-enforcer js-filter-link <?= $currentRole === 'enforcer' ? 'active' : '' ?>">
                <div class="stat-icon" style="background: rgba(132, 204, 22, 0.14); color: #4d7c0f;">
                    <i class="bi bi-person-badge"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;">Enforcers</div>
                    <div class="fw-bold fs-4 text-dark lh-1 mt-1"><?= esc($statsEnforcer) ?></div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="filter-card p-3 mb-4 anim-fade-up anim-delay-2">
        <form method="GET" action="<?= esc($usersPath) ?>" class="row g-2 align-items-center" id="filterForm">
            <div class="col-12 col-md-6 col-lg-4">
                <div class="search-input-wrap">
                    <label class="visually-hidden" for="searchInput">Search users by username, email or name</label>
                    <i class="bi bi-search search-icon" aria-hidden="true"></i>
                    <input type="search" name="search" id="searchInput" class="form-control" placeholder="Search by username, email, name..." autocomplete="off"
                           value="<?= esc($currentSearch) ?>" aria-describedby="searchHelp">
                    <span id="searchHelp" class="visually-hidden">Searches all users, not only the current page. Results update as you type.</span>
                    <button type="button" id="searchClearBtn" class="search-clear-btn" aria-label="Clear search">
                        <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                <select class="form-select role-select" name="role" id="roleSelect" aria-label="Filter by role">
                    <option value="" <?= $currentRole === '' ? 'selected' : '' ?>>All Roles</option>
                    <option value="admin" <?= $currentRole === 'admin' ? 'selected' : '' ?>>Administrators</option>
                    <option value="enforcer" <?= $currentRole === 'enforcer' ? 'selected' : '' ?>>Traffic Enforcers</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                <select class="form-select role-select" name="duty" id="dutySelect" aria-label="Filter by duty status">
                    <option value="" <?= $currentDuty === '' ? 'selected' : '' ?>>All Duty Statuses</option>
                    <?php foreach ($dutyStatuses as $dutyOption): ?>
                        <option value="<?= esc($dutyOption) ?>" <?= $currentDuty === $dutyOption ? 'selected' : '' ?>>
                            <?= esc($dutyOption) ?> (<?= (int) ($dutyStats[$dutyOption] ?? 0) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-lg-3 d-flex justify-content-sm-end gap-2">
                <a href="<?= esc($usersPath) ?>" class="btn btn-light border btn-reset-filter js-filter-link px-3.5 d-inline-flex align-items-center" data-reset="1">
                    <i class="bi bi-arrow-clockwise me-1.5 fs-6"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Flash Messages -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4 d-flex align-items-center" style="border-radius: 12px;" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div><?= session()->getFlashdata('success') ?></div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4 d-flex align-items-center" style="border-radius: 12px;" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
            <div><?= session()->getFlashdata('error') ?></div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php $registrationErrors = session()->getFlashdata('errors'); ?>
    <?php if (is_array($registrationErrors) && $registrationErrors !== []): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" style="border-radius: 12px;" role="alert" aria-live="assertive">
            <div class="d-flex align-items-center mb-1">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <strong class="small">Please correct the following:</strong>
            </div>
            <ul class="mb-0 ps-4 small">
                <?php foreach ($registrationErrors as $registrationError): ?>
                    <li><?= esc($registrationError) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Users Table Card -->
    <div class="users-table-card anim-fade-up anim-delay-3" id="usersResults" aria-busy="false">
        <?= $this->include('admin/users/_results', [
            'users' => $users,
            'pager' => $pager,
            'usersPath' => $usersPath,
            'dutyMeta' => $dutyMeta,
        ]) ?>
    </div>

<!-- Change Password Modal — the admin sets a new password and hands it to
     the account owner. The change ends every existing session and burns any
     outstanding recovery credential or backup password. -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-header bg-primary bg-opacity-10 border-bottom border-primary border-opacity-25 py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="bi bi-key-fill"></i>
                    </div>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="changePasswordModalTitle">Change Password</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="changePasswordForm" method="POST">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <p class="small text-muted mb-3">
                        Set a new password for <strong id="changePasswordUsername" class="text-dark"></strong>.
                        They will be signed out on every device and must use the new password next time.
                    </p>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-uppercase text-muted" for="changePasswordNew">New password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" name="new_password" id="changePasswordNew"
                                   minlength="10" required autocomplete="new-password"
                                   aria-describedby="changePasswordHelp">
                            <button type="button" class="btn btn-outline-secondary" data-password-toggle="changePasswordNew"
                                    aria-label="Show password" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="form-text" id="changePasswordHelp">At least 10 characters. Hand it to the account owner; they can ask you to change it again.</div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-uppercase text-muted" for="changePasswordConfirm">Confirm new password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" name="confirm_password" id="changePasswordConfirm"
                                   minlength="10" required autocomplete="new-password">
                            <button type="button" class="btn btn-outline-secondary" data-password-toggle="changePasswordConfirm"
                                    aria-label="Show password" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-3">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold shadow text-white" id="changePasswordBtn">
                        <i class="bi bi-key me-1"></i>Save Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add New User Modal — quick Gmail registration.
     Profile details are entirely optional and every field may be left blank.
     After creating the account, the admin sets a password from the user's row
     actions and hands it to the owner. -->
<div class="modal fade add-user-modal" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalTitle"
     aria-describedby="addUserModalDesc" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="addUserForm" method="POST" action="<?= esc($usersPath) ?>/register-gmail">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <div class="pe-3">
                        <h5 class="modal-title fw-bold mb-1" id="addUserModalTitle">Add New User</h5>
                        <p class="add-user-subtitle mb-0" id="addUserModalDesc">
                            Register with Gmail, assign a role, and add only the details you need.
                        </p>
                    </div>
                    <button type="button" class="btn-close" id="addUserCloseBtn" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div id="addUserErrors" class="alert alert-danger border-0 py-2 px-3 d-none" role="alert" aria-live="assertive"></div>

                    <div class="add-user-step">
                        <span class="add-user-step-num" aria-hidden="true">1</span>
                        <span class="add-user-step-text"><span class="visually-hidden">Step 1: </span>Gmail account</span>
                        <span class="text-danger" aria-hidden="true">*</span>
                    </div>
                    <label class="visually-hidden" for="addUserEmail">Gmail address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                        <input type="email" name="email" id="addUserEmail" class="form-control"
                               placeholder="name@gmail.com" required autocomplete="off"
                               inputmode="email" autocapitalize="none" spellcheck="false"
                               aria-describedby="addUserEmailHelp addUserEmailFeedback">
                    </div>
                    <div class="add-user-field-feedback" id="addUserEmailFeedback" aria-live="polite"></div>
                    <div class="add-user-email-help mt-2" id="addUserEmailHelp">
                        <span class="add-user-email-hint">
                            Only <strong>@gmail.com</strong> addresses are accepted. The user signs in with this Gmail
                            address; a username is generated automatically and can be edited later.
                        </span>
                        <a class="add-user-inline-link" href="https://accounts.google.com/signup"
                           target="_blank" rel="noopener">
                            Create a Gmail account <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="add-user-step">
                        <span class="add-user-step-num" aria-hidden="true">2</span>
                        <span class="add-user-step-text"><span class="visually-hidden">Step 2: </span>System role</span>
                        <span class="text-danger" aria-hidden="true">*</span>
                    </div>
                    <div class="add-user-role-grid" role="radiogroup" aria-label="System role">
                        <div class="add-user-role-option">
                            <input class="add-user-role-input" type="radio" name="role" id="addUserRoleEnforcer" value="enforcer" required checked>
                            <label class="add-user-role-card" for="addUserRoleEnforcer">
                                <span class="add-user-role-top">
                                    <span class="add-user-role-icon" aria-hidden="true"><i class="bi bi-person-badge"></i></span>
                                    <span class="add-user-role-check" aria-hidden="true"><i class="bi bi-check2"></i></span>
                                </span>
                                <span class="add-user-role-title">Traffic Enforcer</span>
                                <span class="add-user-role-desc">Issue citations &amp; roadside inspections</span>
                            </label>
                        </div>
                        <div class="add-user-role-option">
                            <input class="add-user-role-input" type="radio" name="role" id="addUserRoleAdmin" value="admin">
                            <label class="add-user-role-card" for="addUserRoleAdmin">
                                <span class="add-user-role-top">
                                    <span class="add-user-role-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></span>
                                    <span class="add-user-role-check" aria-hidden="true"><i class="bi bi-check2"></i></span>
                                </span>
                                <span class="add-user-role-title">Administrator</span>
                                <span class="add-user-role-desc">Full system, reports &amp; staff controls</span>
                            </label>
                        </div>
                    </div>

                    <div id="addUserWorkFields" class="add-user-work-fields">
                        <div class="add-user-step">
                            <span class="add-user-step-num" aria-hidden="true">3</span>
                            <span class="add-user-step-text"><span class="visually-hidden">Step 3: </span>Work assignment</span>
                            <span class="text-muted fw-normal">(optional)</span>
                        </div>
                        <div class="add-user-help mb-2">
                            <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>
                            Give the new enforcer their duty station and assigned place now — it appears on their profile immediately.
                        </div>
                        <div class="row g-2 g-md-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="addUserStation">Assigned Duty Station</label>
                                <input type="text" name="assigned_station" id="addUserStation" class="form-control"
                                       maxlength="255" autocomplete="off" placeholder="e.g. Ceres Terminal, Main Crossing">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="addUserArea">Assigned Place / Area</label>
                                <input type="text" name="assigned_area" id="addUserArea" class="form-control"
                                       list="addUserAreaOptions" maxlength="255" autocomplete="off"
                                       placeholder="e.g. Ceres Terminal">
                                <datalist id="addUserAreaOptions">
                                    <?php foreach (tct_location_options() as $place): ?>
                                        <option value="<?= esc($place) ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>
                    </div>

                    <div class="add-user-optional">
                        <input class="add-user-profile-checkbox" type="checkbox" name="fill_profile" id="addUserFillProfile" value="1" aria-controls="addUserProfileFields">
                        <label class="add-user-profile-toggle" for="addUserFillProfile">
                            <span class="add-user-step-num add-user-step-num--sm" aria-hidden="true">4</span>
                            <span class="add-user-profile-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                            <span class="add-user-profile-toggle-text">
                                <span class="add-user-profile-toggle-title"><span class="visually-hidden">Step 4: </span>User details</span>
                                <span class="add-user-profile-toggle-hint">Only add what you need — every field can stay blank.</span>
                            </span>
                            <i class="bi bi-chevron-down add-user-profile-chevron" aria-hidden="true"></i>
                        </label>

                        <fieldset id="addUserProfileFields" class="add-user-profile-fields mt-3 d-none" disabled>
                            <div class="add-user-subsection">
                                <div class="add-user-subsection-title">
                                    <i class="bi bi-person-vcard me-2" aria-hidden="true"></i>Personal details
                                </div>
                                <div class="add-user-help mb-2">
                                    <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                                    Only add details you are authorized to store. Blank fields stay empty.
                                </div>
                                <div class="row g-2 g-md-3">
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label" for="addUserFirstname">First name</label>
                                        <input type="text" name="firstname" id="addUserFirstname" class="form-control"
                                               maxlength="100" autocomplete="off">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label" for="addUserLastname">Last name</label>
                                        <input type="text" name="lastname" id="addUserLastname" class="form-control"
                                               maxlength="100" autocomplete="off">
                                    </div>
                                    <div class="col-4 col-md-1">
                                        <label class="form-label" for="addUserMiddleInitial">M.I.</label>
                                        <input type="text" name="middle_initial" id="addUserMiddleInitial" class="form-control text-center"
                                               maxlength="10" autocomplete="off">
                                    </div>
                                    <div class="col-8 col-md-3">
                                        <label class="form-label" for="addUserSuffix">Suffix</label>
                                        <input type="text" name="name_suffix" id="addUserSuffix" class="form-control text-center"
                                               maxlength="20" autocomplete="off" placeholder="Jr., Sr., III">
                                    </div>

                                    <div class="col-12 col-sm-5 col-md-4">
                                        <label class="form-label" for="addUserBirthdate">Birthdate</label>
                                        <input type="date" name="birthdate" id="addUserBirthdate" class="form-control">
                                    </div>
                                    <div class="col-6 col-sm-3">
                                        <label class="form-label" for="addUserAge">Age <span class="text-muted fw-normal">(auto)</span></label>
                                        <input type="number" name="age" id="addUserAge" class="form-control"
                                               readonly min="1" max="120" tabindex="-1" placeholder="—">
                                    </div>
                                    <div class="col-12 col-sm-4 col-md-5">
                                        <label class="form-label" for="addUserLicense">Driver's license no.</label>
                                        <input type="text" name="license_number" id="addUserLicense" class="form-control"
                                               placeholder="F02-00-123456" maxlength="50" autocomplete="off">
                                    </div>

                                    <div class="col-12 col-sm-4">
                                        <label class="form-label" for="addUserContact">Contact number</label>
                                        <input type="tel" name="contact_number" id="addUserContact" class="form-control"
                                               maxlength="20" inputmode="tel" autocomplete="off">
                                    </div>
                                    <div class="col-12 col-sm-8">
                                        <label class="form-label" for="addUserAddress">Complete address</label>
                                        <input type="text" name="address" id="addUserAddress" class="form-control"
                                               maxlength="255" autocomplete="off">
                                    </div>
                                </div>
                            </div>
                        </fieldset>
                    </div>

                    <div class="add-user-step">
                        <span class="add-user-step-num" aria-hidden="true">5</span>
                        <span class="add-user-step-text"><span class="visually-hidden">Step 5: </span>E-Signature</span>
                        <span class="text-muted fw-normal">(optional)</span>
                    </div>
                    <div class="add-user-signature-panel">
                        <div class="add-user-signature-preview">
                            <img id="addUserSignaturePreview" src="" alt="Account e-signature preview" style="display:none;">
                            <span id="addUserSignatureEmpty" class="text-muted small text-center">
                                No e-signature set.<br>It auto-applies to citations, reports, and receipts.
                            </span>
                        </div>
                        <div class="add-user-signature-actions">
                            <button type="button" class="btn btn-outline-primary btn-sm fw-semibold"
                                    id="addUserSignatureBtn" data-bs-toggle="modal" data-bs-target="#addUserSignatureModal">
                                <i class="bi bi-pen me-1" aria-hidden="true"></i>
                                <span id="addUserSignatureBtnLabel">Apply E-Signature</span>
                            </button>
                            <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none d-none" id="addUserSigClear">
                                Clear
                            </button>
                        </div>
                        <div class="form-text w-100">
                            Optional. Draw or upload it now; you can change it later on the user's Edit Account page.
                        </div>
                        <input type="hidden" name="signature_image" id="addUserSignatureInput" value="">
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light border px-3" id="addUserCancelBtn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold" id="addUserSubmitBtn">
                        <i class="bi bi-check2-circle me-2"></i>Confirm &amp; Register
                    </button>
                </div>
            </form>

            <!-- Success state: account details only. -->
            <div id="addUserSuccess" class="d-none" role="status" aria-live="polite">
                <div class="modal-body py-4 text-center">
                    <div class="add-user-success-icon mx-auto mb-3"><i class="bi bi-check2-circle" aria-hidden="true"></i></div>
                    <h5 class="fw-bold mb-1">Account registered</h5>
                    <p class="add-user-help mb-3" id="addUserSuccessIntro">
                        Set a password from the account's row actions, then hand it to the owner.
                    </p>

                    <div class="add-user-meta mb-3">
                        <div class="d-flex justify-content-between gap-3 py-1">
                            <span class="text-muted">Username</span>
                            <strong id="addUserSuccessUsername" class="text-dark"></strong>
                        </div>
                        <div class="d-flex justify-content-between gap-3 py-1">
                            <span class="text-muted">Gmail</span>
                            <strong id="addUserSuccessEmail" class="text-dark text-break"></strong>
                        </div>
                        <div class="d-flex justify-content-between gap-3 py-1">
                            <span class="text-muted">Role</span>
                            <strong id="addUserSuccessRole" class="text-dark text-capitalize"></strong>
                        </div>
                        <div class="d-flex justify-content-between gap-3 py-1">
                            <span class="text-muted">Next step</span>
                            <strong id="addUserSuccessSignIn" class="text-dark">Set a password</strong>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-end">
                    <div class="add-user-success-actions">
                        <button type="button" class="btn btn-outline-secondary px-3" id="addUserRegisterAnotherBtn">Register another</button>
                        <button type="button" class="btn btn-primary px-4 fw-bold" id="addUserDoneBtn">Done</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- E-signature capture for a new account. Kept outside #addUserModal so
     Bootstrap can layer it over the registration dialog without nesting forms. -->
<div class="modal fade" id="addUserSignatureModal" tabindex="-1" aria-labelledby="addUserSignatureModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow border-0 rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="addUserSignatureModalLabel">
                    <i class="bi bi-pen-fill text-primary me-2" aria-hidden="true"></i>Apply E-Signature
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <ul class="nav nav-pills nav-justified mb-3" id="addUserSigTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold" id="addUserSigDrawTab" data-bs-toggle="tab"
                                data-bs-target="#addUserSigDrawPanel" type="button" role="tab">
                            <i class="bi bi-fingerprint me-1" aria-hidden="true"></i> Draw Signature
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="addUserSigUploadTab" data-bs-toggle="tab"
                                data-bs-target="#addUserSigUploadPanel" type="button" role="tab">
                            <i class="bi bi-upload me-1" aria-hidden="true"></i> Upload Image
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="addUserSigDrawPanel" role="tabpanel">
                        <p class="text-muted small mb-2">Use a mouse, touch pen, or finger to draw inside the pad.</p>
                        <canvas id="addUserSigCanvas" width="520" height="200" aria-label="Signature drawing pad">
                            Your browser does not support the signature pad. Please upload an image instead.
                        </canvas>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="addUserSigClearPad">
                                <i class="bi bi-eraser-fill me-1" aria-hidden="true"></i> Clear Pad
                            </button>
                            <span class="text-muted small"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Smooth digital ink</span>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="addUserSigUploadPanel" role="tabpanel">
                        <p class="text-muted small mb-2">Select a PNG, JPG, or WebP image of the signature (max 5 MB).</p>
                        <input type="file" id="addUserSigFileInput" class="form-control" accept="image/png,image/jpeg,image/webp">
                        <div class="text-center mt-3 p-3 border rounded-3 bg-light" id="addUserSigUploadPreviewBox" style="display:none;">
                            <img id="addUserSigUploadPreview" src="" alt="Uploaded signature preview" style="max-height:100px; max-width:100%;">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary fw-bold px-4" id="addUserSigApplyBtn">
                    <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i> Apply Signature
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('searchInput');
        const clearBtn = document.getElementById('searchClearBtn');
        const roleSelect = document.getElementById('roleSelect');
        const dutySelect = document.getElementById('dutySelect');
        const results = document.getElementById('usersResults');
        const filterForm = document.getElementById('filterForm');

        let lastStatuses = null;

        const escapeHtml = (value) => {
            const div = document.createElement('div');
            div.innerText = value == null ? '' : String(value);
            return div.innerHTML;
        };

        /* ============================================================
           AJAX results — at most ONE request in flight.
           A new keystroke/filter aborts the previous fetch instead of
           stacking requests, so the list never lags behind typing.
           Only the results regions are replaced; the page chrome,
           modals and sidebar are untouched (no full page reload).
           ============================================================ */
        let activeFetch = null;
        let searchTimer = null;

        function currentQuery() {
            const params = new URLSearchParams();
            if (searchInput && searchInput.value.trim() !== '') params.set('search', searchInput.value.trim());
            if (roleSelect && roleSelect.value !== '') params.set('role', roleSelect.value);
            if (dutySelect && dutySelect.value !== '') params.set('duty', dutySelect.value);
            return params;
        }

        function urlFor(params) {
            const url = new URL(USERS_PATH, window.location.origin);
            params.forEach((value, key) => url.searchParams.set(key, value));
            return url.pathname + url.search;
        }

        function syncControlsFromUrl(url) {
            const params = new URL(url, window.location.origin).searchParams;
            if (searchInput) searchInput.value = params.get('search') || '';
            if (roleSelect) roleSelect.value = params.get('role') || '';
            if (dutySelect) dutySelect.value = params.get('duty') || '';
            if (clearBtn) clearBtn.style.display = searchInput && searchInput.value ? 'block' : 'none';
        }

        async function loadUsers(url, push) {
            if (activeFetch) activeFetch.abort();
            // A user action always outranks the background duty feed.
            abortDutyPoll();
            const controller = new AbortController();
            activeFetch = controller;
            if (results) results.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal,
                    cache: 'no-store',
                });
                if (!response.ok) throw new Error('Request failed');

                const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                const fresh = doc.querySelector('#usersResultsContent');
                if (!fresh || !results) throw new Error('Results fragment missing');

                // Only the table, mobile cards and pager travel over the wire.
                results.innerHTML = fresh.innerHTML;
                if (clearBtn) clearBtn.style.display = searchInput && searchInput.value ? 'block' : 'none';

                if (push !== false) history.pushState({}, '', url);

                // The fragment is rendered from the DB when this response was
                // built, so it is newer than any cached poll result. Keep the
                // feed in sync with what was just rendered — never overwrite
                // the fresh badges with a possibly stale poll value.
                if (!lastStatuses) lastStatuses = {};
                results.querySelectorAll('.duty-status-pill[data-id]').forEach(function (pill) {
                    if (pill.dataset.id && pill.dataset.duty) {
                        lastStatuses[pill.dataset.id] = pill.dataset.duty;
                    }
                });
            } catch (error) {
                if (error.name !== 'AbortError') {
                    // Non-blocking: keep the current list and clear busy state.
                    console.warn('User list refresh failed:', error);
                }
            } finally {
                if (activeFetch === controller) activeFetch = null;
                if (results) results.setAttribute('aria-busy', 'false');
            }
        }

        function clearSearch() {
            if (!searchInput) return;
            searchInput.value = '';
            if (clearBtn) clearBtn.style.display = 'none';
            searchInput.focus();
            clearTimeout(searchTimer);
            loadUsers(urlFor(currentQuery()));
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                if (clearBtn) clearBtn.style.display = this.value ? 'block' : 'none';
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => loadUsers(urlFor(currentQuery())), 80);
            });
            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && this.value) { e.preventDefault(); clearSearch(); }
                if (e.key === 'Enter') { e.preventDefault(); clearTimeout(searchTimer); loadUsers(urlFor(currentQuery())); }
            });
        }
        if (clearBtn) {
            if (searchInput && searchInput.value) clearBtn.style.display = 'block';
            clearBtn.addEventListener('click', clearSearch);
        }
        if (filterForm) filterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearTimeout(searchTimer);
            loadUsers(urlFor(currentQuery()));
        });
        if (roleSelect) roleSelect.addEventListener('change', () => loadUsers(urlFor(currentQuery())));
        if (dutySelect) dutySelect.addEventListener('change', () => loadUsers(urlFor(currentQuery())));

        // Stat chips, Reset and pagination all flow through the same AJAX path.
        document.addEventListener('click', function (e) {
            const filterLink = e.target.closest('.js-filter-link');
            if (filterLink) {
                e.preventDefault();
                if (filterLink.dataset.reset === '1' && searchInput) searchInput.value = '';
                const url = new URL(filterLink.href, window.location.origin);
                syncControlsFromUrl(url.href);
                loadUsers(url.pathname + url.search);
                return;
            }
            const pageLink = e.target.closest('#paginationContainer a');
            if (pageLink) {
                e.preventDefault();
                const url = new URL(pageLink.href, window.location.origin);
                loadUsers(url.pathname + url.search);
            }
        });

        window.addEventListener('popstate', () => {
            syncControlsFromUrl(location.href);
            loadUsers(location.pathname + location.search, false);
        });

        /* ============================================================
           Row action menus (three dots) live inside two clipping containers
           (.table-responsive overflow-x:auto and .users-table-card
           overflow:hidden), so an in-place dropdown gets cut off. Instead of
           letting Popper fight those containers, portal the menu to <body>
           and place it explicitly from the button's own rectangle. The menu
           therefore appears directly at the actions button on the very first
           frame — no top-of-page flash, no jump, no clipping.
           ============================================================ */
        function positionActionMenu(toggle, menu) {
            if (!toggle.isConnected) return;
            const button = toggle.getBoundingClientRect();
            const mRect = menu.getBoundingClientRect();
            const mw = mRect.width;
            const mh = mRect.height;
            const gap = 6;
            const margin = 8;

            let left = button.right - mw;                       // right-align to the button
            left = Math.max(margin, Math.min(left, window.innerWidth - mw - margin));

            let top = button.bottom + gap;                      // prefer below
            if (top + mh > window.innerHeight - margin && button.top - gap - mh > margin) {
                top = button.top - gap - mh;                    // flip above only if needed
            }
            top = Math.max(margin, top);

            menu.style.setProperty('--action-menu-left', left + 'px');
            menu.style.setProperty('--action-menu-top', top + 'px');
        }

        document.addEventListener('show.bs.dropdown', function (e) {
            const toggle = e.target;
            if (!toggle.closest || !toggle.closest('#usersResults .table-responsive')) return;

            let menu = toggle.__actionMenu;
            if (!menu) {
                menu = toggle.nextElementSibling;
                if (!menu || !menu.classList.contains('dropdown-menu')) {
                    menu = document.querySelector('[aria-labelledby="' + toggle.id + '"]');
                }
                if (!menu || !menu.classList.contains('dropdown-menu')) return;
                toggle.__actionMenu = menu;
                toggle.__actionMenuParent = menu.parentNode;
            }

            menu.classList.add('user-actions-menu');
            if (menu.parentNode !== document.body) document.body.appendChild(menu);

            // Bootstrap adds .show synchronously right after this event; add
            // it just long enough to measure the menu at its real size.
            const alreadyShown = menu.classList.contains('show');
            if (!alreadyShown) menu.classList.add('show');
            positionActionMenu(toggle, menu);
            if (!alreadyShown) menu.classList.remove('show');

            toggle.__repositionMenu = () => positionActionMenu(toggle, menu);
            window.addEventListener('scroll', toggle.__repositionMenu, true);
            window.addEventListener('resize', toggle.__repositionMenu);
        });

        document.addEventListener('hidden.bs.dropdown', function (e) {
            const toggle = e.target;
            const menu = toggle.__actionMenu;
            const parent = toggle.__actionMenuParent;
            if (toggle.__repositionMenu) {
                window.removeEventListener('scroll', toggle.__repositionMenu, true);
                window.removeEventListener('resize', toggle.__repositionMenu);
                toggle.__repositionMenu = null;
            }
            if (!menu || !parent) return;
            if (!parent.isConnected) {
                menu.remove(); // its row was swapped out by an AJAX filter
                return;
            }
            if (menu.parentNode !== parent) parent.appendChild(menu);
        });

        /* Clicking Change password / Delete user must
           leave the three-dots toggle in a clean, closed state. Bootstrap's
           document-level auto-close can race with the portalled menu, so close
           the owning dropdown explicitly (capture phase, before the action
           handlers open a modal) and clear the lingering focus/open styles. */
        document.addEventListener('click', function (e) {
            const item = e.target.closest('.dropdown-menu.user-actions-menu .dropdown-item');
            if (!item) return;
            const menu = item.closest('.dropdown-menu');
            const toggle = menu ? document.getElementById(menu.getAttribute('aria-labelledby') || '') : null;
            if (!toggle) return;

            const instance = window.bootstrap && bootstrap.Dropdown.getInstance(toggle);
            if (instance) instance.hide();
            toggle.classList.remove('show');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.blur();
            if (menu) menu.classList.remove('show');
        }, true);

        /* ============================================================
           Modals / destructive actions: delegated so they keep working
           after the results region is swapped by fetch().
           ============================================================ */
        const changePasswordModalEl = document.getElementById('changePasswordModal');
        const changePasswordForm = document.getElementById('changePasswordForm');
        const changePasswordModal = changePasswordModalEl ? new bootstrap.Modal(changePasswordModalEl) : null;
        const changePasswordUsername = document.getElementById('changePasswordUsername');
        const changePasswordNew = document.getElementById('changePasswordNew');
        const changePasswordConfirm = document.getElementById('changePasswordConfirm');
        const changePasswordBtn = document.getElementById('changePasswordBtn');

        const resetChangePasswordVisibility = function () {
            if (!changePasswordModalEl) return;
            changePasswordModalEl.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
                const input = document.getElementById(btn.dataset.passwordToggle);
                if (input) input.type = 'password';
                btn.setAttribute('aria-label', 'Show password');
                btn.setAttribute('aria-pressed', 'false');
                const icon = btn.querySelector('i');
                if (icon) icon.className = 'bi bi-eye';
            });
        };

        document.addEventListener('click', function (e) {
            const passwordToggle = e.target.closest('[data-password-toggle]');
            if (passwordToggle) {
                const input = document.getElementById(passwordToggle.dataset.passwordToggle);
                if (input) {
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    passwordToggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                    passwordToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                    const icon = passwordToggle.querySelector('i');
                    if (icon) icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                }
                return;
            }

            const changePasswordTrigger = e.target.closest('.btn-change-password');
            if (changePasswordTrigger) {
                if (changePasswordForm) {
                    changePasswordForm.reset();
                    resetChangePasswordVisibility();
                    changePasswordForm.action = `${USERS_PATH}/change-password/${changePasswordTrigger.dataset.id}`;
                }
                if (changePasswordUsername) changePasswordUsername.textContent = changePasswordTrigger.dataset.username;
                if (changePasswordModal) changePasswordModal.show();
                return;
            }

            const deleteBtn = e.target.closest('.btn-delete-user');
            if (deleteBtn) {
                const username = escapeHtml(deleteBtn.dataset.username);
                window.AppDanger({
                    title: 'Delete User?',
                    html: `Are you sure you want to delete user <strong>"${username}"</strong>?<br><span class="swal-danger-note"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> This action cannot be undone.</span>`,
                    confirmText: '<i class="bi bi-trash3 me-1"></i> Yes, Delete',
                    cancelText: 'Cancel'
                }).then((result) => {
                    if (!result.isConfirmed) return;
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = `${USERS_PATH}/delete/${deleteBtn.dataset.id}`;
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '<?= csrf_token() ?>';
                    csrfInput.value = '<?= csrf_hash() ?>';
                    form.appendChild(csrfInput);
                    document.body.appendChild(form);
                    form.submit();
                });
            }
        });

        // Change password stays in-modal: validation errors keep the dialog
        // open and the password fields are never flashed into the session.
        if (changePasswordForm) {
            changePasswordForm.addEventListener('submit', async function (e) {
                e.preventDefault();

                if (changePasswordNew && changePasswordConfirm
                    && changePasswordNew.value !== changePasswordConfirm.value) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Passwords do not match',
                        text: 'Type the same new password in both fields.'
                    });
                    return;
                }

                if (changePasswordBtn) {
                    changePasswordBtn.disabled = true;
                    changePasswordBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';
                }

                const restore = () => {
                    if (changePasswordBtn) {
                        changePasswordBtn.disabled = false;
                        changePasswordBtn.innerHTML = '<i class="bi bi-key me-1"></i>Save Password';
                    }
                };

                try {
                    const res = await fetch(this.action, {
                        method: 'POST',
                        body: new FormData(this),
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();

                    if (data.success) {
                        if (changePasswordModal) changePasswordModal.hide();
                        this.reset();
                        resetChangePasswordVisibility();
                        Swal.fire({ icon: 'success', title: 'Password changed', text: data.message });
                    } else {
                        restore();
                        Swal.fire({ icon: 'error', title: 'Could not change password', text: data.message || 'Please try again.' });
                    }
                } catch (err) {
                    restore();
                    Swal.fire({ icon: 'error', title: 'Network error', text: 'Please try again.' });
                }
            });
        }

        /* ============================================================
           Add New User modal — quick Gmail registration. Profile fields
           are opt-in and all optional. The admin sets a password from the
           user's row actions after the account is created.
           ============================================================ */
        const addUserModalEl    = document.getElementById('addUserModal');
        const addUserForm       = document.getElementById('addUserForm');
        const addUserSuccess    = document.getElementById('addUserSuccess');
        const addUserErrors     = document.getElementById('addUserErrors');
        const addUserSubmitBtn  = document.getElementById('addUserSubmitBtn');
        const addUserCancelBtn  = document.getElementById('addUserCancelBtn');
        const addUserCloseBtn   = document.getElementById('addUserCloseBtn');
        const addUserEmail      = document.getElementById('addUserEmail');
        const addUserEmailFeedback = document.getElementById('addUserEmailFeedback');
        const addUserFillProfile = document.getElementById('addUserFillProfile');
        const addUserProfileFields = document.getElementById('addUserProfileFields');
        const addUserWorkFields = document.getElementById('addUserWorkFields');
        const addUserRoleInputs = document.querySelectorAll('.add-user-role-input');
        const addUserBirthdate  = document.getElementById('addUserBirthdate');
        const addUserAge        = document.getElementById('addUserAge');
        const addUserDoneBtn    = document.getElementById('addUserDoneBtn');
        const addUserRegisterAnotherBtn = document.getElementById('addUserRegisterAnotherBtn');

        const USERS_PATH           = <?= json_encode($usersPath) ?>;
        const CSRF_TOKEN_NAME      = <?= json_encode(csrf_token()) ?>;
        const ADD_USER_SUBMIT_LABEL = '<i class="bi bi-check2-circle me-2"></i>Confirm &amp; Register';

        // The form state closes like a normal modal (Escape, backdrop) with a
        // discard confirmation when dirty. The success state shows account
        // details only, so it can be dismissed normally.
        const addUserModal = addUserModalEl
            ? bootstrap.Modal.getOrCreateInstance(addUserModalEl, { backdrop: true, keyboard: true })
            : null;

        let createdAddUser = null;
        let addUserSubmitting = false;
        let addUserEmailCheck = { email: '', status: 'idle', user: null };
        let addUserEmailCheckTimer = null;
        let addUserEmailCheckController = null;

        const addUserFieldIds = {
            email: 'addUserEmail',
            role: 'addUserRoleEnforcer',
            firstname: 'addUserFirstname',
            lastname: 'addUserLastname',
            middle_initial: 'addUserMiddleInitial',
            name_suffix: 'addUserSuffix',
            birthdate: 'addUserBirthdate',
            address: 'addUserAddress',
            contact_number: 'addUserContact',
            license_number: 'addUserLicense',
            assigned_station: 'addUserStation',
            assigned_area: 'addUserArea',
        };

        function setAddUserSectionEnabled(section, enabled) {
            if (!section) return;
            section.classList.toggle('d-none', !enabled);
            // A disabled fieldset takes its inputs out of submission and
            // native validation, which is exactly what "skip this optional
            // section" means. The input loop is a fallback for browsers or
            // markup that use a plain wrapper instead of a fieldset.
            if ('disabled' in section) {
                section.disabled = !enabled;
            }
            section.querySelectorAll('input').forEach(input => {
                input.disabled = !enabled;
            });
        }

        function setAddUserProfileEnabled(enabled) {
            setAddUserSectionEnabled(addUserProfileFields, enabled);
        }

        // Work assignment is only meaningful for enforcers. Hiding the block
        // also disables its inputs so an admin account never submits a station.
        function refreshAddUserRoleFields() {
            const checked = document.querySelector('.add-user-role-input:checked');
            const isEnforcer = !!checked && checked.value === 'enforcer';

            if (!addUserWorkFields) return;
            addUserWorkFields.classList.toggle('d-none', !isEnforcer);
            addUserWorkFields.querySelectorAll('input').forEach(input => {
                input.disabled = !isEnforcer;
            });
        }

        addUserRoleInputs.forEach(input => input.addEventListener('change', refreshAddUserRoleFields));
        refreshAddUserRoleFields();

        function ageFromBirthdateValue(value) {
            if (!value) return '';
            const dob = new Date(value + 'T00:00:00');
            if (Number.isNaN(dob.getTime())) return '';

            const today = new Date();
            let age = today.getFullYear() - dob.getFullYear();
            const monthDiff = today.getMonth() - dob.getMonth();
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) age--;

            return (age >= 0 && age <= 120) ? String(age) : '';
        }

        function refreshAddUserAge() {
            if (addUserAge) addUserAge.value = ageFromBirthdateValue(addUserBirthdate ? addUserBirthdate.value : '');
        }

        if (addUserBirthdate) {
            const now = new Date();
            const pad = n => String(n).padStart(2, '0');
            addUserBirthdate.max = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
            addUserBirthdate.addEventListener('change', refreshAddUserAge);
            addUserBirthdate.addEventListener('input', refreshAddUserAge);
        }

        if (addUserFillProfile) {
            addUserFillProfile.addEventListener('change', function () {
                setAddUserProfileEnabled(this.checked);
                if (this.checked) refreshAddUserAge();
            });
        }

        const GMAIL_PATTERN = /^[^\s@]+@gmail\.com$/i;
        const GMAIL_TYPOS = {
            'gmial.com': 'gmail.com',
            'gmal.com': 'gmail.com',
            'gamil.com': 'gmail.com',
            'gmaill.com': 'gmail.com',
            'gmai.com': 'gmail.com',
            'gmail.co': 'gmail.com',
            'gmail.cm': 'gmail.com',
            'gmail.con': 'gmail.com',
            'gmail.comm': 'gmail.com',
            'gmail.com.': 'gmail.com',
            'googlemail.com': 'gmail.com',
        };

        function normalizeAddUserEmail(value) {
            return String(value || '').trim().toLowerCase();
        }

        function isGmailAddress(value) {
            return GMAIL_PATTERN.test(normalizeAddUserEmail(value));
        }

        function gmailTypoSuggestion(value) {
            const email = normalizeAddUserEmail(value);
            const at = email.lastIndexOf('@');
            if (at < 1) return null;

            const local = email.slice(0, at);
            const domain = email.slice(at + 1);
            const fixed = GMAIL_TYPOS[domain];

            return fixed ? local + '@' + fixed : null;
        }

        function setAddUserEmailFeedback(type, message, suggestion) {
            if (!addUserEmailFeedback) return;

            addUserEmailFeedback.innerHTML = '';
            addUserEmailFeedback.className = 'add-user-field-feedback' + (type ? ' text-' + type : '');

            if (!message) return;

            const text = document.createElement('span');
            text.textContent = message;
            addUserEmailFeedback.appendChild(text);

            if (suggestion) {
                const use = document.createElement('button');
                use.type = 'button';
                use.className = 'add-user-feedback-action ms-1';
                use.textContent = suggestion;
                use.addEventListener('click', function () {
                    if (!addUserEmail) return;
                    addUserEmail.value = suggestion;
                    validateAddUserEmail({ checkAvailability: true });
                    addUserEmail.focus();
                });
                addUserEmailFeedback.appendChild(use);
            }
        }

        function clearAddUserEmailFeedback() {
            if (addUserEmailFeedback) {
                addUserEmailFeedback.className = 'add-user-field-feedback';
                addUserEmailFeedback.innerHTML = '';
            }
            if (addUserEmail) {
                addUserEmail.classList.remove('is-invalid', 'is-valid');
                addUserEmail.setCustomValidity('');
            }
        }

        function markAddUserEmailInvalid(message) {
            if (!addUserEmail) return;
            addUserEmail.classList.add('is-invalid');
            addUserEmail.classList.remove('is-valid');
            addUserEmail.setCustomValidity(message);
        }

        function validateAddUserEmail(options) {
            const checkAvailability = !options || options.checkAvailability !== false;
            if (!addUserEmail) return false;

            const email = normalizeAddUserEmail(addUserEmail.value);

            if (email === '') {
                clearAddUserEmailFeedback();
                addUserEmailCheck = { email: '', status: 'idle', user: null };
                return false;
            }

            if (!isGmailAddress(email)) {
                const suggestion = gmailTypoSuggestion(email);
                const message = 'Use a Gmail address ending in @gmail.com.';

                addUserEmailCheck = { email, status: 'invalid', user: null };
                addUserEmail.classList.remove('is-valid');
                markAddUserEmailInvalid(message);

                if (suggestion) {
                    setAddUserEmailFeedback('warning-emphasis', 'That domain is not accepted. Did you mean', suggestion);
                } else {
                    setAddUserEmailFeedback('danger', message);
                }

                return false;
            }

            addUserEmail.setCustomValidity('');
            addUserEmail.classList.remove('is-invalid');

            if (checkAvailability) {
                scheduleAddUserEmailCheck(email);
            }

            return true;
        }

        function scheduleAddUserEmailCheck(email) {
            clearTimeout(addUserEmailCheckTimer);
            addUserEmailCheckTimer = setTimeout(function () {
                checkAddUserEmailAvailability(email);
            }, 180);
        }

        async function checkAddUserEmailAvailability(email) {
            if (!addUserForm || !isGmailAddress(email)) return;

            if (addUserEmailCheckController) addUserEmailCheckController.abort();
            const controller = new AbortController();
            addUserEmailCheckController = controller;
            addUserEmailCheck = { email, status: 'checking', user: null };

            const formData = new FormData();
            formData.append('email', email);
            const csrfInput = addUserForm.querySelector('input[name="' + CSRF_TOKEN_NAME + '"]');
            if (csrfInput) formData.append(csrfInput.name, csrfInput.value);

            try {
                const response = await fetch(USERS_PATH + '/check-email', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    signal: controller.signal,
                });

                let data = null;
                try {
                    data = await response.json();
                } catch (parseError) {
                    // The submit handler still validates server-side.
                }

                // The field may have changed while this request was in flight.
                if (!addUserEmail || normalizeAddUserEmail(addUserEmail.value) !== email) return;

                if (!data || data.success !== true) {
                    addUserEmailCheck = { email, status: 'unknown', user: null };
                    return;
                }

                if (data.valid === false) {
                    addUserEmailCheck = { email, status: 'invalid', user: null };
                    markAddUserEmailInvalid(data.message || 'Use a Gmail address ending in @gmail.com.');
                    setAddUserEmailFeedback('danger', data.message || 'Use a Gmail address ending in @gmail.com.');
                    return;
                }

                if (data.available === true) {
                    addUserEmailCheck = { email, status: 'available', user: null };
                    addUserEmail.classList.add('is-valid');
                    addUserEmail.classList.remove('is-invalid');
                    addUserEmail.setCustomValidity('');
                    setAddUserEmailFeedback('success', 'Gmail address is available.');
                    return;
                }

                addUserEmailCheck = { email, status: 'taken', user: data.user || null };
                markAddUserEmailInvalid(data.message || 'This Gmail address is already registered.');
                setAddUserEmailFeedback('danger', data.message || 'This Gmail address is already registered.');

                if (data.user && data.user.id) {
                    const link = document.createElement('a');
                    link.href = USERS_PATH + '/edit/' + encodeURIComponent(data.user.id);
                    link.className = 'ms-1 fw-bold';
                    link.target = '_blank';
                    link.rel = 'noopener';
                    link.textContent = 'Open ' + (data.user.username || 'user');
                    addUserEmailFeedback.appendChild(link);
                }
            } catch (error) {
                if (error.name === 'AbortError') return;
                if (addUserEmail && normalizeAddUserEmail(addUserEmail.value) !== email) return;
                // A network hiccup must not block registration; the server
                // remains the source of truth when the form is submitted.
                addUserEmailCheck = { email, status: 'unknown', user: null };
            }
        }

        if (addUserEmail) {
            addUserEmail.addEventListener('input', function () {
                clearTimeout(addUserEmailCheckTimer);
                if (addUserEmailCheckController) addUserEmailCheckController.abort();
                addUserEmailCheck = { email: '', status: 'idle', user: null };
                clearAddUserEmailFeedback();

                const email = normalizeAddUserEmail(this.value);
                if (isGmailAddress(email)) {
                    scheduleAddUserEmailCheck(email);
                }
            });

            addUserEmail.addEventListener('blur', function () {
                const email = normalizeAddUserEmail(this.value);
                if (this.value !== email) this.value = email;
                if (email === '') {
                    clearAddUserEmailFeedback();
                    return;
                }
                validateAddUserEmail({ checkAvailability: true });
            });
        }

        function setAddUserBusy(busy) {
            addUserSubmitting = busy;

            if (addUserSubmitBtn) {
                addUserSubmitBtn.disabled = busy;
                addUserSubmitBtn.innerHTML = busy
                    ? '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Registering…'
                    : ADD_USER_SUBMIT_LABEL;
            }
            if (addUserCancelBtn) addUserCancelBtn.disabled = busy;
            if (addUserCloseBtn) addUserCloseBtn.disabled = busy;
            if (addUserForm) addUserForm.setAttribute('aria-busy', busy ? 'true' : 'false');
        }

        function isAddUserFormDirty() {
            if (!addUserForm) return false;

            return Array.from(addUserForm.elements).some(function (field) {
                if (!field.name || field.type === 'hidden' || field.name === CSRF_TOKEN_NAME) return false;

                if (field.type === 'checkbox' || field.type === 'radio') {
                    return field.checked !== field.defaultChecked;
                }

                return field.value.trim() !== '' && field.value !== field.defaultValue;
            });
        }

        function hideAddUserErrors() {
            if (!addUserErrors) return;
            addUserErrors.classList.add('d-none');
            addUserErrors.innerHTML = '';
        }

        function showAddUserErrors(data, hint) {
            if (!addUserErrors) return;

            const errors = (data && data.errors) || {};
            const messages = Object.keys(errors)
                .map(key => errors[key])
                .filter(message => typeof message === 'string' && message.trim() !== '');

            if (messages.length === 0) {
                messages.push((data && data.message) || 'Could not register the account. Please try again.');
            }

            addUserErrors.innerHTML =
                '<div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>Please correct the following:</div>' +
                '<ul class="mb-0 ps-4">' + messages.map(message => '<li>' + escapeHtml(message) + '</li>').join('') + '</ul>' +
                (hint ? '<div class="add-user-error-hint">' + escapeHtml(hint) + '</div>' : '');
            addUserErrors.classList.remove('d-none');

            const firstKey = Object.keys(errors)[0];

            // A server-side error can arrive after the optional section was
            // collapsed; open it before focusing the field.
            if (firstKey && ['firstname', 'lastname', 'middle_initial', 'name_suffix', 'birthdate', 'address', 'contact_number', 'license_number'].includes(firstKey)) {
                if (addUserFillProfile && !addUserFillProfile.checked) {
                    addUserFillProfile.checked = true;
                    setAddUserProfileEnabled(true);
                    refreshAddUserAge();
                }
            }

            if (firstKey === 'email' && errors[firstKey]) {
                markAddUserEmailInvalid(errors[firstKey]);
                setAddUserEmailFeedback('danger', errors[firstKey]);
            }

            let firstField = firstKey && addUserFieldIds[firstKey]
                ? document.getElementById(addUserFieldIds[firstKey])
                : null;
            if (firstKey === 'role' && addUserForm) {
                firstField = addUserForm.querySelector('input[name="role"]:checked') || firstField;
            }
            if (firstField) setTimeout(() => firstField.focus(), 40);
        }

        function resetAddUserModal() {
            if (!addUserForm) return;

            addUserForm.reset();
            hideAddUserErrors();
            createdAddUser = null;
            addUserSubmitting = false;
            addUserEmailCheck = { email: '', status: 'idle', user: null };

            clearTimeout(addUserEmailCheckTimer);
            if (addUserEmailCheckController) addUserEmailCheckController.abort();
            clearAddUserEmailFeedback();

            if (addUserSuccess) addUserSuccess.classList.add('d-none');
            addUserForm.classList.remove('d-none');
            if (addUserCloseBtn) addUserCloseBtn.disabled = false;
            setAddUserBusy(false);
            if (addUserAge) addUserAge.value = '';

            setAddUserProfileEnabled(false);
            refreshAddUserRoleFields();
            resetAddUserSignature();
        }

        function startAnotherAddUser() {
            const role = createdAddUser && createdAddUser.role ? createdAddUser.role : '';
            resetAddUserModal();

            if (role && addUserForm) {
                const radio = addUserForm.querySelector('input[name="role"][value="' + role + '"]');
                if (radio) radio.checked = true;
            }

            if (addUserEmail) setTimeout(() => addUserEmail.focus(), 60);
        }

        function showAddUserSuccess(data) {
            createdAddUser = data.user || {};

            const usernameEl = document.getElementById('addUserSuccessUsername');
            const emailEl = document.getElementById('addUserSuccessEmail');
            const roleEl = document.getElementById('addUserSuccessRole');

            if (usernameEl) usernameEl.textContent = createdAddUser.username || '';
            if (emailEl) emailEl.textContent = createdAddUser.email || '';
            if (roleEl) roleEl.textContent = createdAddUser.role || '';

            if (addUserForm) addUserForm.classList.add('d-none');
            if (addUserSuccess) addUserSuccess.classList.remove('d-none');

            if (addUserDoneBtn) setTimeout(() => addUserDoneBtn.focus(), 120);
        }

        if (addUserModalEl) {
            addUserModalEl.addEventListener('show.bs.modal', resetAddUserModal);

            addUserModalEl.addEventListener('hide.bs.modal', function (event) {
                // Never dismiss while the request is in flight.
                if (addUserSubmitting) {
                    event.preventDefault();
                    return;
                }

                // The account already exists once the success state is shown;
                // there is nothing to discard.
                if (addUserSuccess && !addUserSuccess.classList.contains('d-none')) {
                    return;
                }

                if (isAddUserFormDirty() && !window.confirm('Discard this new user? The details you entered will be lost.')) {
                    event.preventDefault();
                }
            });

            // Bootstrap focuses the dialog itself while the transition runs,
            // so put the cursor in the Gmail field once the modal has settled.
            addUserModalEl.addEventListener('shown.bs.modal', function () {
                if (addUserEmail && addUserForm && !addUserForm.classList.contains('d-none')) {
                    addUserEmail.focus();
                }
            });
        }

        if (addUserForm) {
            addUserForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                if (addUserSubmitting) return;
                hideAddUserErrors();

                const email = addUserEmail ? normalizeAddUserEmail(addUserEmail.value) : '';
                if (addUserEmail) addUserEmail.value = email;

                if (addUserEmail && !isGmailAddress(email)) {
                    validateAddUserEmail({ checkAvailability: false });
                    addUserEmail.focus();
                    return;
                }

                if (addUserEmail && addUserEmailCheck.email === email && addUserEmailCheck.status === 'taken') {
                    addUserEmail.focus();
                    return;
                }

                clearTimeout(addUserEmailCheckTimer);
                if (addUserEmailCheckController) addUserEmailCheckController.abort();

                setAddUserBusy(true);

                try {
                    const response = await fetch(addUserForm.action, {
                        method: 'POST',
                        body: new FormData(addUserForm),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });

                    let data = null;
                    try {
                        data = await response.json();
                    } catch (parseError) {
                        // A 403/redirect returns HTML; the generic message wins.
                    }

                    if (!response.ok || !data || data.success !== true) {
                        const hasFieldErrors = data && data.errors && Object.keys(data.errors).length > 0;
                        const hint = hasFieldErrors
                            ? ''
                            : 'If the account was created, check the user directory and set a password from the user\'s row actions.';

                        showAddUserErrors(
                            data || { message: 'Your session may have expired. Refresh the page and try again.' },
                            hint
                        );
                        return;
                    }

                    showAddUserSuccess(data);
                } catch (error) {
                    showAddUserErrors(
                        { message: 'Network error. Check your connection and try again.' },
                        'If the account was created, check the user directory and set a password from the user\'s row actions.'
                    );
                } finally {
                    setAddUserBusy(false);
                }
            });
        }

        if (addUserRegisterAnotherBtn) {
            addUserRegisterAnotherBtn.addEventListener('click', startAnotherAddUser);
        }

        if (addUserDoneBtn) {
            addUserDoneBtn.addEventListener('click', function () {
                const role = createdAddUser && createdAddUser.role ? createdAddUser.role : '';
                if (addUserModal) addUserModal.hide();

                // A fresh navigation repaints the KPI counts and shows the
                // account under its role filter, without resubmitting anything.
                const target = new URL(USERS_PATH, window.location.origin);
                if (role) target.searchParams.set('role', role);
                const targetUrl = target.pathname + target.search;
                if (window.AppNavigation) window.AppNavigation.navigate(targetUrl, { skipCache: true });
                else window.location.href = targetUrl;
            });
        }

        /* ============================================================
           Optional account e-signature while creating a user.
           ============================================================ */
        const addUserSigCanvas = document.getElementById('addUserSigCanvas');
        const addUserSigInput = document.getElementById('addUserSignatureInput');
        const addUserSigPreview = document.getElementById('addUserSignaturePreview');
        const addUserSigEmpty = document.getElementById('addUserSignatureEmpty');
        const addUserSigLabel = document.getElementById('addUserSignatureBtnLabel');
        const addUserSigClearBtn = document.getElementById('addUserSigClear');
        const addUserSigFileInput = document.getElementById('addUserSigFileInput');

        let addUserSigDrawing = false;
        let addUserSigHasDrawn = false;
        let addUserSigUploaded = '';

        function resetAddUserSignature() {
            if (addUserSigInput) addUserSigInput.value = '';
            if (addUserSigPreview) {
                addUserSigPreview.removeAttribute('src');
                addUserSigPreview.style.display = 'none';
            }
            if (addUserSigEmpty) addUserSigEmpty.style.display = '';
            if (addUserSigLabel) addUserSigLabel.textContent = 'Apply E-Signature';
            if (addUserSigClearBtn) addUserSigClearBtn.classList.add('d-none');
            if (addUserSigCanvas) {
                addUserSigCanvas.getContext('2d').clearRect(0, 0, addUserSigCanvas.width, addUserSigCanvas.height);
            }
            if (addUserSigFileInput) addUserSigFileInput.value = '';

            const uploadBox = document.getElementById('addUserSigUploadPreviewBox');
            if (uploadBox) uploadBox.style.display = 'none';

            addUserSigDrawing = false;
            addUserSigHasDrawn = false;
            addUserSigUploaded = '';
        }

        if (addUserSigCanvas && addUserSigInput) {
            const addUserSigCtx = addUserSigCanvas.getContext('2d');

            function addUserSigPoint(event) {
                const rect = addUserSigCanvas.getBoundingClientRect();
                const touch = event.touches && event.touches.length > 0 ? event.touches[0] : null;
                const clientX = touch ? touch.clientX : event.clientX;
                const clientY = touch ? touch.clientY : event.clientY;

                return {
                    x: (clientX - rect.left) * (addUserSigCanvas.width / rect.width),
                    y: (clientY - rect.top) * (addUserSigCanvas.height / rect.height)
                };
            }

            function addUserSigStart(event) {
                event.preventDefault();
                addUserSigDrawing = true;
                addUserSigHasDrawn = true;
                addUserSigCtx.lineWidth = 2.5;
                addUserSigCtx.lineCap = 'round';
                addUserSigCtx.lineJoin = 'round';
                addUserSigCtx.strokeStyle = '#0f172a';
                const pos = addUserSigPoint(event);
                addUserSigCtx.beginPath();
                addUserSigCtx.moveTo(pos.x, pos.y);
            }

            function addUserSigDraw(event) {
                if (!addUserSigDrawing) return;
                event.preventDefault();
                const pos = addUserSigPoint(event);
                addUserSigCtx.lineTo(pos.x, pos.y);
                addUserSigCtx.stroke();
            }

            function addUserSigStop() {
                addUserSigDrawing = false;
            }

            addUserSigCanvas.addEventListener('mousedown', addUserSigStart);
            addUserSigCanvas.addEventListener('mousemove', addUserSigDraw);
            addUserSigCanvas.addEventListener('mouseup', addUserSigStop);
            addUserSigCanvas.addEventListener('mouseleave', addUserSigStop);
            addUserSigCanvas.addEventListener('touchstart', addUserSigStart, { passive: false });
            addUserSigCanvas.addEventListener('touchmove', addUserSigDraw, { passive: false });
            addUserSigCanvas.addEventListener('touchend', addUserSigStop);

            document.getElementById('addUserSigClearPad')?.addEventListener('click', function () {
                addUserSigCtx.clearRect(0, 0, addUserSigCanvas.width, addUserSigCanvas.height);
                addUserSigHasDrawn = false;
            });

            // Scale uploads down before storing, so a phone photo of a
            // signature does not post megabytes back to the server.
            addUserSigFileInput?.addEventListener('change', function () {
                addUserSigUploaded = '';
                const previewBox = document.getElementById('addUserSigUploadPreviewBox');
                const previewImg = document.getElementById('addUserSigUploadPreview');
                const file = addUserSigFileInput.files[0];
                if (previewBox) previewBox.style.display = 'none';
                if (!file) return;

                if (!/^image\/(png|jpeg|webp)$/.test(file.type)) {
                    Swal.fire({ icon: 'warning', title: 'Unsupported file', text: 'Choose a PNG, JPG, or WebP image.' });
                    addUserSigFileInput.value = '';
                    return;
                }

                if (file.size > 5 * 1024 * 1024) {
                    Swal.fire({ icon: 'warning', title: 'Image too large', text: 'Choose an image under 5 MB.' });
                    addUserSigFileInput.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (event) {
                    const image = new Image();
                    image.onload = function () {
                        const scale = Math.min(1, 900 / image.width);
                        const scaled = document.createElement('canvas');
                        scaled.width = Math.round(image.width * scale);
                        scaled.height = Math.round(image.height * scale);
                        scaled.getContext('2d').drawImage(image, 0, 0, scaled.width, scaled.height);

                        addUserSigUploaded = scaled.toDataURL('image/png');
                        if (previewImg) previewImg.src = addUserSigUploaded;
                        if (previewBox) previewBox.style.display = 'block';
                    };
                    image.src = event.target.result;
                };
                reader.readAsDataURL(file);
            });

            document.getElementById('addUserSigApplyBtn')?.addEventListener('click', function () {
                const onUploadTab = document.getElementById('addUserSigUploadTab')?.classList.contains('active');
                let signature = '';

                if (onUploadTab) {
                    if (!addUserSigUploaded) {
                        Swal.fire({ icon: 'warning', title: 'No file selected', text: 'Please select an image of the signature first.' });
                        return;
                    }
                    signature = addUserSigUploaded;
                } else {
                    if (!addUserSigHasDrawn) {
                        Swal.fire({ icon: 'warning', title: 'Empty signature pad', text: 'Please draw the signature before applying it.' });
                        return;
                    }
                    signature = addUserSigCanvas.toDataURL('image/png');
                }

                addUserSigInput.value = signature;
                if (addUserSigPreview) {
                    addUserSigPreview.src = signature;
                    addUserSigPreview.style.display = '';
                }
                if (addUserSigEmpty) addUserSigEmpty.style.display = 'none';
                if (addUserSigLabel) addUserSigLabel.textContent = 'Change E-Signature';
                if (addUserSigClearBtn) addUserSigClearBtn.classList.remove('d-none');

                if (typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addUserSignatureModal')).hide();
                }
            });

            addUserSigClearBtn?.addEventListener('click', resetAddUserSignature);
        }

        /* ============================================================
           Duty status: read-only, owned by the enforcer.
           Bounded polling — one in-flight request, 15s minimum gap,
           and completely paused while the tab is hidden. No delays,
           no stacking timers, no overlapping reloads.
           ============================================================ */
        const DUTY_POLL_MS = 15000;
        const FIRST_POLL_MS = 1200;
        let pollTimer = null;
        let pollController = null;
        let lastDutyFocusRefresh = 0;
        let polling = false;

        function dutyPresentation(status) {
            if (status === 'Active Patrol') return { className: 'active-patrol', label: 'Active Patrol' };
            if (status === 'On Break') return { className: 'on-break', label: 'On Break' };
            return { className: 'off-duty', label: 'Off Duty' };
        }

        function paintDutyStatus(userId, status) {
            const meta = dutyPresentation(status);
            document.querySelectorAll('.duty-status-pill[data-id="' + userId + '"]').forEach(function (pill) {
                pill.dataset.duty = status;
                pill.className = 'duty-status-pill ' + meta.className;
                pill.innerHTML = '<span class="dot"></span> ' + meta.label;
                const row = pill.closest('.user-row, .mobile-user-card');
                if (row && row.dataset.search) {
                    row.dataset.search = row.dataset.search.replace(
                        /(active patrol|on break|off duty)/i,
                        status.toLowerCase()
                    );
                }
            });
        }

        function abortDutyPoll() {
            if (pollController) {
                pollController.abort();
                pollController = null;
            }
        }

        async function refreshDutyStatuses() {
            if (polling || document.visibilityState !== 'visible') return;
            // A search/filter refresh is a user action: never queue the poll
            // behind it, and never let the poll delay the next keystroke.
            if (activeFetch) return;
            polling = true;
            const controller = new AbortController();
            pollController = controller;
            const timeoutId = setTimeout(() => controller.abort(), 5000);
            try {
                const response = await fetch(USERS_PATH + '/duty-status', {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    cache: 'no-store',
                    signal: controller.signal,
                });
                if (!response.ok) return;
                const data = await response.json();
                if (!data.success || !data.statuses) return;
                lastStatuses = data.statuses;
                Object.keys(data.statuses).forEach(id => paintDutyStatus(id, data.statuses[id]));
            } catch (error) {
                // Offline / transient failure: keep the last rendered value.
            } finally {
                clearTimeout(timeoutId);
                if (pollController === controller) pollController = null;
                polling = false;
            }
        }

        function schedulePoll(delay) {
            clearTimeout(pollTimer);
            if (document.visibilityState !== 'visible') return;
            const wait = typeof delay === 'number' ? delay : DUTY_POLL_MS;
            pollTimer = setTimeout(async () => {
                await refreshDutyStatuses();
                schedulePoll();
            }, wait);
        }

        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                // One fetch per focus, not one per listener: several screens
                // share this page and a burst of polls blocks navigation.
                if (Date.now() - lastDutyFocusRefresh > 1500) {
                    lastDutyFocusRefresh = Date.now();
                    refreshDutyStatuses();
                }
                schedulePoll();
            } else {
                clearTimeout(pollTimer);
                abortDutyPoll();
            }
        });

        // The in-place navigator dispatches pagehide before swapping screens.
        // Stop every background request and timer now, so the next screen is
        // not queued behind a poll on the single-worker server.
        window.addEventListener('pagehide', function () {
            clearTimeout(searchTimer);
            if (activeFetch) {
                activeFetch.abort();
                activeFetch = null;
            }
            clearTimeout(pollTimer);
            abortDutyPoll();
        });

        // The badges are server-rendered and accurate at load. The first live
        // check waits for the screen to settle; user actions always win.
        schedulePoll(FIRST_POLL_MS);
    });
</script>
<?= $this->endSection() ?>
