<?php
    $layoutRole = (string) session()->get('role');
    $isAdminDashboard = $layoutRole === 'admin' && uri_string() === 'dashboard';

    // The top-bar badge shows who is actually signed in, not just the login
    // handle, built from the stored name parts so the middle initial has a dot.
    $topDisplayName = session_user_full_name();

    // On phones, the primary destinations live in the drawer opened by the
    // hamburger button in the top bar (theme/sidebar.php). There is no bottom
    // tab bar: the same links serve the desktop rail and the phone drawer, so
    // a URL can never highlight different sections on two screen sizes.
    // A page fetched by the in-place navigation engine is not a page view:
    // its flash toasts belong to the next real navigation. Reading them here
    // would consume them on the background request and silently drop the
    // message the user was supposed to see.
    $isAppFetch = service('request')->getHeaderLine('X-App-Navigation') === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <!-- viewport-fit=cover is required for env(safe-area-inset-*) to report the
         iPhone notch / home indicator. Android gesture navigation reports its
         bottom inset the same way, so one set of rules covers both systems. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <?php
        // Paint the saved palette before the first frame. The theme used to be
        // applied from the end-of-body script, so every navigation in dark
        // mode painted a white page first and then switched — the flash read
        // as a slow reload. This blocking snippet runs before the stylesheets
        // below, so the very first paint already has the right surfaces.
    ?>
    <script>
        (function () {
            var key = 'trafficThemePreference';
            var mode = 'auto';
            try {
                var saved = localStorage.getItem(key);
                if (saved === 'light' || saved === 'dark') mode = saved;
            } catch (e) {}
            var dark = mode === 'dark'
                || (mode === 'auto'
                    && window.matchMedia
                    && window.matchMedia('(prefers-color-scheme: dark)').matches);
            var root = document.documentElement;
            // Freeze shell transitions until the first paint has landed. The
            // sidebar/main-content width transitions otherwise animate from
            // their defaults on every reload, so the rail and its labels are
            // caught half-collapsed while the page is already usable.
            root.classList.add('app-loading');
            if (mode === 'light' || mode === 'dark') {
                root.setAttribute('data-theme', mode);
            }
            root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        })();
    </script>
    <style>
        /* Critical first-paint colours. They duplicate the design tokens
           just far enough to cover the gap before the main stylesheet is
           parsed, so there is never a white frame in dark mode. */
        html { background-color: #f8fafc; }
        html[data-theme="dark"],
        html[data-bs-theme="dark"] { background-color: #0b0f19; color-scheme: dark; }
        html[data-theme="light"],
        html[data-bs-theme="light"] { color-scheme: light; }

        /* The saved sidebar state is applied before first paint. Suppress the
           shell's own transitions for that first frame so it cannot animate
           from the default width and leave the rail mid-collapse. */
        html.app-loading .sidebar,
        html.app-loading .sidebar a,
        html.app-loading .sidebar .nav-text,
        html.app-loading .sidebar .sidebar-header-text,
        html.app-loading .sidebar .brand-logo-container,
        html.app-loading .main-content {
            transition: none !important;
            animation: none !important;
        }

        /* Theme changes animate only the surfaces that actually switch palette.
           The class is removed after ~300 ms; a permanent global transition
           would make every hover, modal and in-place swap feel laggy. */
        html.theme-transition,
        html.theme-transition *,
        html.theme-transition *::before,
        html.theme-transition *::after {
            transition-property: background-color, border-color, color, fill, stroke, box-shadow, outline-color !important;
            transition-duration: 280ms !important;
            transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1) !important;
            transition-delay: 0s !important;
        }

        @media (prefers-reduced-motion: reduce) {
            html.theme-transition,
            html.theme-transition *,
            html.theme-transition *::before,
            html.theme-transition *::after {
                transition: none !important;
            }
        }
    </style>
    <!-- saveData: the same title is shown again in the phone bar and the
         desktop header, and the first render used to consume it, leaving both
         of them empty. -->
    <title><?= $this->renderSection('title', true) ?> - Traffic System</title>
    <link rel="icon" type="image/png" href="<?= base_url('img/pic-1.png') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico') ?>">
    <!-- The official seal is the first thing on every report sheet. Fetch it
         with the shell so it is already decoded when a report is filtered or
         switched in place, instead of popping in a moment later. -->
    <link rel="preload" as="image" href="<?= base_url('img/pic-1.png') ?>">
    <!-- The icon font is part of the shell: sidebar rail, header buttons and
         table actions all point at it. Start it with the document so the first
         visible frame has icons instead of empty slots. -->
    <link rel="preload" as="font" type="font/woff2" crossorigin="anonymous"
          href="<?= base_url('vendor/bootstrap-icons/fonts/bootstrap-icons.woff2') ?>?1bb88866b4085542c8ed5fb61b9393dd">
    <?= $this->include('theme/pwa_head') ?>
    <link href="<?= base_url('vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('vendor/bootstrap-icons/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= base_url('vendor/sweetalert2/sweetalert2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('vendor/inter/inter.css') ?>">
    <!-- Shared mobile tokens/patterns. Loaded before the shell's inline styles
         so page-specific rules keep their existing precedence. -->
    <link rel="stylesheet" href="<?= base_url('css/mobile.css') ?>">
    
    <style>
        /* Mobile: keep form controls at >=16px so iOS Safari does not zoom in
           when a field is focused and the keyboard opens. */
        @media (max-width: 767.98px) {
            input:not([type="checkbox"]):not([type="radio"]):not([type="range"]),
            select,
            textarea,
            .form-control,
            .form-select {
                font-size: 16px !important;
            }
        }
        :root {
            --sidebar-width: 280px;
            --sidebar-collapsed-width: 80px;
            --transition-speed: 0.3s;
            /* Admin blue defaults; role-specific brand tokens follow below. */
            --brand-primary: #0066ff;
            --brand-secondary: #0052cc;
            --brand-accent: #0080ff;
            --brand-highlight: #38bdf8;
            --brand-500: #3b82f6;
            --brand-600: #2563eb;
            --brand-800: #1e40af;
            --brand-900: #1e3a8a;
            --brand-tint-50: #eff6ff;
            --brand-tint-100: #dbeafe;
            --brand-tint-300: #93c5fd;
            --brand-tint-400: #60a5fa;
            --brand-rgb: 0, 102, 255;
            --brand-500-rgb: 59, 130, 246;
            --surface-bg: #f8fafc;
            --surface-muted: #f1f5f9;
            --surface-card: #ffffff;
            --text-strong: #0f172a;
            --text-body: #334155;
            --text-muted: #64748b;
            --text-subtle: #94a3b8;
            --focus-ring: var(--brand-primary);
            --border-soft: #e2e8f0;
            --ease-premium: cubic-bezier(0.22, 1, 0.36, 1);
            --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.06), 0 1px 2px rgba(15, 23, 42, 0.04);
            --shadow-md: 0 4px 14px rgba(15, 23, 42, 0.08);
            --shadow-lg: 0 10px 30px rgba(15, 23, 42, 0.12);
            /* One red for every destructive answer (delete, decline, remove)
               and one neutral slate for the safe answer (cancel, keep). The
               SweetAlert helper and the .swal-danger styles both read these
               values, so a delete dialog cannot drift to another red. */
            --danger-500: #ef4444;
            --danger-600: #dc2626;
            --danger-700: #b91c1c;
            --danger-800: #991b1b;
            --danger-tint: #fef2f2;
            --danger-rgb: 220, 38, 38;
            --cancel-600: #475569;
        }

        .btn-back-electric {
            background: linear-gradient(135deg, #0066ff 0%, #0052cc 100%) !important;
            border-color: #0066ff !important;
            color: #ffffff !important;
            transition: background 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
        }
        .btn-back-electric:hover,
        .btn-back-electric:focus-visible {
            background: linear-gradient(135deg, #0052cc 0%, #0047b3 100%) !important;
            border-color: #0047b3 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(0, 82, 204, 0.28);
            transform: translateY(-1px);
        }

        .desktop-header.dashboard-shell-header {
            min-height: 62px;
            gap: 1rem;
        }
        .dashboard-breadcrumb {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            /* The header must fit on a tablet even when the page label is long
               ("Generated Traffic Violation Report"). The breadcrumb yields
               space and ellipsises; the controls keep their size. */
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            color: var(--text-muted);
            font-size: 0.85rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .dashboard-breadcrumb a,
        .dashboard-breadcrumb i {
            flex: 0 0 auto;
        }
        .dashboard-breadcrumb [aria-current="page"] {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .dashboard-breadcrumb a {
            color: inherit;
            text-decoration: none;
        }
        .dashboard-breadcrumb a:hover,
        .dashboard-breadcrumb [aria-current="page"] { color: var(--text-strong); }
        .dashboard-header-actions {
            flex: 0 0 auto;
            min-width: 0;
        }
        .dashboard-notification,
        .mobile-header-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            background: transparent;
            border: 0;
            text-decoration: none;
        }
        .dashboard-notification,
        .mobile-header-icon {
            position: relative;
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            padding: 0;
            border: 1px solid var(--border-soft);
            border-radius: 12px;
            font-size: 1.15rem;
            line-height: 1;
            cursor: pointer;
            transition: color 0.18s ease, background-color 0.18s ease,
                        border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .dashboard-notification:hover,
        .mobile-header-icon:hover { color: var(--brand-primary); }
        /* Desktop: the bell is a primary header action, so give it more
           presence than the compact search/theme controls beside it. */
        @media (min-width: 769px) {
            .desktop-header .notification-wrap .dashboard-notification {
                flex: 0 0 50px;
                width: 50px;
                height: 50px;
                border-radius: 14px;
                font-size: 1.4rem;
            }
            .desktop-header .notification-wrap .dashboard-notification:not([aria-expanded="true"]) {
                color: var(--text-strong);
            }
        }
        .notification-wrap {
            position: relative;
            display: inline-flex;
        }
        /* Numeric count, like the badge on a social notification bell. It only
           exists in the markup while there is something pending, so an empty
           bell never shows a stray "0". */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 20px;
            height: 20px;
            padding: 0 5px;
            border: 2px solid var(--surface-card);
            border-radius: 999px;
            background: #dc2626;
            color: #ffffff;
            font-size: 0.66rem;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.01em;
            box-shadow: 0 2px 6px rgba(220, 38, 38, 0.35);
            pointer-events: none;
        }
        .notification-menu {
            display: none;
            flex-direction: column;
            width: 400px;
            max-width: calc(100vw - 1rem);
            /* Float over the page like a social notification panel. It can
               cover the dashboard KPI cards while open; closing it returns the
               page to its normal layout without any reflow. */
            max-height: min(78vh, 680px);
            padding: 0;
            overflow: hidden;
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            background: var(--surface-card);
            box-shadow: 0 18px 42px rgba(15, 23, 42, 0.22), 0 4px 12px rgba(15, 23, 42, 0.1);
        }
        .notification-menu.show {
            display: flex;
            animation: notificationFade 0.16s ease-out;
        }
        @keyframes notificationFade {
            from { opacity: 0; }
            to   { opacity: 1; }
        }
        .notification-menu__head {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 0.55rem;
            padding: 0.75rem 0.95rem 0.65rem;
            background: var(--surface-card);
            border-bottom: 1px solid var(--border-soft);
        }
        .notification-menu__title {
            color: var(--text-strong);
            font-size: 1.02rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }
        .notification-menu__queue {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 0.7rem;
            padding: 0.7rem 0.95rem;
            border-bottom: 1px solid var(--border-soft);
            background: rgba(245, 158, 11, 0.1);
            color: var(--text-strong);
            text-decoration: none;
            transition: background-color 0.15s ease;
        }
        .notification-menu__queue:hover,
        .notification-menu__queue:focus-visible {
            background: rgba(245, 158, 11, 0.17);
            color: var(--text-strong);
        }
        .notification-menu__queue:focus-visible {
            outline: 2px solid var(--focus-ring);
            outline-offset: -2px;
        }
        .notification-menu__queue-icon {
            display: inline-flex;
            flex: 0 0 34px;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(245, 158, 11, 0.18);
            color: #b45309;
            font-size: 0.95rem;
        }
        .notification-menu__queue-copy {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            min-width: 0;
            line-height: 1.3;
        }
        .notification-menu__queue-copy strong {
            color: var(--text-strong);
            font-size: 0.82rem;
        }
        .notification-menu__queue-copy span {
            margin-top: 0.1rem;
            color: var(--text-muted);
            font-size: 0.72rem;
        }
        .notification-menu__queue > .bi-chevron-right {
            margin-left: auto;
            color: var(--text-muted);
            font-size: 0.72rem;
        }
        [data-bs-theme="dark"] .notification-menu__queue {
            background: rgba(245, 158, 11, 0.14);
        }
        [data-bs-theme="dark"] .notification-menu__queue:hover,
        [data-bs-theme="dark"] .notification-menu__queue:focus-visible {
            background: rgba(245, 158, 11, 0.2);
        }
        .notification-menu__count {
            margin-left: auto;
            padding: 0.18rem 0.55rem;
            border: 0;
            border-radius: 999px;
            background: rgba(var(--brand-rgb), 0.1);
            color: var(--brand-secondary);
            font-size: 0.7rem;
            font-weight: 700;
            line-height: 1.4;
            white-space: nowrap;
        }
        .notification-menu__list {
            flex: 1 1 auto;
            min-height: 0;
            margin: 0;
            padding: 0.35rem;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: var(--border-soft) transparent;
            scrollbar-gutter: stable;
            list-style: none;
            background: var(--surface-card);
        }
        .notification-menu__list::-webkit-scrollbar {
            width: 8px;
        }
        .notification-menu__list::-webkit-scrollbar-track {
            background: transparent;
        }
        .notification-menu__list::-webkit-scrollbar-thumb {
            border: 2px solid transparent;
            border-radius: 999px;
            background: var(--border-soft);
            background-clip: padding-box;
        }
        .notification-menu__item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.55rem 0.7rem;
            border-radius: 12px;
            color: var(--text-body);
            text-decoration: none;
        }
        .notification-menu__item:focus-visible {
            outline: 2px solid var(--focus-ring);
            outline-offset: -2px;
        }
        .notification-menu__icon {
            display: inline-flex;
            flex: 0 0 46px;
            align-items: center;
            justify-content: center;
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: hsl(var(--avatar-hue, 222), 85%, 93%);
            color: hsl(var(--avatar-hue, 222), 52%, 34%);
            font-size: 0.92rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            line-height: 1;
            text-transform: uppercase;
        }
        /* Generic events use a category icon instead of a person's initials. */
        .notification-menu__icon--event {
            font-size: 1.08rem;
            letter-spacing: 0;
            text-transform: none;
        }
        .notification-menu__icon--event.notification-menu__icon--info {
            background: rgba(100, 116, 139, 0.12);
            color: #475569;
        }
        .notification-menu__icon--event.notification-menu__icon--warning {
            background: rgba(245, 158, 11, 0.14);
            color: #b45309;
        }
        .notification-menu__icon--event.notification-menu__icon--critical {
            background: rgba(220, 38, 38, 0.16);
            color: #b91c1c;
        }
        /* Security and system always keep their identity, even when the
           severity is only informational. */
        .notification-menu__icon--event.notification-menu__icon--security {
            background: rgba(220, 38, 38, 0.13);
            color: #b91c1c;
        }
        .notification-menu__icon--event.notification-menu__icon--system {
            background: rgba(37, 99, 235, 0.11);
            color: #1d4ed8;
        }
        .notification-menu__icon--event.notification-menu__icon--violation {
            background: rgba(245, 158, 11, 0.15);
            color: #b45309;
        }
        .notification-menu__icon--event.notification-menu__icon--payment {
            background: rgba(var(--brand-rgb), 0.13);
            color: var(--brand-primary);
        }
        .notification-menu__icon--event.notification-menu__icon--cancellation {
            background: rgba(220, 38, 38, 0.12);
            color: #b91c1c;
        }
        .notification-menu__copy {
            display: flex;
            min-width: 0;
            flex: 1 1 auto;
            flex-direction: column;
            gap: 0.1rem;
            padding-top: 0.05rem;
        }
        .notification-menu__item-title {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            color: var(--text-strong);
            font-size: 0.88rem;
            font-weight: 700;
            line-height: 1.3;
        }
        .notification-menu__item-title--security {
            color: #b91c1c;
        }
        .notification-menu__unread-dot {
            display: inline-block;
            flex: 0 0 7px;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--brand-primary);
            box-shadow: 0 0 0 2px rgba(var(--brand-rgb), 0.14);
        }
        /* A cancellation is an exception in the feed, not another payment, so
           its unread marker uses the same red family as cancelled citations. */
        .notification-menu__row--cancellation .notification-menu__unread-dot,
        .notification-menu__row--security .notification-menu__unread-dot {
            background: #dc2626;
            box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.14);
        }
        .notification-menu__row--violation .notification-menu__unread-dot {
            background: #d97706;
            box-shadow: 0 0 0 2px rgba(217, 119, 6, 0.16);
        }
        .notification-menu__item-text {
            overflow: hidden;
            color: var(--text-body);
            font-size: 0.8rem;
            line-height: 1.4;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .notification-menu__item-text strong {
            color: var(--text-strong);
            font-weight: 700;
        }
        .notification-menu__item-text--event {
            display: -webkit-box;
            white-space: normal;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
        }
        .notification-menu__occurrences {
            display: inline-flex;
            align-items: center;
            padding: 0.05rem 0.36rem;
            border-radius: 999px;
            background: var(--surface-muted);
            color: var(--text-body);
            font-size: 0.62rem;
            font-weight: 800;
            line-height: 1.4;
        }
        .notification-menu__item-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.4rem;
            color: var(--text-muted);
            font-size: 0.7rem;
            line-height: 1.4;
        }
        .notification-menu__item-meta > span:not(:last-child)::after {
            content: "·";
            margin-left: 0.4rem;
            color: var(--text-subtle);
        }
        .notification-menu__footer {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            padding: 0.55rem 1rem;
            border-top: 1px solid var(--border-soft);
            background: var(--surface-card);
            color: var(--brand-primary);
            font-size: 0.78rem;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .notification-menu__footer:hover,
        .notification-menu__footer:focus-visible {
            background: rgba(var(--brand-rgb), 0.06);
            color: var(--brand-secondary);
        }
        .notification-menu__footer:focus-visible {
            outline: 2px solid var(--focus-ring);
            outline-offset: -2px;
        }
        .notification-menu__footer i {
            font-size: 0.75rem;
        }
        .notification-menu__empty {
            display: flex;
            align-items: flex-start;
            gap: 0.8rem;
            padding: 1.05rem 1.1rem;
            color: var(--text-body);
        }
        .notification-menu__empty strong {
            display: block;
            color: var(--text-strong);
            font-size: 0.92rem;
            line-height: 1.35;
        }
        .notification-menu__empty div > span {
            display: block;
            margin-top: 0.2rem;
            color: var(--text-muted);
            font-size: 0.82rem;
            line-height: 1.45;
        }
        .notification-menu__check {
            display: inline-flex;
            flex: 0 0 36px;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.12);
            color: #059669;
            font-size: 1rem;
        }

        /* Each row reads as one unread inbox item: a soft blue tint, a round
           avatar, and a reserved corner for the always-visible actions menu. */
        .notification-menu__row {
            position: relative;
            border-radius: 12px;
            background: rgba(var(--brand-rgb), 0.045);
            transition: background-color 0.15s ease;
        }
        .notification-menu__row + .notification-menu__row {
            margin-top: 2px;
        }
        .notification-menu__row:hover,
        .notification-menu__row:focus-within {
            background: rgba(var(--brand-rgb), 0.09);
        }
        /* Security rows carry a quiet red wash while unread so they stand out
           in a mixed feed without turning the whole inbox alarming. */
        .notification-menu__row--security:not(.is-seen):not(.is-muted) {
            background: rgba(220, 38, 38, 0.055);
        }
        .notification-menu__row--security:not(.is-seen):not(.is-muted):hover,
        .notification-menu__row--security:not(.is-seen):not(.is-muted):focus-within {
            background: rgba(220, 38, 38, 0.095);
        }
        .notification-menu__row > .notification-menu__item {
            padding-right: 2.75rem;
        }
        .notification-menu__actions {
            position: absolute;
            top: 7px;
            right: 7px;
        }
        .notification-menu__actions-toggle {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            padding: 0;
            border: 1px solid var(--border-soft);
            border-radius: 50%;
            background: var(--surface-card);
            color: var(--text-muted);
            font-size: 1rem;
            line-height: 1;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }
        /* A 32px visual button still gets a comfortable 44px touch target. */
        .notification-menu__actions-toggle::after {
            content: "";
            position: absolute;
            inset: -6px;
        }
        /* The dots stay visible so the action is discoverable without having
           to guess that hovering the row reveals it. */
        .notification-menu__row:hover .notification-menu__actions-toggle,
        .notification-menu__row:focus-within .notification-menu__actions-toggle,
        .notification-menu__row.is-muted .notification-menu__actions-toggle,
        .notification-menu__actions-toggle[aria-expanded="true"] {
            border-color: rgba(var(--brand-rgb), 0.22);
            background: rgba(var(--brand-rgb), 0.1);
            color: var(--brand-primary);
        }
        .notification-menu__actions-toggle:hover,
        .notification-menu__actions-toggle:focus-visible {
            border-color: rgba(var(--brand-rgb), 0.3);
            background: rgba(var(--brand-rgb), 0.16);
            color: var(--brand-primary);
        }
        .notification-menu__actions-toggle:focus-visible {
            outline: 2px solid var(--focus-ring);
            outline-offset: 1px;
        }
        .notification-menu__row.is-muted {
            background: transparent;
        }
        /* Seen rows keep their content but lose the unread tint, the same
           quiet "already read" treatment used by social inboxes. */
        .notification-menu__row.is-seen {
            background: transparent;
        }
        .notification-menu__row.is-muted > .notification-menu__item {
            opacity: 0.62;
        }
        .notification-menu__row.is-muted > .notification-menu__item:hover,
        .notification-menu__row.is-muted > .notification-menu__item:focus-visible {
            opacity: 1;
        }
        .notification-menu__row.is-muted .notification-menu__icon {
            background: var(--surface-muted);
            color: var(--text-muted);
        }
        .notification-menu__state {
            display: inline-flex;
            align-items: center;
            padding: 0.08rem 0.42rem;
            border-radius: 999px;
            background: var(--surface-muted);
            color: var(--text-body);
            font-size: 0.6rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            line-height: 1.4;
            text-transform: uppercase;
        }
        .notification-action-menu {
            min-width: 264px;
            max-width: calc(100vw - 1rem);
            padding: 0.35rem;
            border: 1px solid var(--border-soft);
            border-radius: 12px;
            background: var(--surface-card);
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.2), 0 3px 10px rgba(15, 23, 42, 0.1);
        }
        .notification-action-menu form {
            margin: 0;
        }
        .notification-action-menu__item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            width: 100%;
            min-height: 42px;
            padding: 0.62rem 0.72rem;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--text-body);
            font-size: 0.86rem;
            font-weight: 600;
            line-height: 1.35;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .notification-action-menu__item i {
            flex: 0 0 1.15rem;
            color: var(--text-muted);
            font-size: 1.05rem;
            text-align: center;
        }
        .notification-action-menu__item span {
            min-width: 0;
        }
        .notification-action-menu__item:hover,
        .notification-action-menu__item:focus-visible {
            background: var(--surface-muted);
            color: var(--text-strong);
        }
        .notification-action-menu__item:focus-visible {
            outline: 2px solid var(--focus-ring);
            outline-offset: -2px;
        }
        .notification-action-menu__item--danger {
            color: var(--text-body);
        }
        .notification-action-menu__item--danger i {
            color: #dc2626;
        }
        .notification-action-menu__item--danger:hover,
        .notification-action-menu__item--danger:focus-visible {
            background: rgba(220, 38, 38, 0.1);
            color: #b91c1c;
        }
        .notification-action-menu__item--danger:hover i,
        .notification-action-menu__item--danger:focus-visible i {
            color: inherit;
        }
        .notification-action-menu__item:disabled {
            cursor: wait;
            opacity: 0.55;
        }
        :root[data-theme="dark"] .notification-action-menu,
        [data-bs-theme="dark"] .notification-action-menu {
            border-color: rgba(148, 163, 184, 0.16);
            background: #1e293b;
            box-shadow: 0 20px 44px rgba(0, 0, 0, 0.55), 0 3px 10px rgba(0, 0, 0, 0.35);
        }
        :root[data-theme="dark"] .notification-action-menu__item:hover,
        :root[data-theme="dark"] .notification-action-menu__item:focus-visible,
        [data-bs-theme="dark"] .notification-action-menu__item:hover,
        [data-bs-theme="dark"] .notification-action-menu__item:focus-visible {
            background: rgba(148, 163, 184, 0.14);
        }
        :root[data-theme="dark"] .notification-action-menu__item--danger:hover,
        :root[data-theme="dark"] .notification-action-menu__item--danger:focus-visible,
        [data-bs-theme="dark"] .notification-action-menu__item--danger:hover,
        [data-bs-theme="dark"] .notification-action-menu__item--danger:focus-visible {
            background: rgba(248, 113, 113, 0.13);
            color: #fca5a5;
        }
        :root[data-theme="dark"] .notification-action-menu__item--danger:hover i,
        :root[data-theme="dark"] .notification-action-menu__item--danger:focus-visible i,
        [data-bs-theme="dark"] .notification-action-menu__item--danger:hover i,
        [data-bs-theme="dark"] .notification-action-menu__item--danger:focus-visible i {
            color: inherit;
        }
        @media (prefers-reduced-motion: reduce) {
            .notification-menu.show { animation: none; }
            .notification-menu__row,
            .notification-menu__footer,
            .notification-menu__actions-toggle { transition: none; }
        }
        .mobile-header-icon { display: none; }

        :root[data-theme="dark"] {
            --surface-bg: #0b0f19;
            --surface-muted: #131c2e;
            --surface-card: #0f172a;
            --text-strong: #f8fafc;
            --text-body: #cbd5e1;
            --text-muted: #94a3b8;
            --text-subtle: #64748b;
            --focus-ring: var(--brand-accent);
            --border-soft: #1e293b;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.35);
            --shadow-md: 0 4px 16px rgba(0, 0, 0, 0.45);
            --shadow-lg: 0 12px 36px rgba(0, 0, 0, 0.6);
        }
        @media (max-width: 768px) {
            .mobile-header-icon {
                display: inline-flex;
                width: 44px;
                height: 44px;
                border: 0;
            }
            /* A phone has no room for a floating 380px card. The panel spans
               the viewport with safe margins, then scrolls internally so it
               can never push past the bottom of the screen. */
            .mobile-topbar .notification-menu {
                position: fixed !important;
                top: calc(64px + env(safe-area-inset-top)) !important;
                right: 8px !important;
                left: 8px !important;
                width: auto !important;
                max-width: none;
                max-height: calc(100vh - 72px - env(safe-area-inset-top) - env(safe-area-inset-bottom));
                max-height: calc(100dvh - 72px - env(safe-area-inset-top) - env(safe-area-inset-bottom));
                transform: none !important;
            }
            .mobile-topbar .notification-menu__list {
                max-height: calc(100vh - 132px - env(safe-area-inset-top) - env(safe-area-inset-bottom));
                max-height: calc(100dvh - 132px - env(safe-area-inset-top) - env(safe-area-inset-bottom));
            }
            .dashboard-breadcrumb { display: none; }
            .dashboard-shell-header .user-profile-badge { display: none; }
        }
        [data-bs-theme="dark"] .notification-menu__count {
            background: rgba(var(--brand-rgb), 0.2);
            color: var(--brand-tint-300);
        }
        [data-bs-theme="dark"] .notification-menu__row {
            background: rgba(var(--brand-rgb), 0.14);
        }
        [data-bs-theme="dark"] .notification-menu__row:hover,
        [data-bs-theme="dark"] .notification-menu__row:focus-within {
            background: rgba(var(--brand-rgb), 0.22);
        }
        [data-bs-theme="dark"] .notification-menu__row.is-muted {
            background: transparent;
        }
        [data-bs-theme="dark"] .notification-menu__row.is-seen {
            background: transparent;
        }
        [data-bs-theme="dark"] .notification-menu__unread-dot {
            background: var(--brand-tint-300);
            box-shadow: 0 0 0 2px rgba(147, 197, 253, 0.18);
        }
        [data-bs-theme="dark"] .notification-menu__row--cancellation .notification-menu__unread-dot,
        [data-bs-theme="dark"] .notification-menu__row--security .notification-menu__unread-dot {
            background: #f87171;
            box-shadow: 0 0 0 2px rgba(248, 113, 113, 0.18);
        }
        [data-bs-theme="dark"] .notification-menu__row--violation .notification-menu__unread-dot {
            background: #fbbf24;
            box-shadow: 0 0 0 2px rgba(251, 191, 36, 0.18);
        }
        [data-bs-theme="dark"] .notification-menu__icon {
            background: hsl(var(--avatar-hue, 222), 55%, 22%);
            color: hsl(var(--avatar-hue, 222), 85%, 82%);
        }
        [data-bs-theme="dark"] .notification-menu__icon--event.notification-menu__icon--info {
            background: rgba(148, 163, 184, 0.14);
            color: #cbd5e1;
        }
        [data-bs-theme="dark"] .notification-menu__icon--event.notification-menu__icon--warning {
            background: rgba(245, 158, 11, 0.17);
            color: #fbbf24;
        }
        [data-bs-theme="dark"] .notification-menu__icon--event.notification-menu__icon--critical,
        [data-bs-theme="dark"] .notification-menu__icon--event.notification-menu__icon--security {
            background: rgba(248, 113, 113, 0.17);
            color: #fca5a5;
        }
        [data-bs-theme="dark"] .notification-menu__icon--event.notification-menu__icon--system {
            background: rgba(96, 165, 250, 0.16);
            color: #93c5fd;
        }
        [data-bs-theme="dark"] .notification-menu__icon--event.notification-menu__icon--violation {
            background: rgba(245, 158, 11, 0.18);
            color: #fbbf24;
        }
        [data-bs-theme="dark"] .notification-menu__icon--event.notification-menu__icon--payment {
            background: rgba(var(--brand-rgb), 0.2);
            color: var(--brand-tint-300);
        }
        [data-bs-theme="dark"] .notification-menu__icon--event.notification-menu__icon--cancellation {
            background: rgba(248, 113, 113, 0.17);
            color: #fca5a5;
        }
        [data-bs-theme="dark"] .notification-menu__row--security:not(.is-seen):not(.is-muted) {
            background: rgba(248, 113, 113, 0.075);
        }
        [data-bs-theme="dark"] .notification-menu__row--security:not(.is-seen):not(.is-muted):hover,
        [data-bs-theme="dark"] .notification-menu__row--security:not(.is-seen):not(.is-muted):focus-within {
            background: rgba(248, 113, 113, 0.12);
        }
        [data-bs-theme="dark"] .notification-menu__item-title--security {
            color: #fca5a5;
        }
        [data-bs-theme="dark"] .notification-menu__row.is-muted .notification-menu__icon {
            background: var(--surface-muted);
            color: var(--text-muted);
        }
        [data-bs-theme="dark"] .notification-menu__footer {
            color: var(--brand-tint-300);
        }
        [data-bs-theme="dark"] .notification-menu__footer:hover,
        [data-bs-theme="dark"] .notification-menu__footer:focus-visible {
            background: rgba(var(--brand-rgb), 0.16);
            color: #bfdbfe;
        }
        [data-bs-theme="dark"] .notification-menu__check {
            background: rgba(16, 185, 129, 0.18);
            color: #6ee7b7;
        }
        [data-bs-theme="dark"] .notification-menu__actions-toggle {
            border-color: transparent;
            background: rgba(255, 255, 255, 0.07);
            color: #cbd5e1;
            box-shadow: none;
        }
        [data-bs-theme="dark"] .notification-menu__row:hover .notification-menu__actions-toggle,
        [data-bs-theme="dark"] .notification-menu__row:focus-within .notification-menu__actions-toggle,
        [data-bs-theme="dark"] .notification-menu__row.is-muted .notification-menu__actions-toggle,
        [data-bs-theme="dark"] .notification-menu__actions-toggle[aria-expanded="true"] {
            border-color: transparent;
            background: rgba(255, 255, 255, 0.14);
            color: var(--brand-tint-300);
        }

        :root[data-theme="light"] {
            --surface-bg: #f8fafc;
            --surface-muted: #f1f5f9;
            --surface-card: #ffffff;
            --text-strong: #0f172a;
            --text-body: #334155;
            --text-muted: #64748b;
            --text-subtle: #94a3b8;
            --focus-ring: var(--brand-primary);
            --border-soft: #e2e8f0;
        }

        /* Role identity. The body carries the signed-in role as a class. Both
           roles now read the same electric-blue brand: the enforcer block used
           to override it with a second accent, which made the same ledger
           look like two different products depending on who was signed in.
           Keeping the block
           (and repeating it per color scheme) lets future role-specific tweaks
           stay local without reintroducing a second accent color. The focus
           ring deliberately falls back to the themed :root value so dark mode
           still gets the lighter blue accent. */
        body.role-enforcer,
        :root[data-theme="dark"] body.role-enforcer,
        :root[data-theme="light"] body.role-enforcer {
            --brand-primary: #0066ff;
            --brand-secondary: #0052cc;
            --brand-accent: #0080ff;
            --brand-highlight: #38bdf8;
            --brand-500: #3b82f6;
            --brand-600: #2563eb;
            --brand-800: #1e40af;
            --brand-900: #1e3a8a;
            --brand-tint-50: #eff6ff;
            --brand-tint-100: #dbeafe;
            --brand-tint-300: #93c5fd;
            --brand-tint-400: #60a5fa;
            --brand-rgb: 0, 102, 255;
            --brand-500-rgb: 59, 130, 246;
        }

        * {
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body {
            background-color: var(--surface-bg);
            overflow-x: hidden;
            color: var(--text-body);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            position: relative;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .empty-state {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 2.2rem;
            color: var(--brand-tint-400, #60a5fa);
            display: block;
            margin-bottom: 0.5rem;
        }

        .empty-state-title {
            font-weight: 700;
            color: var(--text-strong);
            margin-bottom: 0.2rem;
        }

        .sidebar {
            width: var(--sidebar-width);
            min-height: 100vh;
            background: linear-gradient(180deg, #0b1329 0%, #070d1d 100%);
            color: white;
            transition: width var(--transition-speed) var(--ease-premium), 
                        transform var(--transition-speed) var(--ease-premium);
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            box-shadow: 4px 0 24px rgba(0, 0, 0, 0.2);
            border-right: 1px solid rgba(255, 255, 255, 0.07);
        }

        .sidebar::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(255,255,255,0.02) 0%, rgba(255,255,255,0) 30%);
            pointer-events: none;
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
        }

        /* The nav column scrolls on short laptop screens instead of pushing
           the Logout item below the bottom edge, where a fixed sidebar can
           never be scrolled to. The collapse toggle is a sibling of this
           column, so it keeps sitting on the sidebar border. */
        .sidebar > .position-sticky {
            max-height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.25) transparent;
        }

        .sidebar > .position-sticky::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar > .position-sticky::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.25);
            border-radius: 3px;
        }

        .sidebar a {
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            white-space: nowrap;
            overflow: hidden;
            transition: all var(--transition-speed) var(--ease-premium);
            border-radius: 12px;
            margin: 4px 12px;
        }

        .sidebar.collapsed a {
            padding: 14px 0;
            justify-content: center;
            margin: 4px 8px;
        }

        .sidebar a i {
            font-size: 1.25rem;
            min-width: 40px;
            text-align: center;
            transition: transform 0.3s var(--ease-premium);
        }

        .sidebar .nav-text {
            transition: opacity var(--transition-speed) ease, 
                        visibility var(--transition-speed) ease;
            opacity: 1;
            visibility: visible;
        }

        .sidebar.collapsed .nav-text,
        .sidebar.collapsed .sidebar-header-text {
            opacity: 0;
            visibility: hidden;
            width: 0;
            display: none;
        }

        .sidebar a:hover {
            color: white;
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(4px);
        }
        
        .sidebar a.active {
            color: white;
            background: var(--brand-primary);
            font-weight: 600;
            box-shadow: 0 4px 14px rgba(var(--brand-rgb), 0.4);
        }
        
        .sidebar .nav-link {
            position: relative;
        }

        .sidebar .nav-link:hover i {
            transform: scale(1.1);
        }

        .sidebar .nav-link.active i {
            transform: scale(1.08);
        }

        .sidebar-toggle {
            position: absolute;
            right: -17px;
            top: 50%;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            padding: 0;
            background: #0066ff;
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 50%;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 1001;
            transition: background-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
            opacity: 1;
            box-shadow: 0 2px 8px rgba(0, 102, 255, 0.35);
            font-size: 0.95rem;
        }

        .role-admin .sidebar-toggle {
            right: -17px;
            width: 34px;
            height: 34px;
        }

        .sidebar-toggle:hover,
        .sidebar-toggle:focus-visible {
            background: #0052cc;
            border-color: #0052cc;
            color: #ffffff;
            box-shadow: 0 3px 10px rgba(0, 102, 255, 0.55);
        }

        .sidebar.collapsed .sidebar-toggle {
            transform: translateY(-50%) rotate(180deg);
        }

        .sidebar.collapsed .sidebar-toggle:hover {
            transform: translateY(-50%) rotate(180deg) scale(1.05);
        }
        .sidebar-toggle:focus-visible {
            outline: 3px solid #ffffff;
            outline-offset: 2px;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            transition: margin-left var(--transition-speed) ease;
            width: calc(100% - var(--sidebar-width));
            padding: 20px;
            min-height: 100vh;
            /* No entrance animation here: with a view transition active, the
               new page snapshot is captured while this fade is still running,
               so old and new text overlapped and looked scattered. */
        }

        .sidebar.collapsed + .main-content {
            margin-left: var(--sidebar-collapsed-width);
            width: calc(100% - var(--sidebar-collapsed-width));
        }

        /* Modal & Backdrop Stacking Context Fix */
        .modal {
            z-index: 1060 !important;
        }
        .modal-backdrop {
            z-index: 1050 !important;
            background-color: rgba(15, 23, 42, 0.65) !important;
        }
        .modal-backdrop.show {
            opacity: 1 !important;
            backdrop-filter: blur(4px) !important;
            -webkit-backdrop-filter: blur(4px) !important;
        }
        .modal.fade .modal-dialog {
            transform: scale(0.96) translateY(10px);
            opacity: 0;
            transition: transform 0.24s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.24s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        .modal.show .modal-dialog {
            transform: scale(1) translateY(0) !important;
            opacity: 1 !important;
        }

        /* Enhanced Glassmorphic Card Styling & Hover Transitions */
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            background: var(--surface-card);
            border: 1px solid var(--border-soft);
            transition: transform 0.35s var(--ease-premium), 
                        box-shadow 0.35s var(--ease-premium), 
                        border-color 0.35s var(--ease-premium);
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: var(--brand-accent);
        }

        .card-header {
            border-bottom: 1px solid var(--border-soft);
            background-color: transparent;
            font-weight: 600;
            color: var(--text-strong);
        }

        /* Button Micro-Interactions & Hover Lift */
        .btn {
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.25s var(--ease-premium);
            border: 2px solid transparent;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn:active {
            transform: translateY(0) scale(0.98);
        }

        /* Primary Electric Blue Buttons */
        .btn-primary {
            background: var(--brand-primary);
            border: 2px solid var(--brand-primary);
            color: #ffffff;
            box-shadow: 0 2px 10px rgba(var(--brand-rgb), 0.35);
        }

        .btn-primary:hover {
            background: var(--brand-secondary);
            border-color: var(--brand-secondary);
            color: #ffffff;
            box-shadow: 0 4px 18px rgba(var(--brand-rgb), 0.45);
        }

        .btn-outline-primary {
            border: 2px solid var(--brand-primary);
            color: var(--brand-primary);
            background: transparent;
        }

        .btn-outline-primary:hover {
            background: var(--brand-primary);
            border-color: var(--brand-primary);
            color: #ffffff;
        }

        /* Success Emerald Green Buttons */
        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: 2px solid #10b981;
            color: #ffffff;
            box-shadow: 0 2px 10px rgba(16, 185, 129, 0.35);
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: #ffffff;
            box-shadow: 0 4px 18px rgba(16, 185, 129, 0.45);
        }

        /* Warning/Pending Mustard Buttons */
        .btn-warning {
            background: linear-gradient(135deg, #eab308 0%, #ca8a04 100%);
            border: 2px solid #ca8a04;
            color: #ffffff;
            box-shadow: 0 2px 10px rgba(202, 138, 4, 0.35);
        }

        .btn-warning:hover {
            background: linear-gradient(135deg, #ca8a04 0%, #a16207 100%);
            border-color: #a16207;
            color: #ffffff;
            box-shadow: 0 4px 16px rgba(202, 138, 4, 0.45);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border: 2px solid #ef4444;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3);
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            border-color: #dc2626;
            color: #ffffff;
            box-shadow: 0 4px 16px rgba(239, 68, 68, 0.4);
        }

        .btn-secondary {
            background: #808080;
            border: 2px solid #808080;
            color: #ffffff;
        }

        .btn-secondary:hover {
            background: #666666;
            border-color: #666666;
            color: #ffffff;
        }

        .btn-info {
            background: #f0f0f0;
            border: 2px solid #000000;
            color: #000000;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .btn-info:hover {
            background: #e0e0e0;
            border-color: #000000;
            color: #000000;
        }

        .btn-light {
            background: var(--surface-muted);
            border: 2px solid var(--border-soft);
            color: var(--text-body);
        }

        .btn-light:hover {
            background: var(--surface-card);
            border-color: #000000;
        }

        .btn-dark {
            background: #000000;
            border: 2px solid #000000;
            color: #ffffff;
        }

        .btn-dark:hover {
            background: #1a1a1a;
            color: #ffffff;
        }

        /* Dropdown Fade Animation */
        .dropdown-menu {
            border-radius: 12px;
            border: 1px solid var(--border-soft);
            box-shadow: var(--shadow-lg);
            animation: dropdownFadeIn 0.2s var(--ease-premium);
        }

        @keyframes dropdownFadeIn {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dropdown-item {
            transition: all 0.2s var(--ease-premium);
            border-radius: 8px;
            margin: 2px 4px;
            width: calc(100% - 8px);
            color: var(--text-body);
        }

        .dropdown-item:hover {
            background-color: var(--surface-muted);
            transform: translateX(4px);
            color: var(--text-strong);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--brand-500);
            box-shadow: 0 0 0 0.2rem rgba(var(--brand-rgb), 0.25);
            transform: translateY(-1px);
            transition: all 0.2s var(--ease-premium);
        }

        .form-control,
        .form-select {
            border-color: var(--border-soft);
            transition: all 0.2s var(--ease-premium);
        }

        .main-content .h2 {
            color: var(--text-strong);
            font-weight: 700;
            letter-spacing: -0.3px;
        }

        /* Premium KPI Cards - Colorful with Smooth Animations */
        .premium-kpi {
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            border: none;
            color: #ffffff !important;
            box-shadow: var(--shadow-md);
            /* The card itself stays still: a card that is always moving makes
               the dashboard feel unstable while charts and numbers are being
               read. Its medallion carries the slower gravity drift; the hover
               lift below still gives the card its interactive feedback. */
            transition: all 0.4s var(--ease-premium);
            animation: none;
        }

        .premium-kpi:hover {
            transform: translateY(-8px) scale(1.02) !important;
            box-shadow: var(--shadow-lg) !important;
        }

        .premium-kpi i {
            transition: transform 0.4s var(--ease-premium);
            opacity: 0.9;
        }

        .premium-kpi:hover i {
            transform: scale(1.2) rotate(5deg);
            opacity: 1;
        }

        .premium-kpi::after {
            content: '';
            position: absolute;
            bottom: -40%;
            right: -35%;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0) 70%);
            pointer-events: none;
            transition: transform 0.5s ease;
        }

        .premium-kpi:hover::after {
            transform: scale(1.4);
        }

        .premium-kpi::before {
            content: '';
            position: absolute;
            top: -120%;
            left: -25%;
            width: 35%;
            height: 300%;
            background: linear-gradient(180deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.25) 50%, rgba(255,255,255,0) 100%);
            transform: rotate(20deg);
            /* The looping shine overlay made the figures flicker as it passed.
               Keep the card's static gradient; drop the moving sweep. */
            display: none;
        }

        /* Colorful KPI Card Backgrounds */
        .premium-kpi.bg-primary {
            background: linear-gradient(135deg, var(--brand-accent) 0%, var(--brand-secondary) 100%) !important;
            color: #ffffff !important;
            border: none !important;
            box-shadow: 0 8px 24px rgba(var(--brand-rgb), 0.4);
        }

        .premium-kpi.bg-primary:hover {
            box-shadow: 0 12px 32px rgba(var(--brand-rgb), 0.5) !important;
        }

        .premium-kpi.bg-primary i {
            color: #ffffff !important;
        }

        .premium-kpi.bg-success {
            background: linear-gradient(135deg, #10b981 0%, #047857 100%) !important;
            color: #ffffff !important;
            border: none !important;
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.4);
        }

        .premium-kpi.bg-success:hover {
            box-shadow: 0 12px 32px rgba(16, 185, 129, 0.5) !important;
        }

        .premium-kpi.bg-success i {
            color: #ffffff !important;
        }

        .premium-kpi.bg-info {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%) !important;
            color: #ffffff !important;
            border: none !important;
            box-shadow: 0 8px 24px rgba(6, 182, 212, 0.4);
        }

        .premium-kpi.bg-info:hover {
            box-shadow: 0 12px 32px rgba(6, 182, 212, 0.5) !important;
        }

        .premium-kpi.bg-info i {
            color: #ffffff !important;
        }

        .premium-kpi.bg-warning {
            background: linear-gradient(135deg, #eab308 0%, #ca8a04 100%) !important;
            color: #ffffff !important;
            border: none !important;
            box-shadow: 0 8px 24px rgba(202, 138, 4, 0.4);
        }

        .premium-kpi.bg-warning:hover {
            box-shadow: 0 12px 32px rgba(202, 138, 4, 0.5) !important;
        }

        .premium-kpi.bg-warning i {
            color: #ffffff !important;
        }

        .premium-kpi.bg-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
            color: #ffffff !important;
            border: none !important;
            box-shadow: 0 8px 24px rgba(239, 68, 68, 0.4);
        }

        .premium-kpi.bg-danger:hover {
            box-shadow: 0 12px 32px rgba(239, 68, 68, 0.5) !important;
        }

        .premium-kpi.bg-danger i {
            color: #ffffff !important;
        }

        /* Interactive Table Row Hover Effects */
        .table thead th {
            border-bottom: 2px solid var(--border-soft);
            color: var(--text-strong);
            font-size: 0.75rem;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            font-weight: 700;
            background-color: var(--surface-muted);
        }

        .table tbody tr {
            border-color: var(--border-soft);
            transition: all 0.25s var(--ease-premium);
        }

        .table tbody tr:hover {
            background-color: var(--surface-muted) !important;
        }

        /* Modern Sleek Scrollbar for Responsive Tables */
        .table-responsive {
            scrollbar-width: thin;
            scrollbar-color: rgba(100, 116, 139, 0.25) transparent;
        }

        .table-responsive::-webkit-scrollbar {
            height: 6px;
            width: 6px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: transparent;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: rgba(100, 116, 139, 0.25);
            border-radius: 999px;
        }

        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: rgba(100, 116, 139, 0.45);
        }

        /* Cards arrive in their final position. The old staggered reveal
           (opacity 0 + translateY, with per-card delays) was captured mid-
           animation by the view transition, so after a reload the headings,
           figures and table text appeared scattered and then jumped into
           place. The class is kept so existing views do not need editing. */
        .premium-reveal {
            opacity: 1;
            transform: none;
        }

        .premium-pulse {
            animation: premiumPulse 3s ease-in-out infinite;
        }

        @keyframes premiumShine {
            0%, 68% {
                transform: translateX(0) rotate(20deg);
                opacity: 0;
            }
            72% {
                opacity: 1;
            }
            82%, 100% {
                transform: translateX(430%) rotate(20deg);
                opacity: 0;
            }
        }

        @keyframes premiumPulse {
            0%, 100% { box-shadow: 0 18px 38px rgba(200, 30, 43, 0.28); }
            50% { box-shadow: 0 24px 54px rgba(212, 160, 23, 0.38); }
        }

        @keyframes kpiFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        .table td, .table th {
            vertical-align: middle;
            background-color: transparent;
        }

        .table-responsive {
            border-radius: 12px;
        }

        /* Prevent dropdown menus inside tables from clipping or collapsing container bounds */
        .col-actions .dropdown-menu,
        .dropdown-menu {
            z-index: 1060 !important;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15) !important;
        }

        /* Colorful Status Badges - Restored */
        .badge {
            font-weight: 700;
            letter-spacing: 0.03em;
            padding: 0.5em 1em;
            border-radius: 8px;
            transition: all 0.2s var(--ease-premium);
            border: none;
            text-transform: uppercase;
            font-size: 0.75rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        /* Success/Paid - Emerald */
        .badge.bg-success {
            background: linear-gradient(135deg, #10b981 0%, #047857 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.4);
        }

        .badge.bg-success:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.5);
        }

        /* Warning/Pending - Mustard */
        .badge.bg-warning {
            background: linear-gradient(135deg, #eab308 0%, #ca8a04 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(202, 138, 4, 0.4);
        }

        .badge.bg-warning:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(202, 138, 4, 0.5);
        }

        /* Danger/Cancelled - Red */
        .badge.bg-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
        }

        .badge.bg-danger:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.5);
        }

        /* Primary - Electric Blue */
        .badge.bg-primary {
            background: linear-gradient(135deg, var(--brand-accent) 0%, var(--brand-secondary) 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(var(--brand-rgb), 0.4);
        }

        .badge.bg-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(var(--brand-rgb), 0.5);
        }

        /* Secondary - Gray (keeping monochrome) */
        .badge.bg-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        /* Info - Cyan */
        .badge.bg-info {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(6, 182, 212, 0.4);
        }

        /* Light - White with border (monochrome) */
        .badge.bg-light {
            background-color: #fafafa !important;
            color: #000000 !important;
            border: 1px solid #e0e0e0 !important;
        }

        /* Dark - Black (monochrome) */
        .badge.bg-dark {
            background-color: #000000 !important;
            color: #ffffff !important;
        }

        /* Dark subtle - for ticket IDs etc (monochrome) */
        .badge.bg-dark-subtle {
            background-color: #f5f5f5 !important;
            color: #000000 !important;
            border: 1px solid #e0e0e0 !important;
            font-weight: 600;
        }

        .badge.bg-secondary-subtle {
            background-color: #f5f5f5 !important;
            color: #000000 !important;
            border: 1px solid #e0e0e0 !important;
            font-weight: 600;
        }

        /* Rounded pill badges */
        .badge.rounded-pill {
            padding: 0.4em 1.2em;
        }

        /* Warning / Pending Color Palette - Mustard */
        .text-warning {
            color: #ca8a04 !important;
        }
        .bg-warning-subtle {
            background-color: #fef9c3 !important;
            color: #854d0e !important;
        }
        .text-warning-emphasis {
            color: #854d0e !important;
        }
        .border-warning-subtle {
            border-color: #fef08a !important;
        }

        .btn {
            border-radius: 10px;
            font-weight: 600;
        }

        .desktop-header {
            background: var(--surface-card);
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            /* The bar stays a slim control strip: breadcrumb on the left,
               search, notifications, theme and identity on the right. */
            padding: 0.5rem 1rem !important;
            gap: 0.75rem;
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s var(--ease-premium);
            /* The notification menu is a child of this header, while the KPI
               cards below create their own isolated stacking contexts. Keep the
               whole control strip in a deliberate layer above the dashboard
               cards so the menu can always paint over them, regardless of any
               animation or containment on the content below. Stay below the
               sidebar (1000) and modals (1060). */
            position: relative;
            z-index: 30;
        }

        [data-bs-theme="dark"] .desktop-header {
            background: var(--surface-card);
            border: 1px solid var(--border-soft);
            box-shadow: var(--shadow-md);
        }

        .header-title {
            font-size: 1.35rem;
            font-weight: 800;
            margin: 0;
            color: var(--text-strong);
            letter-spacing: -0.02em;
        }

        [data-bs-theme="dark"] .header-title {
            color: var(--text-strong);
        }

        .user-profile-badge {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
            max-width: 100%;
            padding: 0.5rem 1rem;
            background: var(--surface-muted);
            border: 1px solid var(--border-soft);
            border-radius: 12px;
            transition: all 0.3s var(--ease-premium);
        }

        /* A long display name must not push the header controls off the edge.
           The text block shrinks and the name ellipsises; the avatar keeps its
           size. */
        .user-profile-badge > .d-flex.flex-column {
            min-width: 0;
        }

        .user-profile-badge > .d-flex.flex-column > .fw-bold {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        [data-bs-theme="dark"] .user-profile-badge {
            background: var(--surface-muted);
            border: 1px solid var(--border-soft);
        }

        /* Utility colours are written for light cards, so on the dark palette
           they turn into near-black text on navy. Remap them; badges keep
           their own colour pairing and are left alone. */
        [data-bs-theme="dark"] .text-dark:not(.badge) {
            color: #e2e8f0 !important;
        }

        [data-bs-theme="dark"] .text-primary:not(.badge) {
            color: var(--brand-tint-300) !important;
        }

        [data-bs-theme="dark"] .text-danger:not(.badge) {
            color: #fca5a5 !important;
        }

        [data-bs-theme="dark"] .text-success:not(.badge) {
            color: #6ee7b7 !important;
        }

        [data-bs-theme="dark"] .text-warning:not(.badge) {
            color: #fde047 !important;
        }

        [data-bs-theme="dark"] .bg-warning-subtle {
            background-color: rgba(202, 138, 4, 0.22) !important;
            color: #fef08a !important;
        }

        [data-bs-theme="dark"] .text-warning-emphasis {
            color: #fef08a !important;
        }

        [data-bs-theme="dark"] .border-warning-subtle {
            border-color: rgba(202, 138, 4, 0.4) !important;
        }

        /* Bootstrap ships .bg-white / .bg-light with !important, so a panel
           painted with one of them stayed white while its text took the dark
           palette's near-white -- a 1.05:1 card header. Remap the surfaces
           themselves. Only the background is touched: .card-header already
           sets its own colour and the .text-* remaps above still apply.
           Badges, progress fills and the small white discs (avatar circles,
           KPI medallions) are intentionally light and stay that way. */
        [data-bs-theme="dark"] .bg-white:not(.badge):not(.progress-bar):not(.bg-opacity-25):not(.rounded-circle),
        [data-bs-theme="dark"] .bg-light:not(.badge):not(.progress-bar) {
            background-color: var(--surface-muted) !important;
            border-color: var(--border-soft);
        }

        /* The phone top bar is the one surface the page slides under, so it has
           to read as a layer above the content. In dark mode the bar and the
           panels beneath it are painted from the same slate ramp and the light
           theme's black drop shadow disappears against a near-black page, so a
           half-scrolled KPI row looked like a stray sliver glued to the bar
           rather than content passing beneath it. A lit surface plus a
           visible hairline marks the edge. z-index stays at 990: the drawer
           (1000) still has to cover the menu button. */
        [data-bs-theme="dark"] .mobile-topbar {
            background-color: var(--surface-muted);
            border-bottom-color: #334155;
        }

        [data-bs-theme="dark"] .mobile-topbar.is-scrolled {
            box-shadow: 0 1px 0 rgba(255, 255, 255, 0.05),
                        0 10px 26px rgba(0, 0, 0, 0.55);
        }

        [data-bs-theme="dark"] .btn-outline-danger {
            --bs-btn-color: #fca5a5;
            --bs-btn-border-color: #f87171;
            --bs-btn-hover-bg: #7f1d1d;
            --bs-btn-hover-border-color: #f87171;
            --bs-btn-hover-color: #fee2e2;
            --bs-btn-active-bg: #991b1b;
            --bs-btn-active-border-color: #f87171;
            --bs-btn-active-color: #fee2e2;
        }

        [data-bs-theme="dark"] .desktop-header .text-danger,
        [data-bs-theme="dark"] .mobile-topbar .text-danger {
            color: #fca5a5 !important;
        }

        /* The profile block is a read-only identity badge. It deliberately has
           no hover lift, because a lifted card with no action reads as broken. */

        .avatar-circle {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, var(--brand-600) 0%, var(--brand-800) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 0.85rem;
            box-shadow: 0 2px 8px rgba(var(--brand-rgb), 0.3);
            overflow: hidden;
            flex-shrink: 0;
            border: 2px solid var(--brand-tint-400);
        }

        .topbar-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            display: block;
        }

        .topbar-avatar-initials {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: 700;
            color: #fff;
            background: linear-gradient(135deg, #c81e2b 0%, #d4a017 100%);
            border-radius: 50%;
        }

        .theme-select {
            min-width: 110px;
            min-height: 44px;
            border-radius: 10px;
            border: 1px solid var(--border-soft);
            background-color: var(--surface-card);
            color: var(--text-body);
            font-size: 0.85rem;
            font-weight: 600;
            padding: 0.4rem 2rem 0.4rem 0.75rem;
            cursor: pointer;
            transition: all 0.2s var(--ease-premium);
        }

        .theme-select:hover {
            border-color: var(--brand-primary);
        }

        [data-bs-theme="dark"] .theme-select {
            background-color: var(--surface-card);
            border: 1px solid var(--border-soft);
            color: var(--text-body);
        }

        .modal-content {
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            background: var(--surface-card);
        }

        .modal-header {
            border-bottom: 1px solid var(--border-soft);
            background: var(--surface-card);
        }

        .modal-footer {
            border-top: 1px solid var(--border-soft);
            background: var(--surface-muted);
        }

        .table-light,
        .table > :not(caption) > * > * {
            --bs-table-bg: transparent;
        }

        .text-muted {
            color: var(--text-muted) !important;
        }

        /* ═══════════════════════════════════════════════════════════════
           INTERACTION & ACCESSIBILITY LAYER
           One set of rules for every screen: keyboard focus you can see,
           finger-sized controls, and text colours that stay readable.
           ═══════════════════════════════════════════════════════════════ */

        /* Keyboard focus. Browsers drop the default ring on styled buttons and
           links, which left keyboard users with no idea where they were. */
        a:focus-visible,
        button:focus-visible,
        [role="button"]:focus-visible,
        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible,
        summary:focus-visible,
        .nav-link:focus-visible,
        .dropdown-item:focus-visible,
        .page-link:focus-visible {
            outline: 3px solid var(--focus-ring) !important;
            outline-offset: 2px !important;
            border-radius: 8px;
        }

        /* Mouse users keep the calm look: the ring is for keyboard only. */
        a:focus:not(:focus-visible),
        button:focus:not(:focus-visible) {
            outline: none;
        }

        /* Anything that behaves like a control should look clickable. */
        [role="button"],
        [data-bs-toggle]:not(button):not(a),
        label[for],
        .cursor-pointer {
            cursor: pointer;
        }

        ::selection {
            background: rgba(var(--brand-rgb), 0.22);
            color: inherit;
        }

        /* Form focus matches the ring above, so every field reacts the same. */
        .form-control:focus,
        .form-select:focus,
        .form-check-input:focus {
            border-color: var(--brand-tint-400);
            box-shadow: 0 0 0 3px rgba(var(--brand-rgb), 0.18);
        }

        /* Disabled controls read as disabled without needing a hover. */
        .btn:disabled,
        .btn.disabled,
        button:disabled {
            cursor: not-allowed;
            opacity: 0.6;
        }

        /* A submit that is on its way gets a spinner and stops accepting a
           second click (see the busy-state script at the end of the layout). */
        .btn.is-busy {
            pointer-events: none;
            opacity: 0.85;
        }

        .btn.is-busy .btn-busy-spinner {
            display: inline-block;
            width: 0.9em;
            height: 0.9em;
            margin-right: 0.45em;
            vertical-align: -0.1em;
            border: 2px solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: btnBusySpin 0.6s linear infinite;
        }

        @keyframes btnBusySpin {
            to { transform: rotate(360deg); }
        }

        @media (prefers-color-scheme: dark) {
            /* The OS dark setting is only a fallback: an explicit "Light"
               pick must still render light, so everything below is skipped
               when the user has chosen the light theme.

               This palette is the same navy/blue the Dark option uses. It used
               to be burgundy and gold, so "Auto" on a dark OS rendered a red
               system while "Dark" rendered blue: two different products from
               one setting. The matching tokens are declared here too, so Auto
               on a dark OS also gets readable text on the dark surfaces. */
            :root:not([data-theme="light"]) {
            --surface-bg: #0b0f19;
            --surface-muted: #131c2e;
            --surface-card: #0f172a;
            --text-strong: #f8fafc;
            --text-body: #cbd5e1;
            --text-muted: #94a3b8;
            --text-subtle: #64748b;
            --focus-ring: var(--brand-500);
            --border-soft: #1e293b;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.35);
            --shadow-md: 0 4px 16px rgba(0, 0, 0, 0.45);
            --shadow-lg: 0 12px 36px rgba(0, 0, 0, 0.6);

            body {
                background: #0b0f19;
            }

            .sidebar {
                background: linear-gradient(180deg, #0b1329 0%, #070d1d 100%);
                border-right: 1px solid rgba(255, 255, 255, 0.07);
            }

            .sidebar a {
                color: #94a3b8;
            }

            .sidebar a:hover {
                color: #f8fafc;
                background: rgba(255, 255, 255, 0.08);
            }

            .sidebar a.active {
                color: #ffffff;
                background: var(--brand-primary);
                box-shadow: 0 4px 14px rgba(var(--brand-rgb), 0.45);
            }

            .mobile-topbar,
            .desktop-header {
                background: #0f172a;
                border-color: #1e293b !important;
            }

            .theme-select {
                border-color: #1e293b;
                background-color: #131c2e;
                color: #cbd5e1;
            }

            .card {
                border: 1px solid #1e293b;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.45);
                background: #0f172a;
            }

            .card-header {
                border-bottom-color: #1e293b;
            }

            .btn-outline-primary {
                color: var(--brand-tint-300);
                border-color: var(--brand-500);
            }

            .btn-outline-primary:hover {
                background: var(--brand-900);
                border-color: var(--brand-tint-400);
                color: var(--brand-tint-50);
            }

            .form-control,
            .form-select,
            .input-group-text {
                background-color: #131c2e;
                border-color: #1e293b;
                color: #f8fafc;
            }

            .form-control::placeholder {
                color: #64748b;
            }

            .table thead th {
                color: #cbd5e1;
                border-bottom-color: #1e293b;
                background-color: #131c2e;
            }

            .table tbody tr {
                border-color: #1e293b;
            }

            .table tbody tr:hover {
                background-color: #162238;
            }

            .badge.bg-dark-subtle {
                background-color: #131c2e !important;
                color: #cbd5e1 !important;
                border-color: #1e293b !important;
            }

            .modal-content {
                background: #0f172a;
                border-color: #1e293b;
                box-shadow: 0 26px 70px rgba(0, 0, 0, 0.65);
            }

            .modal-header,
            .modal-footer {
                border-color: #1e293b;
            }

            .modal-footer {
                background: #131c2e;
            }

            .alert {
                color: var(--brand-tint-100);
            }

            .alert-success {
                background-color: #0c3a2a;
            }

            .alert-danger {
                background-color: #3f1420;
            }

            .alert-warning {
                background-color: #3a2c08;
                color: #ffe8a0;
            }

            .table-premium-mobile tr {
                background: #0f2a44;
                border-color: #1e4976;
                box-shadow: 0 10px 22px rgba(2, 8, 20, 0.5);
            }

            .table-premium-mobile td::before {
                color: #9dc2e0;
            }

            body::before {
                background: var(--brand-600);
                opacity: 0.22;
            }

            body::after {
                background: var(--brand-highlight);
                opacity: 0.18;
            }
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .premium-reveal,
            .premium-kpi::before,
            .premium-pulse,
            .premium-kpi,
            body::before,
            body::after {
                animation: none !important;
            }

            /* Cancelling the reveal animation must not leave it at opacity 0. */
            .premium-reveal {
                opacity: 1 !important;
                transform: none !important;
            }

            .card,
            .sidebar .nav-link {
                transition: none !important;
            }

            /* Respect the OS "reduce motion" setting everywhere, not just the
               decorative layer: no slides, fades or count-up easing remain. */
            *,
            *::before,
            *::after {
                animation-duration: 0.001ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.001ms !important;
                scroll-behavior: auto !important;
            }
        }

        /* Blue Theme Alerts */
        .alert {
            border: 2px solid;
            border-radius: 12px;
            transition: all 0.3s var(--ease-premium);
            font-weight: 600;
        }

        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border-color: #10b981;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #991b1b;
            border-color: #ef4444;
        }

        .alert-warning {
            background-color: #fef9c3;
            color: #854d0e;
            border-color: #eab308;
        }

        .alert-info {
            background-color: var(--brand-tint-100);
            color: var(--brand-800);
            border-color: var(--brand-500);
        }

        .alert-primary {
            background-color: var(--brand-tint-100);
            color: var(--brand-900);
            border-color: var(--brand-600);
        }

        body.role-enforcer .card-header,
        body.role-enforcer .table-light {
            background: var(--surface-muted) !important;
        }

        body.role-enforcer .border-bottom {
            border-color: var(--brand-tint-100) !important;
        }

        .mobile-topbar {
            display: none;
            position: sticky;
            top: 0;
            z-index: 990;
            background: var(--surface-card);
            border-bottom: 1px solid var(--border-soft);
            padding: 12px;
            box-shadow: var(--shadow-sm);
        }

        .mobile-sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 998;
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }

        body.sidebar-open .mobile-sidebar-backdrop {
            display: block;
        }

        .page-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-strong);
            margin: 0;
        }

        /* The phone bar stays one line high whatever the page is called: the
           title takes the space that is left and shortens with an ellipsis
           instead of pushing the controls off the edge or wrapping. */
        .mobile-topbar .page-title {
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            line-height: 1.3;
        }

        /* The bar keeps its controls narrow and a touch shorter than the
           form default, so it reads as a header rather than a form row. */
        @media (max-width: 768px) {
            /* One compact bar: menu button and theme picker keep their size,
               the title takes whatever is left and shortens with an ellipsis.
               Explicit flex-basis stops the select from being squeezed on the
               narrowest phones, and the safe-area inset keeps the row clear of
               the status bar / notch. */
            .mobile-topbar {
                gap: 0.6rem;
                padding: 10px 12px;
                padding-top: calc(10px + env(safe-area-inset-top));
            }
            .mobile-topbar #mobileMenuBtn {
                flex: 0 0 44px;
                width: 44px;
                height: 44px;
                min-height: 44px;
                padding: 0;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            .mobile-topbar .theme-select {
                flex: 0 0 auto;
                min-width: 0;
                width: 92px;
                min-height: 38px;
                padding-left: 0.55rem;
                font-size: 0.82rem;
            }
        }

        @media (max-width: 400px) {
            .mobile-topbar .page-title {
                font-size: 0.98rem;
            }

            .mobile-topbar .theme-select {
                width: 82px;
            }

            /* Keep the page name readable on the smallest phones. The citation
               lookup shortcut is supplemental; notifications and the drawer
               stay available. */
            .mobile-topbar .mobile-search-shortcut {
                display: none;
            }
        }

        @media (max-width: 768px) {
            /* On a phone the sidebar is a drawer, not a rail: it is either
               off-screen or open at a readable width. The desktop collapse state
               is ignored here — an 80px rail with its labels clipped is what made
               this menu look cramped and hard to read. */
            .sidebar,
            .sidebar.collapsed,
            .sidebar.active.collapsed {
                /* The drawer is wider than the desktop rail it used to be parked
                   behind: at -var(--sidebar-width) a min(320px, 86vw) drawer kept
                   40px on screen. Because the sidebar outranks the phone topbar
                   (z-index 1000 vs 990) that strip also covered the menu button,
                   so tapping it did nothing and the menu looked broken. Offset by
                   the drawer's own width, and drop the shadow while shut so none
                   of it bleeds back past the edge. */
                --drawer-width: min(320px, 86vw);
                left: calc(-1 * var(--drawer-width));
                width: var(--drawer-width);
                box-shadow: none;
                /* A shut drawer must never swallow a tap meant for the page
                   beneath it, whatever width it ends up with. */
                pointer-events: none;
                transition: left var(--transition-speed) var(--ease-premium), width var(--transition-speed) var(--ease-premium), box-shadow var(--transition-speed) var(--ease-premium);
            }
            .sidebar,
            .sidebar.active,
            .sidebar.active.collapsed {
                /* 100dvh tracks the visible viewport as the phone's browser
                   bars collapse, so the drawer's footer is never pushed below
                   the screen edge where it cannot be tapped. */
                height: 100vh;
                height: 100dvh;
                min-height: 0;
            }
            .sidebar.active,
            .sidebar.active.collapsed {
                left: 0;
                box-shadow: var(--shadow-lg);
                pointer-events: auto;
            }
            .sidebar > .position-sticky {
                min-height: 100vh;
                min-height: 100dvh;
                max-height: 100vh;
                max-height: 100dvh;
                /* Lift Logout above the phone's bottom dock, browser bar and
                   home indicator on every screen — including Profile, which
                   has no dock of its own. */
                padding-bottom: calc(96px + env(safe-area-inset-bottom, 0px));
            }
            /* Install/offline notices float above everything and used to cover
               the drawer's Logout. They return as soon as the drawer closes. */
            body.sidebar-open .pwa-notice-stack {
                display: none;
            }
            .sidebar.collapsed .nav-text,
            .sidebar.collapsed .sidebar-header-text,
            .sidebar.active.collapsed .nav-text {
                display: inline;
                opacity: 1;
                visibility: visible;
                width: auto;
            }
            .sidebar.collapsed a,
            .sidebar.active.collapsed a {
                justify-content: flex-start;
                margin: 4px 12px;
            }
            .sidebar .brand-title { font-size: 1.05rem; }
            .sidebar .brand-subtitle { font-size: 0.78rem; }
            .sidebar-nav .nav-link { font-size: 0.95rem; }
            .sidebar-toggle {
                display: none;
            }
            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 12px;
                /* Landscape notches sit on the left/right inset, portrait ones
                   on top/bottom. Using max() keeps the normal 12px gutter when
                   the inset is zero and clears the cut-out when it is not. */
                padding-left: max(12px, env(safe-area-inset-left, 0px));
                padding-right: max(12px, env(safe-area-inset-right, 0px));
            }

            .container-fluid {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
                padding-bottom: calc(1rem + env(safe-area-inset-bottom));
            }

            /* Thumb-sized controls: 44px rows, and buttons never smaller than
               40px, so nothing has to be aimed at on a phone. */
            .form-control,
            .form-select,
            .input-group-text,
            .dropdown-item,
            .nav-link {
                min-height: 44px;
            }

            .btn:not(.btn-close):not(.btn-link) {
                min-height: 40px;
            }

            .card {
                border-radius: 14px;
            }

            .card-header,
            .card-body,
            .card-footer {
                padding-left: 1rem !important;
                padding-right: 1rem !important;
            }

            .btn-group {
                flex-wrap: wrap;
                gap: 0.5rem;
            }

            .modal-dialog {
                margin: 1rem;
            }

            .table {
                min-width: 640px;
                font-size: 0.9rem;
            }

            .form-control,
            .form-select,
            .input-group-text {
                font-size: 0.95rem;
            }

            .mobile-topbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                margin: -12px -12px 12px -12px;
            }
            .desktop-header {
                display: none !important;
            }
            .main-content .h2 {
                font-size: 1.25rem;
            }

            .premium-kpi {
                margin-bottom: 1rem;
            }

            /* Optimize for touch */
            .btn {
                min-height: 44px;
            }

            .sidebar a {
                padding: 16px 20px;
            }
        }

        /* Tablet Portrait */
        @media (min-width: 769px) and (max-width: 1024px) {
            .sidebar {
                width: 240px;
            }
            
            .main-content {
                margin-left: 240px;
                width: calc(100% - 240px);
            }

            /* The header now carries search and notifications too. On a
               portrait tablet the identity block keeps its avatar but drops
               the name/role text so the controls never collide. The !important
               is required: Bootstrap's .d-flex rule sets display:flex
               !important, which otherwise wins over this media query. */
            .desktop-header .user-profile-badge > .d-flex.flex-column {
                display: none !important;
            }
            .desktop-header .user-profile-badge {
                flex: 0 0 auto;
                padding: 0.35rem 0.55rem;
            }
            .desktop-header .dashboard-header-actions {
                gap: 0.65rem !important;
            }

            .premium-kpi {
                font-size: 0.95rem;
            }
        }

        /* Large Desktop */
        @media (min-width: 1920px) {
            .container-fluid {
                max-width: 1800px;
                margin: 0 auto;
            }

            .sidebar {
                width: 300px;
            }

            .main-content {
                margin-left: 300px;
                width: calc(100% - 300px);
            }
        }

        /* Mobile: ledger tables stack into cards. This block lost its opening
           rule in an earlier edit, which left a stray "}-mobile td" selector
           and pushed the card rules to every screen width. */
        @media (max-width: 768px) {
            .table-premium-mobile {
                border: 0;
                min-width: 0;
            }
            .table-premium-mobile thead {
                display: none;
            }
            .table-premium-mobile tbody,
            .table-premium-mobile tr,
            .table-premium-mobile td {
                display: block;
                width: 100%;
            }

            .table-premium-mobile tr {
                background: #fff;
                border: 1px solid var(--brand-tint-100);
                border-radius: 12px;
                margin-bottom: 10px;
                padding: 6px 0;
                box-shadow: 0 6px 18px rgba(42, 56, 119, 0.06);
            }

            .table-premium-mobile td {
                border: 0 !important;
                padding: 8px 12px !important;
                text-align: left !important;
            }

            .table-premium-mobile td::before {
                content: attr(data-label);
                display: block;
                font-size: 0.72rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: #6a7396;
                margin-bottom: 2px;
            }

            .table-premium-mobile td[data-label="Actions"]::before {
                margin-bottom: 8px;
            }
        }

        @media (min-width: 769px) and (max-width: 1024px) {
            .main-content {
                padding: 16px;
            }
            .main-content .h2 {
                font-size: 1.5rem;
            }
        }

        /* ═══════════════════════════════════════════════════════════════
           SMOOTH DELIVERY LAYER
           Motion and scrolling only — no layout, wording or behaviour is
           changed here, so every screen keeps its present content.
           ═══════════════════════════════════════════════════════════════ */

        html {
            scroll-behavior: smooth;
        }

        /* Theme changes are applied in the same frame as the select change.
           The old cross-fade forced a 0.32s transition on every element for
           380ms, which made switching mode feel like a delayed page reload. */

        /* The new screen is delivered by the browser's cross-document view
           transition below. There is deliberately no opacity entrance
           animation on .main-content: it made every dark-mode reload start
           from a blank page and fade in over ~0.4s, which read as a delay.
           The shell also has no transform here, so fixed controls (like the
           officer's quick-add FAB) stay pinned to the viewport. */
        .main-content {
            transition: margin-left var(--transition-speed) var(--ease-premium),
                        width var(--transition-speed) var(--ease-premium);
        }

        /* Wide tables scroll like a native pane: momentum and a thin bar. */
        .table-responsive,
        .report-table-scroll {
            -webkit-overflow-scrolling: touch;
            /* Scroll chaining stays enabled on purpose — do not put
               "contain" back. Bootstrap's .table-responsive only sets
               overflow-x, which quietly makes the pane a scroll container on
               both axes. A tall ledger fills most of the screen, so the
               wheel lands on that pane instead of the page; with containment
               set on either axis Chrome kept the gesture inside it and the
               page never moved — the list looked frozen under the mouse.
               The page cannot slide sideways anyway (body is overflow-x
               hidden), so nothing is lost by letting the gesture chain. */
            overscroll-behavior: auto;
            scrollbar-width: thin;
            touch-action: pan-x pan-y;
        }


        .table-responsive::-webkit-scrollbar,
        .report-table-scroll::-webkit-scrollbar {
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-thumb,
        .report-table-scroll::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.5);
            border-radius: 99px;
        }

        /* State changes ease instead of snapping. */
        .table tbody tr {
            transition: background-color 0.24s var(--ease-premium),
                        box-shadow 0.24s var(--ease-premium),
                        transform 0.24s var(--ease-premium);
        }

        .badge,
        .form-control,
        .form-select,
        .input-group-text,
        .dropdown-item,
        .nav-link {
            transition: background-color 0.24s var(--ease-premium),
                        color 0.24s var(--ease-premium),
                        border-color 0.24s var(--ease-premium),
                        box-shadow 0.24s var(--ease-premium),
                        transform 0.24s var(--ease-premium);
        }

        /* The dialog itself is already animated by the premium modal rules
           above; the backdrop is left alone on purpose — Bootstrap waits for
           the backdrop before it opens the dialog, so a fading backdrop would
           delay every dialog by its own duration. */

        /* Taps register instantly and quietly instead of flashing the
           browser's default highlight over a pressed row or button. */
        .btn,
        .table tbody tr,
        .dropdown-item {
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }

        /* A modal taller than the screen scrolls inside its own box, and that
           scrollbar eats ~15px on the right — which pushed the whole dialog
           off-centre (bigger gap on the right than on the left). Reserving the
           gutter on both edges keeps dialogs optically centred, whether or not
           they need to scroll. */
        .modal {
            scrollbar-gutter: stable both-edges;
        }

        /* Readers who ask for less motion get the same screens, instantly. */
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .modal.fade .modal-dialog { transition: none !important; transform: none; }
        }

        /* ═══════════════════════════════════════════════════════════════
           PREMIUM ULTRA-SMOOTH & RESPONSIVE SWEETALERT2 STYLING
           ═══════════════════════════════════════════════════════════════ */

        /* Smooth Backdrop.
           The blur is painted on a full-screen fixed layer, so only devices
           that can afford it get it — and it is never animated: the tint
           fades, the blur simply applies. Animating a backdrop-filter is what
           made the overlay stutter on phones. */
        .swal2-container {
            z-index: 999999 !important;
            padding: 1rem !important;
            transition: background-color 0.24s var(--ease-premium) !important;
            -webkit-tap-highlight-color: transparent;
        }
        .swal2-container.swal2-backdrop-show {
            background: rgba(15, 23, 42, 0.45) !important;
        }
        @media (min-width: 768px) and (hover: hover) {
            .swal2-container.swal2-backdrop-show {
                backdrop-filter: blur(6px) saturate(120%);
                -webkit-backdrop-filter: blur(6px) saturate(120%);
            }
        }
        :root[data-theme="dark"] .swal2-container.swal2-backdrop-show {
            background: rgba(0, 0, 0, 0.65) !important;
        }
        /* Toasts reuse the backdrop-show class, but they are notifications,
           not modal dialogs: without this the tint and blur were painted as a
           dark strip behind the toast card. */
        body.swal2-toast-shown .swal2-container {
            background: transparent !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
        }

        /* The dialog and toast animations themselves live further down, in
           "DIALOG DELIVERY", so each keyframe is declared exactly once. */
        .swal2-popup:not(.swal2-toast).swal2-show {
            animation: swal2SmoothIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
            will-change: transform, opacity;
        }
        .swal2-popup:not(.swal2-toast).swal2-hide {
            animation: swal2SmoothOut 0.22s cubic-bezier(0.4, 0, 1, 1) forwards !important;
            will-change: transform, opacity;
        }

        /* Modern Glass Card */
        .swal2-popup:not(.swal2-toast) {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            background: #ffffff !important;
            color: #0f172a !important;
            border-radius: 22px !important;
            padding: 2rem 2rem 1.6rem !important;
            box-shadow: 0 25px 60px -15px rgba(15, 23, 42, 0.22),
                        0 0 0 1px rgba(15, 23, 42, 0.05) !important;
            border: 1px solid rgba(226, 232, 240, 0.8) !important;
            max-width: 480px !important;
            width: 100% !important;
        }

        :root[data-theme="dark"] .swal2-popup:not(.swal2-toast) {
            background: #1e293b !important;
            color: #f8fafc !important;
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.65),
                        0 0 0 1px rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
        }

        /* Typography */
        .swal2-title {
            font-weight: 700 !important;
            font-size: 1.35rem !important;
            line-height: 1.3 !important;
            letter-spacing: -0.02em !important;
            color: inherit !important;
            padding: 0.6rem 0 0 0 !important;
        }

        .swal2-html-container {
            font-size: 0.95rem !important;
            color: #475569 !important;
            line-height: 1.55 !important;
            margin: 0.85rem 0 1.25rem !important;
        }
        :root[data-theme="dark"] .swal2-html-container {
            color: #cbd5e1 !important;
        }

        /* Refined Icons with soft pulsing rings */
        .swal2-icon {
            margin: 0.5rem auto 0.6rem !important;
            border-width: 2.5px !important;
            transform: scale(0.96);
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
        }
        .swal2-popup:hover .swal2-icon {
            transform: scale(1.04);
        }
        /* A tap leaves the hover state stuck on touch screens. */
        @media (hover: none) {
            .swal2-popup:hover .swal2-icon {
                transform: scale(0.96);
            }
        }

        /* Success Icon */
        .swal2-icon.swal2-success {
            border-color: #10b981 !important;
            color: #10b981 !important;
        }
        .swal2-icon.swal2-success [class^='swal2-success-line'] {
            background-color: #10b981 !important;
        }
        .swal2-icon.swal2-success .swal2-success-ring {
            border-color: rgba(16, 185, 129, 0.25) !important;
        }

        /* Warning Icon */
        .swal2-icon.swal2-warning {
            border-color: #eab308 !important;
            color: #eab308 !important;
        }

        /* Error Icon */
        .swal2-icon.swal2-error {
            border-color: #ef4444 !important;
            color: #ef4444 !important;
        }
        .swal2-icon.swal2-error [class^='swal2-x-mark-line'] {
            background-color: #ef4444 !important;
        }

        /* Info Icon */
        .swal2-icon.swal2-info {
            border-color: var(--brand-500) !important;
            color: var(--brand-500) !important;
        }

        /* Buttons & Actions */
        .swal2-actions {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 12px !important;
            margin: 1.25rem 0 0 0 !important;
            width: 100% !important;
        }

        .swal2-styled {
            border-radius: 14px !important;
            padding: 0.7rem 1.5rem !important;
            font-weight: 600 !important;
            font-size: 0.92rem !important;
            letter-spacing: 0.01em !important;
            line-height: 1.2 !important;
            transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1),
                        box-shadow 0.18s cubic-bezier(0.16, 1, 0.3, 1),
                        background-color 0.18s ease,
                        filter 0.18s ease !important;
            border: none !important;
            box-shadow: none !important;
            min-height: 44px !important;
            /* No !important here: SweetAlert hides the buttons a dialog does not
               use with an inline display:none, and an !important rule would
               force every Confirm/Deny/Cancel button back on screen. */
            display: inline-flex;
            align-items: center !important;
            justify-content: center !important;
            /* Drops the tap delay and the grey flash on touch screens. */
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }
        .swal2-styled:hover {
            transform: translateY(-1.5px) !important;
        }
        .swal2-styled:active {
            transform: scale(0.97) !important;
        }
        .swal2-styled:focus {
            box-shadow: 0 0 0 3px rgba(var(--brand-500-rgb), 0.35) !important;
        }
        /* The ring is for keyboards, not for the finger that just tapped. */
        .swal2-styled:focus:not(:focus-visible) {
            box-shadow: none !important;
        }
        @media (hover: none) {
            .swal2-styled:hover {
                transform: none !important;
            }
        }

        /* SweetAlert buttons draw their own colour-matched focus ring with
           box-shadow below; the global blue outline would fight the danger
           palette. */
        .swal2-container .swal2-styled:focus-visible {
            outline: none !important;
        }

        /* Confirm button — soft inner highlight keeps it from looking flat. */
        .swal2-styled.swal2-confirm {
            background: linear-gradient(135deg, var(--brand-500) 0%, var(--brand-600) 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 14px rgba(var(--brand-rgb), 0.32),
                        inset 0 1px 0 rgba(255, 255, 255, 0.18) !important;
        }
        .swal2-styled.swal2-confirm:hover {
            box-shadow: 0 6px 20px rgba(var(--brand-rgb), 0.44),
                        inset 0 1px 0 rgba(255, 255, 255, 0.22) !important;
        }
        .swal2-styled.swal2-confirm:focus-visible {
            box-shadow: 0 0 0 3px rgba(var(--brand-500-rgb), 0.35),
                        0 4px 14px rgba(var(--brand-rgb), 0.32) !important;
        }

        /* Dangerous confirmations (deleting a ticket, a user, a record) use
           the one shared red. AppDanger() adds this class automatically, and
           the Swal.fire wrapper also adds it to any warning that offers
           Cancel, so a destructive question cannot drift back to blue. */
        .swal2-popup:not(.swal2-toast).swal-danger {
            position: relative;
            border-color: rgba(220, 38, 38, 0.26) !important;
            background-image: linear-gradient(180deg, rgba(220, 38, 38, 0.055) 0%, rgba(220, 38, 38, 0) 132px) !important;
            box-shadow: 0 25px 60px -15px rgba(15, 23, 42, 0.24),
                        0 0 0 1px rgba(220, 38, 38, 0.10) !important;
        }
        /* A single red hairline across the top: visible at a glance, gone
           before it competes with the icon. */
        .swal2-popup.swal-danger::before {
            content: '';
            position: absolute;
            inset: 0 0 auto 0;
            height: 4px;
            border-radius: 22px 22px 0 0;
            background: linear-gradient(90deg, #ef4444 0%, #dc2626 55%, #b91c1c 100%);
            pointer-events: none;
        }
        .swal2-popup.swal-danger .swal2-icon.swal2-warning {
            border-color: var(--danger-600) !important;
            color: var(--danger-600) !important;
            animation: swal2ContentIn 0.28s var(--ease-premium) both,
                       swalDangerPulse 2.6s ease-out 0.5s infinite;
        }
        @keyframes swalDangerPulse {
            0%   { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.22); }
            70%  { box-shadow: 0 0 0 14px rgba(220, 38, 38, 0); }
            100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
        }
        .swal2-popup.swal-danger .swal2-title {
            color: var(--danger-700) !important;
        }
        /* Consequence pill under the message (e.g. "This action cannot be
           undone."), so the warning reads as a deliberate red flag. */
        .swal-danger-note {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            padding: 6px 12px;
            border-radius: 999px;
            background: var(--danger-tint);
            color: var(--danger-700);
            font-size: 0.82rem;
            font-weight: 600;
            line-height: 1.3;
        }
        .swal2-popup.swal-danger .swal2-styled.swal2-confirm,
        .swal2-popup.swal-danger .swal2-styled.swal2-deny {
            background: linear-gradient(135deg, var(--danger-600) 0%, var(--danger-700) 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 14px rgba(var(--danger-rgb), 0.35),
                        inset 0 1px 0 rgba(255, 255, 255, 0.2) !important;
        }
        .swal2-popup.swal-danger .swal2-styled.swal2-confirm:hover,
        .swal2-popup.swal-danger .swal2-styled.swal2-deny:hover {
            background: linear-gradient(135deg, var(--danger-700) 0%, var(--danger-800) 100%) !important;
            box-shadow: 0 6px 20px rgba(var(--danger-rgb), 0.46),
                        inset 0 1px 0 rgba(255, 255, 255, 0.2) !important;
        }
        .swal2-popup.swal-danger .swal2-styled.swal2-confirm:focus-visible,
        .swal2-popup.swal-danger .swal2-styled.swal2-deny:focus-visible {
            box-shadow: 0 0 0 3px rgba(var(--danger-rgb), 0.32),
                        0 4px 14px rgba(var(--danger-rgb), 0.35) !important;
        }
        .swal2-popup.swal-danger .swal2-styled.swal2-confirm:active,
        .swal2-popup.swal-danger .swal2-styled.swal2-deny:active {
            background: linear-gradient(135deg, var(--danger-800) 0%, #7f1d1d 100%) !important;
            box-shadow: 0 2px 8px rgba(var(--danger-rgb), 0.32) !important;
        }
        /* The safe answer stays neutral: two red buttons would blur which
           one actually destroys something. */
        .swal2-popup.swal-danger .swal2-styled.swal2-cancel {
            border-color: #e2e8f0 !important;
        }
        :root[data-theme="dark"] .swal2-popup:not(.swal2-toast).swal-danger {
            border-color: rgba(248, 113, 113, 0.30) !important;
            background-image: linear-gradient(180deg, rgba(248, 113, 113, 0.10) 0%, rgba(248, 113, 113, 0) 132px) !important;
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.65),
                        0 0 0 1px rgba(248, 113, 113, 0.16) !important;
        }
        :root[data-theme="dark"] .swal2-popup.swal-danger .swal2-title {
            color: #fca5a5 !important;
        }
        :root[data-theme="dark"] .swal2-popup.swal-danger .swal2-icon.swal2-warning {
            border-color: #f87171 !important;
            color: #f87171 !important;
        }
        :root[data-theme="dark"] .swal2-popup.swal-danger .swal2-styled.swal2-cancel {
            border-color: rgba(255, 255, 255, 0.12) !important;
        }
        :root[data-theme="dark"] .swal-danger-note {
            background: rgba(239, 68, 68, 0.14);
            color: #fca5a5;
        }

        /* Cancel button */
        .swal2-styled.swal2-cancel {
            background: #f1f5f9 !important;
            color: var(--cancel-600) !important;
            border: 1px solid #cbd5e1 !important;
        }
        .swal2-styled.swal2-cancel:hover {
            background: #e2e8f0 !important;
            color: #1e293b !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06) !important;
        }
        .swal2-styled.swal2-cancel:focus-visible {
            box-shadow: 0 0 0 3px rgba(100, 116, 139, 0.28) !important;
        }
        :root[data-theme="dark"] .swal2-styled.swal2-cancel {
            background: #334155 !important;
            color: #e2e8f0 !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
        }
        :root[data-theme="dark"] .swal2-styled.swal2-cancel:hover {
            background: #475569 !important;
            color: #ffffff !important;
        }
        :root[data-theme="dark"] .swal2-styled.swal2-cancel:focus-visible {
            box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.35) !important;
        }

        /* ── TOAST NOTIFICATIONS (SMOOTH SLIDE & GLOW) ── */
        @keyframes toastSlideIn {
            0% {
                opacity: 0;
                transform: translateX(45px) scale(0.92);
            }
            100% {
                opacity: 1;
                transform: translateX(0) scale(1);
            }
        }
        @keyframes toastSlideOut {
            0% {
                opacity: 1;
                transform: translateX(0) scale(1);
            }
            100% {
                opacity: 0;
                transform: translateX(45px) scale(0.92);
            }
        }

        .swal2-popup.swal2-toast {
            border-radius: 16px !important;
            padding: 0.8rem 1.15rem !important;
            background: rgba(255, 255, 255, 0.95) !important;
            color: #0f172a !important;
            box-shadow: 0 16px 36px -6px rgba(15, 23, 42, 0.16),
                        0 0 0 1px rgba(0, 0, 0, 0.05) !important;
            backdrop-filter: blur(14px) !important;
            -webkit-backdrop-filter: blur(14px) !important;
            border: 1px solid rgba(226, 232, 240, 0.85) !important;
            font-family: 'Inter', sans-serif !important;
            overflow: hidden !important;
        }
        .swal2-popup.swal2-toast.swal2-show {
            animation: toastSlideIn 0.32s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
        }
        .swal2-popup.swal2-toast.swal2-hide {
            animation: toastSlideOut 0.24s cubic-bezier(0.4, 0, 1, 1) forwards !important;
        }

        :root[data-theme="dark"] .swal2-popup.swal2-toast {
            background: rgba(30, 41, 59, 0.94) !important;
            color: #f8fafc !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
            box-shadow: 0 16px 36px -6px rgba(0, 0, 0, 0.55),
                        0 0 0 1px rgba(255, 255, 255, 0.08) !important;
        }

        .swal2-popup.swal2-toast .swal2-title {
            font-size: 0.92rem !important;
            font-weight: 600 !important;
            padding: 0 !important;
            margin: 0 !important;
            color: inherit !important;
            letter-spacing: -0.01em !important;
        }

        .swal2-popup.swal2-toast .swal2-icon {
            margin: 0 10px 0 0 !important;
            width: 26px !important;
            height: 26px !important;
            border-width: 2px !important;
        }

        .swal2-popup.swal2-toast .swal2-timer-progress-bar {
            background: linear-gradient(90deg, var(--brand-500) 0%, #10b981 100%) !important;
            height: 3px !important;
            border-radius: 0 0 16px 16px !important;
        }

        /* ── RESPONSIVE ADAPTATIONS (MOBILE DEVICES) ── */
        @media (max-width: 576px) {
            .swal2-container {
                padding: 12px !important;
            }
            .swal2-popup:not(.swal2-toast) {
                width: 100% !important;
                max-width: calc(100vw - 24px) !important;
                margin: auto !important;
                padding: 1.4rem 1.15rem 1.25rem !important;
                border-radius: 18px !important;
            }
            .swal2-title {
                font-size: 1.2rem !important;
            }
            .swal2-html-container {
                font-size: 0.88rem !important;
                margin: 0.6rem 0 1rem !important;
            }
            .swal2-icon {
                transform: scale(0.85);
                margin: 0.25rem auto 0.4rem !important;
            }
            .swal2-actions {
                flex-direction: column !important;
                gap: 8px !important;
                margin-top: 1rem !important;
                width: 100% !important;
            }
            /* Stacked buttons read as a sheet: safe choice first, the
               destructive answer last and easiest to reach with a thumb. */
            .swal2-styled.swal2-cancel {
                order: 1;
            }
            .swal2-styled.swal2-confirm,
            .swal2-styled.swal2-deny {
                order: 2;
            }
            .swal2-styled {
                width: 100% !important;
                margin: 0 !important;
                padding: 0.72rem 1rem !important;
                font-size: 0.94rem !important;
                min-height: 46px !important;
                border-radius: 13px !important;
            }
            .swal-danger-note {
                margin-top: 8px;
                padding: 5px 10px;
                font-size: 0.78rem;
            }
            .swal2-popup.swal-danger::before {
                border-radius: 18px 18px 0 0;
            }
            /* Toast positioning on mobile */
            .swal2-container.swal2-top-end,
            .swal2-container.swal2-top {
                padding: 10px !important;
            }
            /* Width follows the toast container instead of the whole
               viewport: the grid column is narrower than 100vw, so a fixed
               width made the card run off the right edge and clip its text. */
            .swal2-popup.swal2-toast {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                margin: 0 !important;
                border-radius: 14px !important;
            }
        }

        /* ── DIALOG DELIVERY: SMALL-SCREEN FIT AND CHEAPER MOTION ─────
           Dialogs keep every word and button; only the way they arrive and
           the way they fit a small screen are tuned here. */

        /* A tall dialog must never run off a short screen: it scrolls inside
           itself instead (landscape phones, error lists, long confirms). */
        .swal2-popup:not(.swal2-toast) {
            max-height: calc(100dvh - 2rem);
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
        }
        .swal2-popup:not(.swal2-toast)::-webkit-scrollbar {
            width: 8px;
        }
        .swal2-popup:not(.swal2-toast)::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.45);
            border-radius: 99px;
        }

        /* Desktop: a short, soft spring. Only opacity and transform are
           animated — a blur layer here is what made the card stutter.
           (These are the only swal2Smooth* keyframes in the file; the same
           declarations used to be repeated, so the later copy silently won.) */
        @keyframes swal2SmoothIn {
            0%   { opacity: 0; transform: scale(0.94) translateY(12px); }
            70%  { opacity: 1; transform: scale(1.012) translateY(-1px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }
        @keyframes swal2SmoothOut {
            0%   { opacity: 1; transform: scale(1) translateY(0); }
            100% { opacity: 0; transform: scale(0.96) translateY(6px); }
        }

        /* Phones: the dialog rises from the bottom edge instead of scaling
           from nowhere, which reads as a sheet and matches the swipe-down
           habit of the rest of the mobile screens. */
        @keyframes swal2SheetIn {
            0%   { opacity: 0; transform: translateY(26px) scale(0.985); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes swal2SheetOut {
            0%   { opacity: 1; transform: translateY(0) scale(1); }
            100% { opacity: 0; transform: translateY(18px) scale(0.99); }
        }

        /* Body and actions settle a beat after the card lands — a short beat,
           so the dialog never feels like it is still loading. */
        @keyframes swal2ContentIn {
            from { opacity: 0; transform: translateY(6px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .swal2-show .swal2-title,
        .swal2-show .swal2-html-container {
            animation: swal2ContentIn 0.22s 0.02s var(--ease-premium) both;
        }
        .swal2-show .swal2-actions {
            animation: swal2ContentIn 0.24s 0.05s var(--ease-premium) both;
        }
        .swal2-show .swal2-icon {
            animation: swal2ContentIn 0.28s var(--ease-premium) both;
        }

        @media (max-width: 576px) {
            .swal2-popup:not(.swal2-toast).swal2-show {
                animation-name: swal2SheetIn !important;
                animation-duration: 0.26s !important;
            }
            .swal2-popup:not(.swal2-toast).swal2-hide {
                animation-name: swal2SheetOut !important;
                animation-duration: 0.18s !important;
            }
        }

        /* Close button eases instead of popping. */
        .swal2-close {
            transition: transform 0.2s var(--ease-premium), color 0.2s ease, opacity 0.2s ease !important;
        }
        .swal2-close:hover {
            transform: scale(1.12) rotate(90deg);
        }

        /* Toasts keep a comfortable gap and never exceed the screen. */
        .swal2-container.swal2-top-end,
        .swal2-container.swal2-top {
            gap: 0.5rem;
        }
        .swal2-popup.swal2-toast {
            max-width: min(420px, calc(100vw - 1.5rem));
        }
        @media (max-width: 576px) {
            /* SweetAlert caps the toast container at 360px and pins it to the
               right, which left a wide strip on the left and none on the
               right. Full width with equal gutters reads as one band. */
            .swal2-container.swal2-top-end,
            .swal2-container.swal2-top {
                width: 100% !important;
                left: 0 !important;
                right: 0 !important;
                justify-content: center !important;
                /* Clear of the 69px sticky top bar, so a toast never hides
                   the menu button while it is on screen. */
                padding: calc(79px + env(safe-area-inset-top, 0px)) 12px 12px !important;
            }
            .swal2-popup:not(.swal2-toast) {
                max-height: calc(100dvh - 1.5rem);
                padding-bottom: calc(1.25rem + env(safe-area-inset-bottom, 0px)) !important;
            }
        }

        /* Very small phones: keep everything readable without crowding. */
        @media (max-width: 380px) {
            .swal2-popup:not(.swal2-toast) {
                padding: 1.2rem 0.95rem 1.1rem !important;
                border-radius: 18px !important;
            }
            .swal2-title {
                font-size: 1.08rem !important;
            }
            .swal2-html-container {
                font-size: 0.84rem !important;
            }
            .swal2-actions {
                gap: 8px !important;
            }
        }

        /* Landscape phones: the viewport is short, so dialogs hug the top and
           scale their icon down instead of being cut off. */
        @media (max-height: 520px) and (orientation: landscape) {
            .swal2-container {
                padding: 0.5rem !important;
                align-items: flex-start !important;
            }
            .swal2-popup:not(.swal2-toast) {
                max-height: calc(100dvh - 1rem);
                padding: 1rem 1.25rem !important;
                border-radius: 16px !important;
            }
            .swal2-icon {
                transform: scale(0.72);
                margin: 0.1rem auto 0.2rem !important;
            }
            .swal2-actions {
                flex-direction: row !important;
                margin-top: 0.9rem !important;
            }
            .swal2-styled {
                width: auto !important;
                flex: 1 1 0;
            }
        }

        /* No motion at all for readers who ask for it — dialogs still fit. */
        @media (prefers-reduced-motion: reduce) {
            .swal2-popup.swal2-show,
            .swal2-popup.swal2-hide,
            .swal2-popup.swal2-toast.swal2-show,
            .swal2-popup.swal2-toast.swal2-hide,
            .swal2-show .swal2-title,
            .swal2-show .swal2-html-container,
            .swal2-show .swal2-actions,
            .swal2-show .swal2-icon,
            .swal2-popup.swal-danger .swal2-icon.swal2-warning {
                animation: none !important;
            }
            .swal2-close:hover {
                transform: none;
            }
        }

        /* ═══════════════════════════════════════════════════════════════
           DESIGN CRAFT LAYER
           Alignment, scroll affordance and phone density for the screens
           that already exist. No markup, wording, route or figure is
           changed here — only how the same content is presented.
           ═══════════════════════════════════════════════════════════════ */

        /* ── 1. Digits that line up ─────────────────────────────────────
           Fines, counts, percentages and ticket numbers are read as
           columns. Proportional figures make those columns ragged, so a
           list of amounts looks unsettled and two totals are hard to
           compare. Tabular figures give every digit the same advance
           width, which stacks the decimal points and lets the eye scan a
           column of pesos in one pass. */
        .table,
        .table th,
        .table td,
        .report-table,
        .premium-kpi,
        .stat-counter-value,
        .nature-kpi-chip,
        .badge,
        .page-link,
        .btn-group .btn,
        [data-tabular] {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum" 1;
        }

        /* ── 2. A wide table says that it scrolls ───────────────────────
           A table wider than its card used to just stop at the card edge,
           which reads as missing columns rather than more to the right.
           Two soft shadows sit on the edges, and the local/scroll
           background-attachment pattern fades each one out as soon as
           that edge is reached. Pure CSS: no script, no extra markup. */
        .table-responsive,
        .report-table-scroll {
            background-image:
                linear-gradient(to right, var(--surface-card) 40%, rgba(255, 255, 255, 0)),
                linear-gradient(to left, var(--surface-card) 40%, rgba(255, 255, 255, 0)),
                radial-gradient(farthest-side at 0 50%, rgba(15, 23, 42, 0.18), rgba(15, 23, 42, 0)),
                radial-gradient(farthest-side at 100% 50%, rgba(15, 23, 42, 0.18), rgba(15, 23, 42, 0));
            background-position: 0 0, 100% 0, 0 0, 100% 0;
            background-repeat: no-repeat;
            background-size: 34px 100%, 34px 100%, 14px 100%, 14px 100%;
            background-attachment: local, local, scroll, scroll;
        }

        /* A printed report is white paper in every theme, so its tables fade
           to paper white rather than to the card token — otherwise a dark
           band would sit on the paper edges in dark mode. */
        .report-document-card .table-responsive,
        .report-document-card .report-table-scroll {
            background-image:
                linear-gradient(to right, #ffffff 40%, rgba(255, 255, 255, 0)),
                linear-gradient(to left, #ffffff 40%, rgba(255, 255, 255, 0)),
                radial-gradient(farthest-side at 0 50%, rgba(15, 23, 42, 0.18), rgba(15, 23, 42, 0)),
                radial-gradient(farthest-side at 100% 50%, rgba(15, 23, 42, 0.18), rgba(15, 23, 42, 0));
        }

        /* Headline cards hold the same height however their footer line
           wraps, in the same way the charts already share a row height. */
        .premium-kpi {
            height: 100%;
            /* Lets the figure below size itself against the card it sits in
               rather than against the window. */
            container-type: inline-size;
        }

        /* The peso total is the longest string a headline card holds. At a
           fixed 28px it overran the medallion, which flexbox then squashed
           into an oval instead of letting it shrink. The figure now scales
           with the card width, so it always fits with room to spare. */
        .premium-kpi h3 {
            font-size: clamp(1.05rem, 8.7cqi, 1.75rem);
            white-space: nowrap;
        }

        .premium-kpi .kpi-medallion {
            flex-shrink: 0;
        }

        .admin-analytics-inner .col-md-3 > a {
            display: block;
            height: 100%;
        }

        /* ── 3. Phones: the four headline numbers share one screen ──────
           The KPI row fell to one full-width card per row, so a phone user
           scrolled past four tall cards before reaching any chart. Two-up
           with a condensed scale keeps every word and figure, and puts the
           whole summary in the first screen. */
        @media (max-width: 575.98px) {
            /* Two columns, tighter gutters. */
            .admin-analytics-inner > .row:first-child {
                --bs-gutter-x: 0.75rem;
                --bs-gutter-y: 0.75rem;
            }

            .admin-analytics-inner > .row:first-child > .col-md-3 {
                flex: 0 0 50%;
                max-width: 50%;
            }

            .premium-kpi .card-body {
                padding: 0.8rem 0.85rem !important;
            }

            /* The figure is what the card is for: it keeps one line, scales
               with the phone, and the medallion shrinks to leave it room. */
            .premium-kpi h3 {
                font-size: clamp(1rem, 4.35vw, 1.42rem);
                line-height: 1.15;
                letter-spacing: -0.01em;
                white-space: nowrap;
            }

            .premium-kpi h6 {
                font-size: 0.64rem !important;
                letter-spacing: 0.03em !important;
                line-height: 1.25;
            }

            .premium-kpi > .card-body > div:first-child {
                margin-bottom: 0.65rem !important;
            }

            .premium-kpi .kpi-medallion {
                width: 28px !important;
                height: 28px !important;
                flex-shrink: 0;
            }

            .premium-kpi .kpi-medallion--rounded {
                border-radius: 8px !important;
            }

            .premium-kpi .kpi-emoji {
                font-size: 1.15rem !important;
            }

            .premium-kpi .mt-4 {
                margin-top: 0.6rem !important;
            }

            .premium-kpi .small,
            .premium-kpi .badge {
                font-size: 0.66rem !important;
                line-height: 1.3;
            }

            .premium-kpi .fw-bold[style*="0.95rem"] {
                font-size: 0.82rem !important;
            }
        }

        /* Tablets sat between the two layouts with four cramped cards: a
           700px screen put four headline figures in the space two need, and
           a 1000px screen still squeezed them to 142px each once the sidebar
           took its share. Two up holds until there is width for four. */
        @media (min-width: 576px) and (max-width: 1199.98px) {
            .admin-analytics-inner > .row:first-child > .col-md-3 {
                flex: 0 0 50%;
                max-width: 50%;
            }
        }

        /* On the narrowest phones the medallion is the first thing to go: the
           label and the figure both need the width more than the ornament
           does. Nothing is lost from the card's meaning. */
        @media (max-width: 359.98px) {
            .premium-kpi .kpi-medallion {
                display: none !important;
            }
        }

        /* ── 4. No ghost hover on a touch screen ────────────────────────
           A finger has no pointer to move away, so the lift stayed applied
           to whatever was tapped last and the card looked stuck in the air.
           Touch screens get the settled state; the press still registers
           through :active. */
        @media (hover: none) {
            .card:hover,
            .premium-kpi:hover,
            .user-profile-badge:hover,
            .btn:hover,
            .sidebar a:hover {
                transform: none !important;
            }

            .premium-kpi:hover i,
            .sidebar .nav-link:hover i {
                transform: none !important;
            }
        }

        /* ── 5. The phone bar steps forward as content passes under it ──
           At rest the top bar is flat; once the page is scrolling it gets
           the same soft elevation the desktop header has, so the heading
           the user is reading never merges into the content behind it. */
        .mobile-topbar {
            transition: box-shadow 0.25s var(--ease-premium),
                        background-color 0.25s var(--ease-premium);
        }

        .mobile-topbar.is-scrolled {
            box-shadow: 0 6px 22px rgba(15, 23, 42, 0.16);
        }

        /* In-page jumps land below the sticky phone bar instead of under
           it. */
        html {
            scroll-padding-top: 72px;
        }

        @media (max-width: 768px) {
            html {
                scroll-padding-top: 64px;
            }
        }

        /* ── PRINT: strip the app chrome ────────────────────────────────
           The print dialog has no preview, and the sidebar, topbar, theme
           picker and toasts used to be printed on top of the document. */
        @media print {
            .sidebar,
            .sidebar-toggle,
            .mobile-topbar,
            .desktop-header,
            .user-profile-badge,
            .theme-select,
            .swal2-container,
            .alert-dismissible .btn-close {
                display: none !important;
            }
            /* Reveal animations never finish in a print snapshot, which left
               the hero and cards at opacity 0 — a blank sheet on paper. */
            .premium-reveal,
            .premium-reveal * {
                opacity: 1 !important;
                transform: none !important;
                animation: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 0 !important;
            }
            body {
                background: #fff !important;
                color: #0f172a !important;
            }
            /* Keep coloured state badges and progress bars on paper. */
            .badge,
            .progress-bar {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .card {
                box-shadow: none !important;
            }
            /* The on-screen edge shadows are a "there is more to the right"
               hint; on paper they would print as a grey smear on the table
               border. */
            .table-responsive,
            .report-table-scroll {
                background-image: none !important;
            }
            .mobile-topbar.is-scrolled {
                box-shadow: none !important;
            }
        }

        /* ═══════════════════════════════════════════════════════════════
           NAVIGATION POLISH — presentation only.

           Static CSS, scoped to the shell's navigation controls. No scripts,
           requests, entrance animations or load-time layout work, so clicks
           and reloads stay instant. Theme tokens keep light/dark readable.
           ═══════════════════════════════════════════════════════════════ */

        /* Breadcrumb: explicit "ink" colour so the header label stays legible
           instead of relying on the muted token, which washed it out against
           the light header bar. Current page reads as a soft pill. */
        .dashboard-breadcrumb {
            font-size: 0.92rem;
            font-weight: 700;
        }
        .dashboard-breadcrumb,
        .dashboard-breadcrumb a {
            color: #0f172a !important; /* ink: slate-900 */
        }
        .dashboard-breadcrumb a {
            padding: 0.2rem 0.5rem;
            border-radius: 8px;
        }
        .dashboard-breadcrumb a:hover {
            color: #1d4ed8 !important; /* ink: blue-700 on hover */
            background: var(--surface-muted);
        }
        .dashboard-breadcrumb i.bi-chevron-right {
            font-size: 0.72rem;
            opacity: 0.55;
            color: #0f172a;
        }
        .dashboard-breadcrumb [aria-current="page"] {
            color: #0f172a !important; /* ink: slate-900 */
            background: var(--surface-muted);
            border: 1px solid var(--border-soft);
            border-radius: 8px;
            padding: 0.2rem 0.6rem;
        }
        /* Dark theme: ink becomes near-white so the breadcrumb stays visible. */
        [data-bs-theme="dark"] .dashboard-breadcrumb,
        [data-bs-theme="dark"] .dashboard-breadcrumb a,
        [data-bs-theme="dark"] .dashboard-breadcrumb [aria-current="page"] {
            color: #f1f5f9 !important; /* ink: slate-100 */
        }
        [data-bs-theme="dark"] .dashboard-breadcrumb i.bi-chevron-right {
            color: #f1f5f9;
        }

        /* Header icon buttons sit on their own soft chips. */
        .dashboard-notification,
        .mobile-header-icon {
            background: var(--surface-muted);
        }
        .dashboard-notification:hover,
        .mobile-header-icon:hover {
            border-color: var(--brand-tint-300);
            box-shadow: 0 4px 12px -3px rgba(var(--brand-rgb), 0.28);
        }
        /* The dark phone bar already uses --surface-muted; use the card surface
           for the chips so they still read as controls against it. */
        [data-bs-theme="dark"] .dashboard-notification,
        [data-bs-theme="dark"] .mobile-header-icon {
            background: var(--surface-card);
        }
        /* Keep the bell visibly active while its panel is open. */
        .notification-wrap > [aria-expanded="true"] {
            color: var(--brand-primary);
            background: var(--brand-tint-50);
            border-color: var(--brand-tint-300);
            box-shadow: 0 0 0 3px rgba(var(--brand-rgb), 0.12);
        }
        [data-bs-theme="dark"] .notification-wrap > [aria-expanded="true"] {
            color: var(--brand-tint-300);
            background: rgba(var(--brand-rgb), 0.18);
            border-color: var(--brand-tint-400);
        }
        .theme-select {
            font-variant-numeric: tabular-nums;
        }

        /* Profile badge: framed avatar and tighter name tracking. */
        .user-profile-badge {
            border-radius: 14px;
        }
        .user-profile-badge .avatar-circle {
            border: 2px solid rgba(var(--brand-rgb), 0.4);
            box-shadow: 0 0 0 3px rgba(var(--brand-rgb), 0.1);
        }
        .user-profile-badge > .d-flex.flex-column > .fw-bold {
            letter-spacing: -0.01em;
        }

        /* Phone bar title and controls. */
        .mobile-topbar .page-title {
            letter-spacing: -0.01em;
        }
        .mobile-topbar .mobile-header-icon {
            border-radius: 10px;
        }

        /* ── In-place navigation progress ──
           A hairline above the content, not a page-wide overlay. It never
           changes layout, so the shell and the table behind it stay put while
           the next screen is fetched. Only transform/opacity move. */
        .app-nav-progress {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 2000;
            width: 100%;
            height: 3px;
            background: var(--brand-primary);
            box-shadow: 0 0 10px rgba(var(--brand-rgb), 0.5);
            transform: scaleX(0);
            transform-origin: left center;
            opacity: 0;
            pointer-events: none;
            transition: transform 0.18s var(--ease-premium), opacity 0.2s ease;
        }
        .app-nav-progress.is-active {
            transform: scaleX(0.72);
            opacity: 1;
        }
        .app-nav-progress.is-done {
            transform: scaleX(1);
            opacity: 0;
        }
        @media (prefers-reduced-motion: reduce) {
            .app-nav-progress { transition: none; }
        }

        /* ── One coordinated transition for every in-place navigation ──
           The outgoing screen dims while the next one is fetched; the new
           screen is then revealed as ONE block. There is deliberately no
           staggered reveal here: two snapshots (or several per-card
           animations) overlapped and the heading, figures and report seal
           looked scattered. Only opacity moves, so fixed controls inside the
           content stay pinned to the viewport and no layout work happens. */
        #mainContent {
            transition: margin-left var(--transition-speed) var(--ease-premium),
                        width var(--transition-speed) var(--ease-premium);
        }
        /* Navigation never hides or dims the outgoing screen: the swap itself
           is the feedback, and the hairline already reports progress. */
        #mainContent.app-nav-animate {
            animation: appContentIn 200ms cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        @keyframes appContentIn {
            from { opacity: 0; }
            to   { opacity: 1; }
        }

        /* The clicked control acknowledges the tap while the next screen is
           prepared. Sidebar links and header buttons survive the swap, so the
           engine removes this class itself when the move finishes. */
        .sidebar-nav .nav-link.is-nav-source,
        [data-nav-href].is-nav-source {
            background: rgba(var(--brand-rgb), 0.3) !important;
            box-shadow: 0 0 0 3px rgba(var(--brand-rgb), 0.18) !important;
        }
        .btn.is-nav-source,
        .report-sec-print.is-nav-source {
            box-shadow: 0 0 0 3px rgba(var(--brand-rgb), 0.22), var(--shadow-sm) !important;
        }

        /* From the first in-place swap onward, a keyframe that would normally
           start when the new markup is inserted is already at its last frame.
           Infinite pulses keep running (their phase just shifts); it is only
           the finite entrances — the report period box, the count pops, the
           table "fresh" slide — that must not replay on every visit. */
        html.app-nav-settled #mainContent *,
        html.app-nav-settled #mainContent *::before,
        html.app-nav-settled #mainContent *::after {
            animation-delay: -10s !important;
        }

        @media (max-width: 768px) {
            #mainContent.app-nav-animate { animation-duration: 140ms; }
        }
        @media (prefers-reduced-motion: reduce) {
            #mainContent.app-nav-animate { animation: none !important; }
        }
    </style>
    <?php
        /* Navigation runs in place: the shell stays mounted, only the content
           block is replaced. Cross-document view transitions were deliberately
           not used — a cross-fade stacks two snapshots and makes headings and
           table cells appear in two places at once ("scattered pieces"). The
           engine swaps settled markup and reveals it with one short fade of
           the whole block, never a separate animation per piece. */
    ?>
    <!-- Enforcer bell + live payment/warning feed. Loaded after the shell's
         inline styles so the header component keeps its officer surface and
         survives in-place navigation with the rest of the shell. -->
    <link rel="stylesheet" href="<?= base_url('css/officer-notifications.css') ?>?v=<?= filemtime(FCPATH . 'css/officer-notifications.css') ?>">
    <!-- Facebook-style notification panel shared by both roles. Loaded after
         the older feed rules so this is the current panel surface. -->
    <link rel="stylesheet" href="<?= base_url('css/notification-panel.css') ?>?v=<?= filemtime(FCPATH . 'css/notification-panel.css') ?>">
    <!-- app:page-styles:start -->
    <?= $this->renderSection('styles') ?>
    <!-- app:page-styles:end -->
    <?php
        // SweetAlert takes concrete colors — it cannot read a CSS variable — so
        // the shared electric-blue accent is handed to JS here and read back
        // through window.__brand. Keep these in step with the brand tokens above.
        $brandJs = ['primary' => '#0066ff', 'accent' => '#0080ff'];
    ?>
    <script>window.__brand = <?= json_encode($brandJs) ?>;</script>
    <?php
        // `php spark serve` (PHP's built-in server) answers one request at a
        // time. Hand that fact to the navigation engine so it never queues
        // speculative prefetch requests in front of the page the user clicked
        // — on a serial server those background requests read as a slow reload.
        $serverSoftware = strtolower((string) ($_SERVER['SERVER_SOFTWARE'] ?? ''));
        $serialServer   = str_contains($serverSoftware, 'development server');
    ?>
    <script>window.__appSerialServer = <?= $serialServer ? 'true' : 'false' ?>;</script>
</head>
<body class="role-<?= esc($layoutRole) ?> <?= $isAdminDashboard ? 'dashboard-layout' : '' ?>">

<!-- Navigation progress: a hairline, not an overlay. No reflow on navigation. -->
<div class="app-nav-progress" id="appNavProgress" aria-hidden="true"></div>
<div class="visually-hidden" id="appNavAnnouncer" role="status" aria-live="polite" aria-atomic="true"></div>

<div class="d-flex">
    <?= $this->include('theme/sidebar') ?>
    <script>
        // Restore the rail state before the rest of the page paints. Applying
        // it from the end-of-body script made the sidebar visibly jump on
        // every navigation.
        (function () {
            try {
                if (localStorage.getItem('sidebarCollapsed') === 'true'
                    && !window.matchMedia('(max-width: 768px)').matches) {
                    document.querySelector('.sidebar')?.classList.add('collapsed');
                }
            } catch (e) {}
        })();
    </script>
    <div class="mobile-sidebar-backdrop"></div>

    <a class="skip-link" href="#mainContent">Skip to content</a>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <?php
            // One readable page label for the phone bar and the desktop breadcrumb.
            // The raw section title also carries a browser-tab role suffix, which
            // used to get cut off mid-word ("... -...") in the narrow phone bar.
            $pageTitleRaw = trim((string) $this->renderSection('title', true));
            $headerLabel  = app_nav_page_label($pageTitleRaw);
        ?>
        <div class="mobile-topbar">
            <button type="button" class="btn btn-outline-primary btn-sm" id="mobileMenuBtn" aria-label="Expand sidebar" aria-expanded="false" aria-controls="appSidebar">
                <i class="bi bi-list fs-5" aria-hidden="true"></i>
            </button>
            <h2 class="page-title" title="<?= esc($headerLabel, 'attr') ?>"><?= esc($headerLabel) ?></h2>
            <div class="d-flex align-items-center gap-2">
                <?php if ($layoutRole === 'admin'): ?>
                    <a class="mobile-header-icon mobile-search-shortcut" href="<?= base_url('lookup') ?>" aria-label="Search citations" title="Search citations">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </a>
                    <?= view('theme/notification_menu', [
                        'notificationId' => 'adminNotificationsMobile',
                        'triggerClass'   => 'mobile-header-icon',
                    ]) ?>
                <?php elseif ($layoutRole === 'enforcer'): ?>
                    <?= view('officer/partials/notification_menu', [
                        'notificationId' => 'officerNotificationsMobile',
                        'triggerClass'   => 'mobile-header-icon',
                    ]) ?>
                <?php endif; ?>
                <select class="form-select form-select-sm theme-select" id="themeSelectMobile" aria-label="Theme mode">
                    <option value="auto">Auto</option>
                    <option value="light">Light</option>
                    <option value="dark">Dark</option>
                </select>
            </div>
        </div>

        <header class="desktop-header <?= $isAdminDashboard ? 'dashboard-shell-header' : '' ?>">
            <?php if ($isAdminDashboard): ?>
                <nav class="dashboard-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= base_url('dashboard') ?>">Home</a>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    <span aria-current="page">Dashboard</span>
                </nav>
            <?php else: ?>
                <?php
                    // These pages used to render an empty <span> here, which left
                    // the desktop header blank. $headerLabel is computed once above
                    // and shared with the phone bar so both show the same clean label.

                    // Each role has its own landing page; "Home" must not send an
                    // enforcer or driver to the admin dashboard.
                    $headerHome = $layoutRole === 'enforcer'
                        ? base_url('officer/violations')
                        : ($layoutRole === 'driver' ? base_url('user/dashboard') : base_url('dashboard'));
                ?>
                <nav class="dashboard-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= $headerHome ?>">Home</a>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    <span aria-current="page"><?= $headerLabel ?></span>
                </nav>
            <?php endif; ?>
            <div class="dashboard-header-actions d-flex align-items-center gap-3">
                <?php if ($layoutRole === 'admin'): ?>
                    <a class="dashboard-notification" href="<?= base_url('lookup') ?>" aria-label="Search citations" title="Search citations">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </a>
                    <?= view('theme/notification_menu', [
                        'notificationId' => 'adminNotificationsDesktop',
                        'triggerClass'   => 'dashboard-notification',
                    ]) ?>
                <?php elseif ($layoutRole === 'enforcer'): ?>
                    <?= view('officer/partials/notification_menu', [
                        'notificationId' => 'officerNotificationsDesktop',
                        'triggerClass'   => 'dashboard-notification',
                    ]) ?>
                <?php endif; ?>
                <div class="btn-toolbar d-flex align-items-center gap-2">
                    <div class="position-relative">
                        <i class="bi bi-palette position-absolute start-0 top-50 translate-middle-y ms-2 text-muted" style="font-size: 0.8rem; pointer-events: none;"></i>
                        <select class="form-select form-select-sm theme-select ps-4" id="themeSelectDesktop" aria-label="Theme mode">
                            <option value="auto">Auto</option>
                            <option value="light">Light</option>
                            <option value="dark">Dark</option>
                        </select>
                    </div>
                </div>

                <div class="user-profile-badge">
                    <div class="avatar-circle overflow-hidden topbar-user-avatar">
                        <?php 
                            $topProfileImg = session()->get('profile_image');
                            $hasTopPhoto = !empty($topProfileImg) && is_file(FCPATH . 'uploads/profile/' . $topProfileImg);
                        ?>
                        <?php if ($hasTopPhoto): ?>
                            <img src="<?= base_url('uploads/profile/' . esc($topProfileImg)) ?>" alt="" class="topbar-avatar-img" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                            <span class="topbar-avatar-initials" style="display:none;"><?= strtoupper(substr($topDisplayName, 0, 1)) ?></span>
                        <?php else: ?>
                            <span class="topbar-avatar-initials"><?= strtoupper(substr($topDisplayName, 0, 1)) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-column">
                        <span class="fw-bold small text-dark" style="line-height: 1.2;"><?= esc($topDisplayName) ?></span>
                        <span class="text-muted" style="font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.05em;"><?= esc($layoutRole) ?></span>
                    </div>
                </div>
            </div>
        </header>

        <?= $this->renderSection('content') ?>
    </div>
</div>

<!-- Core Vendor Scripts -->
<script src="<?= base_url('vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<!-- Versioned by file timestamp: the URL changes whenever the helper does,
     so a phone's cached copy can never outlive a fix again. -->
<script src="<?= base_url('js/mobile-print.js') ?>?v=<?= filemtime(FCPATH . 'js/mobile-print.js') ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        /* ── SweetAlert design contract ─────────────────────────────────
           One red means "this destroys something" everywhere:
             #dc2626  destructive confirm (delete, decline, remove)
             #475569  the safe answer (cancel, keep, go back)
             .swal-danger  red icon, title, top hairline and confirm button

           AppDanger() is the mandatory entry point for destructive dialogs.
           The Swal.fire wrapper below also catches any warning dialog that
           offers a Cancel button, so a page that forgets the class still
           gets the same red instead of drifting back to brand blue. */
        const SWAL_DANGER_CLASS = 'swal-danger';
        const SWAL_DANGER_COLOR = '#dc2626';
        const SWAL_CANCEL_COLOR = '#475569';

        const hasClassToken = (value, token) =>
            String(value || '').split(/\s+/).includes(token);

        const withDangerClass = (customClass) => {
            const classes = (customClass && typeof customClass === 'object')
                ? Object.assign({}, customClass)
                : {};
            const tokens = String(classes.popup || '').split(/\s+/).filter(Boolean);
            if (!tokens.includes(SWAL_DANGER_CLASS)) tokens.push(SWAL_DANGER_CLASS);
            classes.popup = tokens.join(' ');
            return classes;
        };

        // A destructive question is a warning dialog with a Cancel button.
        // The two colors are written last, so no page can override them.
        const normalizeSwalOptions = (options) => {
            const config = Object.assign({}, options);
            const popupClass = config.customClass && typeof config.customClass === 'object'
                ? config.customClass.popup
                : '';
            const destructive = config.danger === true
                || hasClassToken(popupClass, SWAL_DANGER_CLASS)
                || (config.icon === 'warning'
                    && config.showCancelButton === true
                    && config.toast !== true);

            if (destructive) {
                config.customClass = withDangerClass(config.customClass);
                config.confirmButtonColor = SWAL_DANGER_COLOR;
                config.cancelButtonColor = SWAL_CANCEL_COLOR;
            } else if (config.showCancelButton === true && !config.cancelButtonColor) {
                config.cancelButtonColor = SWAL_CANCEL_COLOR;
            }

            delete config.danger;
            return config;
        };

        // Every dialog opens without the page jumping underneath it: SweetAlert
        // otherwise pads <body> to hide the scrollbar and the whole screen
        // shifts sideways for a frame. Options passed by a caller still win.
        const swalFire = Swal.fire;
        Swal.fire = function (...args) {
            if (args.length === 1 && args[0] && typeof args[0] === 'object') {
                args[0] = normalizeSwalOptions(Object.assign({ heightAuto: false }, args[0]));
            }
            // Keep the callee's own `this`: a Swal.mixin() class (the toast
            // helper) carries its defaults there, and binding to Swal would
            // turn every toast into a full dialog.
            return swalFire.apply(this, args);
        };

        // Pages that build their own toast (Swal.mixin) would otherwise miss
        // those defaults and re-introduce the body jump, so mixins get the
        // same treatment. A mixin's own options still win.
        const swalMixin = Swal.mixin;
        Swal.mixin = function (...args) {
            const mixin = swalMixin.apply(this, args);
            const mixinFire = mixin.fire;
            mixin.fire = function (...fireArgs) {
                if (fireArgs.length === 1 && fireArgs[0] && typeof fireArgs[0] === 'object') {
                    fireArgs[0] = normalizeSwalOptions(Object.assign({ heightAuto: false }, fireArgs[0]));
                }
                return mixinFire.apply(this, fireArgs);
            };
            return mixin;
        };

        // Global Enhanced Toast Mixin
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3200,
            timerProgressBar: true,
            heightAuto: false,
            showClass: { popup: 'swal2-show' },
            hideClass: { popup: 'swal2-hide' },
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
                // Also support touch devices smoothly
                toast.addEventListener('touchstart', Swal.stopTimer, { passive: true });
                toast.addEventListener('touchend', Swal.resumeTimer, { passive: true });
            }
        });

        // Make Toast globally accessible for any page/AJAX
        window.Toast = Toast;
        window.AppToast = Toast;

        // Unified Smooth Confirm Dialog Helper.
        // Aliases `confirmColor` / `cancelColor` are accepted for old callers;
        // destructive dialogs always resolve to the shared red. Pass
        // icon: 'question' for a non-destructive confirmation — a warning
        // with a Cancel button is treated as destructive by the wrapper.
        window.AppConfirm = function(options) {
            const opts = Object.assign({}, options);
            const danger = opts.danger === true
                || hasClassToken(opts.customClass && opts.customClass.popup, SWAL_DANGER_CLASS);
            const confirmColor = danger
                ? SWAL_DANGER_COLOR
                : (opts.confirmColor || (window.__brand && window.__brand.primary) || '#0066ff');
            const cancelColor = opts.cancelColor || opts.cancelButtonColor || SWAL_CANCEL_COLOR;

            const config = Object.assign(
                {
                    title: 'Are you sure?',
                    text: '',
                    html: undefined,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: '<i class="bi bi-check2 me-1"></i> Confirm',
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                    focusCancel: true
                },
                opts,
                {
                    // Enforced last: the aliases are converted and a page
                    // cannot accidentally bring back the blue confirm.
                    icon: danger ? 'warning' : (opts.icon || 'warning'),
                    confirmButtonColor: confirmColor,
                    cancelButtonColor: cancelColor,
                    customClass: danger ? withDangerClass(opts.customClass) : opts.customClass
                }
            );

            delete config.danger;
            delete config.confirmColor;
            delete config.cancelColor;
            return Swal.fire(config);
        };

        // Destructive dialogs have one spelling: AppDanger({ ... }).
        // It forces the red icon, title, top hairline and confirm button.
        window.AppDanger = function(options) {
            return window.AppConfirm(Object.assign({}, options, { danger: true }));
        };

        // Skip flash popups when in print mode
        const _isPrintMode = new URLSearchParams(window.location.search).get('print') === '1';

        <?php if (! $isAppFetch && session()->getFlashdata('success')): ?>
            if (!_isPrintMode) {
                Toast.fire({
                    icon: 'success',
                    title: <?= json_encode(session()->getFlashdata('success'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                });
            }
        <?php endif; ?>

        <?php if (! $isAppFetch && session()->getFlashdata('error')): ?>
            if (!_isPrintMode) {
                Toast.fire({
                    icon: 'error',
                    title: <?= json_encode(session()->getFlashdata('error'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                });
            }
        <?php endif; ?>

        <?php if (! $isAppFetch && session()->getFlashdata('errors')): ?>
            if (!_isPrintMode) {
                Swal.fire({
                    icon: 'error',
                    title: 'Please Check Your Input',
                    html: `
                        <div class="text-start p-2 rounded-3 bg-light border" style="max-height: 220px; overflow-y: auto;">
                            <ul class="mb-0 ps-3 text-danger small">
                                <?php foreach (session()->getFlashdata('errors') as $error): ?>
                                    <li class="py-1"><?= esc($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    `,
                    confirmButtonText: 'Understood',
                    confirmButtonColor: (window.__brand && window.__brand.primary) || '#0066ff'
                });
            }
        <?php endif; ?>
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const THEME_KEY = 'trafficThemePreference';
        const root = document.documentElement;
        // One painted frame with the shell frozen is enough; after that the
        // normal sidebar/collapse/hover transitions can run again. Fonts use
        // font-display: optional, so they can never reflow this first frame.
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                root.classList.remove('app-loading');
            });
        });
        const darkPreference = window.matchMedia('(prefers-color-scheme: dark)');
        const THEME_SELECTS = '.theme-select';
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let themeTransitionTimer = null;

        const startThemeTransition = () => {
            if (reducedMotion.matches) return;
            window.clearTimeout(themeTransitionTimer);
            // Keep the class on for a rapid second switch as well: updating the
            // theme while the colours are still mid-flight reverses smoothly
            // instead of snapping back to the previous palette.
            root.classList.add('theme-transition');
            // Establish the current colours as the start state before applyTheme
            // changes the attributes in the same task.
            void root.offsetWidth;
            themeTransitionTimer = window.setTimeout(function () {
                root.classList.remove('theme-transition');
                themeTransitionTimer = null;
            }, 300);
        };

        const getSavedTheme = () => {
            try {
                return localStorage.getItem(THEME_KEY) || 'auto';
            } catch (e) {
                return 'auto';
            }
        };

        // Every visible theme picker shows the mode that is actually painted.
        const syncThemeSelects = () => {
            const mode = getSavedTheme();
            document.querySelectorAll(THEME_SELECTS).forEach(function (select) {
                select.value = mode;
            });
        };

        const applyTheme = (theme, shouldPersist = false, shouldAnimate = false) => {
            const mode = (theme === 'light' || theme === 'dark') ? theme : 'auto';
            const nextDark = mode === 'auto' ? darkPreference.matches : mode === 'dark';
            const currentDark = root.getAttribute('data-bs-theme') === 'dark';
            if (shouldAnimate && nextDark !== currentDark) {
                startThemeTransition();
            }

            if (mode === 'auto') {
                root.removeAttribute('data-theme');
            } else {
                root.setAttribute('data-theme', mode);
            }

            // Bootstrap has its own theme hook, and the page styles use it for
            // dark surfaces. Nothing was setting it, so every
            // [data-bs-theme="dark"] rule was dead code and dark mode left
            // light cards and dark text behind.
            root.setAttribute('data-bs-theme', nextDark ? 'dark' : 'light');
            document.querySelectorAll(THEME_SELECTS).forEach(function (select) {
                select.value = mode;
            });
            if (shouldPersist) {
                try {
                    localStorage.setItem(THEME_KEY, mode);
                } catch (e) {}
            }
            window.dispatchEvent(new CustomEvent('themechange', { detail: { mode } }));
        };

        applyTheme(getSavedTheme());

        // The phone/desktop header is swapped on every in-place navigation,
        // so bind from the persistent body: a direct listener on the original
        // select dies with that element and the new picker silently stops
        // changing the theme.
        document.body.addEventListener('change', function (event) {
            const select = event.target.closest && event.target.closest('.theme-select');
            if (!select) return;
            applyTheme(select.value, true, true);
        });

        // app-nav re-runs initPage() after each swap; this keeps a freshly
        // inserted picker on the saved mode instead of resetting it to Auto.
        window.AppShell = window.AppShell || {};
        window.AppShell.syncThemeSelects = syncThemeSelects;
        window.AppShell.applyTheme = applyTheme;
        window.AppShell.toggleTheme = function () {
            applyTheme(root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark', true, true);
        };

        darkPreference.addEventListener('change', function() {
            if (getSavedTheme() === 'auto') applyTheme('auto', false, true);
        });

        const sidebar = document.querySelector('.sidebar');
        const toggle = document.querySelector('.sidebar-toggle');
        // The phone top bar is inside #mainContent, so the in-place navigation
        // engine replaces the button on every swap. Always resolve it fresh.
        const getMobileMenuBtn = () => document.getElementById('mobileMenuBtn');
        const backdrop = document.querySelector('.mobile-sidebar-backdrop');
        const isMobile = () => window.matchMedia('(max-width: 768px)').matches;
        
        if (toggle) {
            toggle.addEventListener('click', function() {
                sidebar.classList.toggle('collapsed');
                
                // Optional: Save state to localStorage
                const isCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
                toggle.setAttribute('aria-expanded', String(!isCollapsed));
                toggle.setAttribute('aria-label', isCollapsed ? 'Expand sidebar' : 'Collapse sidebar');
            });
        }

        // Restore state
        const savedState = localStorage.getItem('sidebarCollapsed');
        if (savedState === 'true' && !isMobile()) {
            sidebar.classList.add('collapsed');
        }
        if (toggle) {
            const isCollapsed = sidebar.classList.contains('collapsed');
            toggle.setAttribute('aria-expanded', String(!isCollapsed));
            toggle.setAttribute('aria-label', isCollapsed ? 'Expand sidebar' : 'Collapse sidebar');
        }

        const closeMobileSidebar = () => {
            sidebar.classList.remove('active');
            sidebar.classList.remove('collapsed');
            document.body.classList.remove('sidebar-open');
            const menuBtn = getMobileMenuBtn();
            if (menuBtn) {
                menuBtn.setAttribute('aria-expanded', 'false');
                menuBtn.setAttribute('aria-label', 'Expand sidebar');
            }
        };

        const openMobileSidebar = () => {
            // The drawer opens full width. It used to inherit the desktop rail
            // state, which left a phone with an 80px strip of unreadable icons.
            sidebar.classList.add('active');
            sidebar.classList.remove('collapsed');
            document.body.classList.add('sidebar-open');
            const menuBtn = getMobileMenuBtn();
            if (menuBtn) {
                menuBtn.setAttribute('aria-expanded', 'true');
                menuBtn.setAttribute('aria-label', 'Collapse sidebar');
            }
        };

        // Delegate from the persistent <body>: binding the button directly dies
        // the first time the navigation engine swaps the phone top bar out.
        document.body.addEventListener('click', function (event) {
            if (!event.target.closest || !event.target.closest('#mobileMenuBtn')) return;
            if (sidebar.classList.contains('active')) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        });

        backdrop?.addEventListener('click', closeMobileSidebar);

        // A phone navigation swaps only #mainContent, so the drawer and its
        // backdrop survive the click that opened the new screen. Without this
        // the new page sits behind a fixed overlay and every button looks dead
        // until the officer taps twice to dismiss it. Close on the tap itself
        // so the response is immediate, even while the fetch is in flight.
        // Delegated from body (not document/window): app-nav records and drops
        // document/window listeners registered by shell code on every swap.
        document.body.addEventListener('click', function (event) {
            if (!isMobile() || !sidebar.classList.contains('active')) return;
            if (!event.target.closest || !event.target.closest('.sidebar a[href]')) return;
            var link = event.target.closest('.sidebar a[href]');
            var href = link.getAttribute('href') || '';
            // Collapse groups and in-page anchors keep the drawer open.
            if (href === '' || href === '#' || link.hasAttribute('data-bs-toggle')) return;
            // Modals are moved to <body>, outside the drawer, when initPage()
            // runs. Closing would hide the drawer behind the modal backdrop.
            if (link.closest('.modal')) return;
            closeMobileSidebar();
        });

        window.addEventListener('resize', function() {
            if (!isMobile()) {
                closeMobileSidebar();
                const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
                sidebar.classList.toggle('collapsed', isCollapsed);
                if (toggle) {
                    toggle.setAttribute('aria-expanded', String(!isCollapsed));
                    toggle.setAttribute('aria-label', isCollapsed ? 'Expand sidebar' : 'Collapse sidebar');
                }
            }
        });

        /* The phone bar lifts off the page as soon as content moves beneath
           it, and settles back at the top. Reads the scroll offset once per
           frame at most, so it stays free on long pages. */
        // The top bar is replaced on every in-place navigation, so look it up
        // when scrolling rather than capturing the first one forever. The
        // listener itself is registered from initPage(), which re-runs after a
        // swap with a fresh page scope.
        const syncMobileBar = function() {
            const bar = document.querySelector('.mobile-topbar');
            if (bar) bar.classList.toggle('is-scrolled', window.scrollY > 4);
        };

        // Page-level DOM fixes used to run only on the first document. The
        // navigation engine calls initPage() again after every in-place swap,
        // so a newly inserted table or modal gets the same treatment as a
        // hard-loaded page — no layout scatter between the two paths.
        const initPage = function (root) {
            root = root || document;
            if (window.AppShell && window.AppShell.syncThemeSelects) {
                window.AppShell.syncThemeSelects();
            }
            root.querySelectorAll('table').forEach(function(table) {
                if (!table.closest('.table-responsive')) {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'table-responsive';
                    table.parentNode.insertBefore(wrapper, table);
                    wrapper.appendChild(table);
                }
            });

            // Modals must be direct children of body, or their backdrop is
            // trapped by a container's stacking context.
            root.querySelectorAll('.modal').forEach(function(modal) {
                if (modal.parentElement !== document.body) {
                    document.body.appendChild(modal);
                }
            });

            // Re-arm the top-bar scroll effect for the freshly swapped bar.
            window.addEventListener('scroll', syncMobileBar, { passive: true });
            syncMobileBar();
        };

        window.AppShell = window.AppShell || {};
        window.AppShell.initPage = initPage;
        initPage(document);

        // ── One click, one submission ────────────────────────────────────
        // A slow connection made it possible to click "Record Payment" twice
        // and post the same cash twice. Forms that take over their own submit
        // (SweetAlert confirmations, AJAX checks) call preventDefault(), so the
        // guard below only ever touches a plain, about-to-navigate post.
        // Opt a form out with data-no-busy.
        document.addEventListener('submit', function(event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (form.hasAttribute('data-no-busy') || form.dataset.submitted === '1') return;

            window.setTimeout(function() {
                if (event.defaultPrevented || form.dataset.submitted === '1') return;
                form.dataset.submitted = '1';

                const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
                buttons.forEach(function(button) {
                    button.disabled = true;
                    button.classList.add('is-busy');

                    if (button.tagName === 'INPUT') {
                        button.value = 'Submitting…';
                    } else if (!button.querySelector('.btn-busy-spinner')) {
                        const spinner = document.createElement('span');
                        spinner.className = 'btn-busy-spinner';
                        spinner.setAttribute('aria-hidden', 'true');
                        button.prepend(spinner);
                    }
                });

                // If the navigation never happens (blocked, offline), let the
                // form be usable again instead of leaving it dead.
                window.setTimeout(function() {
                    form.dataset.submitted = '';
                    buttons.forEach(function(button) {
                        button.disabled = false;
                        button.classList.remove('is-busy');
                        button.querySelectorAll('.btn-busy-spinner').forEach(function(spinner) {
                            spinner.remove();
                        });
                    });
                }, 15000);
            }, 0);
        });

        // The logout form lives in the persistent sidebar, so its CSRF field can
        // outlive the token cookie. Fetch a fresh token before the real POST.
        // Bind on body: app-nav drops document/window listeners after a swap.
        document.body.addEventListener('submit', function(event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-logout-form')) return;

            event.preventDefault();
            if (form.dataset.csrfRefresh === 'busy') return;
            form.dataset.csrfRefresh = 'busy';

            fetch(<?= json_encode(base_url('csrf-token')) ?>, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            }).then(function(response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            }).then(function(data) {
                if (!data || !data.token) throw new Error('Missing CSRF token');
                form.querySelectorAll('input[name="csrf_test_name"]').forEach(function(input) {
                    input.value = data.token;
                });
            }).catch(function() {
                // Fall back to the existing token; the server still verifies it.
            }).then(function() {
                form.submit();
            });
        });
    });
</script>

<script>
(function () {
    'use strict';

    if (window.__adminNotificationActionsBound) return;
    window.__adminNotificationActionsBound = true;

    var EMPTY_STATE = '<div class="notification-menu__empty">'
        + '<span class="notification-menu__check" aria-hidden="true"><i class="bi bi-check2"></i></span>'
        + '<div><strong>You\'re all caught up</strong><span>No notifications right now.</span></div>'
        + '</div>';
    var feedBusy = false;
    var seenBusy = false;
    var seenPromise = null;
    // A background feed request that started before the panel was marked seen
    // must not put the badge back. Bumping this on a seen write makes those
    // older responses no-ops.
    var feedGeneration = 0;

    function menus() {
        return document.querySelectorAll('.notification-menu');
    }

    // The server sends the total number of active, unread and turned-off
    // notifications, which can be larger than the rows rendered in the
    // dropdown. Keep those totals on the menu so acting on one visible row
    // does not make the badge silently fall back to "number of rows on screen".
    function readTotals(menu) {
        var active = parseInt(menu.dataset.notificationActiveTotal || '', 10);
        var unread = parseInt(menu.dataset.notificationUnreadTotal || '', 10);
        var muted = parseInt(menu.dataset.notificationMutedTotal || '', 10);

        if (isNaN(active) || isNaN(unread) || isNaN(muted)) {
            active = 0;
            unread = 0;
            muted = 0;
            menu.querySelectorAll('.notification-menu__row').forEach(function (row) {
                if (row.classList.contains('is-muted')) {
                    muted += 1;
                } else {
                    active += 1;
                    if (!row.classList.contains('is-seen')) {
                        unread += 1;
                    }
                }
            });
        }

        active = Math.max(0, active);

        return {
            active: active,
            unread: Math.min(Math.max(0, unread), active),
            muted: Math.max(0, muted)
        };
    }

    function writeTotals(menu, active, unread, muted) {
        active = Math.max(0, active);
        menu.dataset.notificationActiveTotal = String(active);
        menu.dataset.notificationUnreadTotal = String(Math.min(Math.max(0, unread), active));
        menu.dataset.notificationMutedTotal = String(Math.max(0, muted));
    }

    // Actions and the seen endpoint return the authoritative counts. Apply
    // them to both the desktop and phone menus; return false for an older
    // response so the callers can fall back to their local arithmetic.
    function applyServerTotals(data) {
        if (!data || typeof data.count !== 'number' || typeof data.unread_count !== 'number' || typeof data.muted_count !== 'number') {
            return false;
        }

        menus().forEach(function (menu) {
            writeTotals(menu, data.count, data.unread_count, data.muted_count);
        });

        return true;
    }

    function setBusy(form, busy) {
        form.querySelectorAll('button').forEach(function (button) {
            button.disabled = busy;
        });
        form.classList.toggle('is-busy', busy);
    }

    function findRows(notificationKey) {
        return Array.prototype.filter.call(
            document.querySelectorAll('.notification-menu__row'),
            function (row) {
                return row.dataset.notificationKey === notificationKey;
            }
        );
    }

    function unreadSlot(row) {
        return row.querySelector('[data-notification-unread-slot]')
            || row.querySelector('.notification-menu__item-title');
    }

    function addUnreadDot(row) {
        var slot = unreadSlot(row);
        if (!slot || row.classList.contains('is-muted') || slot.querySelector('.notification-menu__unread-dot')) return;

        slot.insertAdjacentHTML('beforeend', '<span class="notification-menu__unread-dot" aria-hidden="true"></span>');
    }

    function removeUnreadDot(row) {
        var dot = row.querySelector('.notification-menu__unread-dot');
        if (dot) dot.remove();
    }

    // Match the server's New/Earlier split: only an active, unread row is
    // "New". Turning one off, reading it, or turning it back on has to move it
    // between sections like a social inbox, not leave it under a stale heading.
    function moveRowToGroup(row, groupKey) {
        var list = row.closest('[data-notification-list]');
        if (!list || row.getAttribute('data-notification-group') === groupKey) return;

        row.setAttribute('data-notification-group', groupKey);

        var header = null;
        Array.prototype.forEach.call(list.children, function (child) {
            if (child.classList.contains('notification-menu__group')
                && child.getAttribute('data-notification-group') === groupKey) {
                header = child;
            }
        });

        // The server omits a heading for an empty group, so recreate it when a
        // row moves back into that section.
        if (!header) {
            header = document.createElement('li');
            header.className = 'notification-menu__group';
            header.setAttribute('data-notification-group', groupKey);

            var label = document.createElement('span');
            label.textContent = groupKey === 'new' ? 'New' : 'Earlier';
            header.appendChild(label);

            if (groupKey === 'new') {
                list.insertBefore(header, list.firstElementChild);
            } else {
                var empty = list.querySelector('[data-notification-filter-empty]');
                list.insertBefore(header, empty || null);
            }
        }

        header.insertAdjacentElement('afterend', row);
    }

    // The visible tab only filters the rows already returned by the server.
    // It deliberately does not re-query, so switching between All and Unread
    // is instant and keeps the current scroll position.
    function applyFilter(menu, filter) {
        if (!menu) return;

        filter = filter === 'unread' ? 'unread' : 'all';
        menu.dataset.notificationFilter = filter;

        menu.querySelectorAll('[data-notification-filter]').forEach(function (button) {
            var active = button.getAttribute('data-notification-filter') === filter;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        var rows = menu.querySelectorAll('.notification-menu__row');
        var visibleRows = 0;

        rows.forEach(function (row) {
            var show = filter === 'all' || row.dataset.notificationNew === '1';
            row.hidden = !show;
            if (show) visibleRows += 1;
        });

        menu.querySelectorAll('.notification-menu__group').forEach(function (header) {
            var group = header.getAttribute('data-notification-group');
            var hasVisibleRows = false;

            rows.forEach(function (row) {
                if (row.getAttribute('data-notification-group') === group && !row.hidden) {
                    hasVisibleRows = true;
                }
            });

            header.hidden = !hasVisibleRows;
        });

        var empty = menu.querySelector('[data-notification-filter-empty]');
        if (empty) {
            empty.hidden = !(filter === 'unread' && rows.length > 0 && visibleRows === 0);
        }
    }

    function updateMenu(menu) {
        var rows = menu.querySelectorAll('.notification-menu__row');
        var totals = readTotals(menu);
        var unread = totals.unread;
        var muted = totals.muted;

        var wrap = menu.closest('.notification-wrap');
        if (!wrap) return;

        var trigger = wrap.querySelector('[data-notification-trigger]');
        var badge = wrap.querySelector('.notification-badge');
        var count = menu.querySelector('[data-notification-count]');

        if (unread > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'notification-badge';
                badge.setAttribute('aria-hidden', 'true');
                if (trigger) trigger.appendChild(badge);
            }
            badge.textContent = unread > 99 ? '99+' : String(unread);
        } else if (badge) {
            badge.remove();
        }

        if (count) {
            count.textContent = unread > 0 ? unread + ' unread' : 'Nothing new';
        }

        var allTab = menu.querySelector('[data-notification-filter="all"]');
        if (allTab) {
            allTab.setAttribute('aria-label', 'All notifications, ' + (totals.active + totals.muted) + ' total');
        }

        var unreadTab = menu.querySelector('[data-notification-filter="unread"]');
        if (unreadTab) {
            unreadTab.setAttribute('aria-label', 'Unread notifications, ' + unread + ' unread');
        }

        if (trigger) {
            trigger.classList.toggle('has-unread', unread > 0);

            var label = 'Notifications';
            if (unread > 0) label += ': ' + unread + ' unread';
            if (muted > 0) label += (unread > 0 ? ', ' : ': ') + muted + ' turned off';
            if (unread === 0 && muted === 0) label += ': nothing new';
            trigger.setAttribute('aria-label', label);
            trigger.setAttribute('title', label);
        }

        // An empty feed keeps the menu useful instead of showing a blank card.
        if (rows.length === 0) {
            var list = menu.querySelector('[data-notification-list]');
            if (list) {
                list.insertAdjacentHTML('beforebegin', EMPTY_STATE);
                list.remove();
            }
            var footer = menu.querySelector('.notification-menu__footer');
            if (footer) footer.remove();
        }

        // A closed panel always starts on All; an open panel keeps the tab the
        // reader is currently using when a live refresh replaces its markup.
        applyFilter(menu, menu.classList.contains('show') ? (menu.dataset.notificationFilter || 'all') : 'all');
    }

    function updateAllMenus() {
        menus().forEach(updateMenu);
    }

    function refreshUnread(notificationKey, unread) {
        findRows(notificationKey).forEach(function (row) {
            var muted = row.classList.contains('is-muted');

            row.classList.toggle('is-seen', !unread);
            row.classList.toggle('is-manual-unread', unread);
            row.dataset.notificationSeen = unread ? '0' : '1';
            row.dataset.notificationNew = (unread && !muted) ? '1' : '0';
            row.dataset.notificationManualUnread = unread ? '1' : '0';

            if (unread && !muted) {
                addUnreadDot(row);
            } else {
                removeUnreadDot(row);
            }

            moveRowToGroup(row, (unread && !muted) ? 'new' : 'earlier');

            var form = row.querySelector('form[data-notification-action="unread"], form[data-notification-action="read"]');
            if (!form) return;

            var nextAction = unread ? 'read' : 'unread';
            form.dataset.notificationAction = nextAction;

            var actionInput = form.querySelector('input[name="notification_action"]');
            if (actionInput) actionInput.value = nextAction;

            var icon = form.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-check2', !unread);
                icon.classList.toggle('bi-check2-circle', unread);
            }

            var button = form.querySelector('button');
            var label = button ? button.querySelector('span') : null;
            if (label) label.textContent = unread ? 'Mark as read' : 'Mark as unread';
            if (button) button.title = unread ? 'Mark this notification as read' : 'Mark this notification as unread';
        });
    }

    function refreshToggle(notificationKey, muted, adjustTotals) {
        findRows(notificationKey).forEach(function (row) {
            var menu = row.closest('.notification-menu');
            var wasMuted = row.classList.contains('is-muted');
            var isSeen = row.classList.contains('is-seen');

            if (adjustTotals && menu && wasMuted !== muted) {
                var totals = readTotals(menu);
                if (muted) {
                    totals.active -= 1;
                    totals.muted += 1;
                    if (!isSeen) totals.unread -= 1;
                } else {
                    totals.active += 1;
                    totals.muted -= 1;
                    if (!isSeen) totals.unread += 1;
                }
                writeTotals(menu, totals.active, totals.unread, totals.muted);
            }

            row.classList.toggle('is-muted', muted);
            row.dataset.notificationNew = (! muted && ! isSeen) ? '1' : '0';
            moveRowToGroup(row, (! muted && ! isSeen) ? 'new' : 'earlier');

            var slot = unreadSlot(row);
            if (slot) {
                var state = slot.querySelector('.notification-menu__state');

                if (muted) {
                    removeUnreadDot(row);
                    if (!state) {
                        slot.insertAdjacentHTML('beforeend', '<span class="notification-menu__state">Off</span>');
                    }
                } else {
                    if (state) state.remove();
                    if (!isSeen) {
                        addUnreadDot(row);
                    } else {
                        removeUnreadDot(row);
                    }
                }
            }

            var form = row.querySelector('form[data-notification-action="toggle"]');
            if (!form) return;

            var icon = form.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-bell', muted);
                icon.classList.toggle('bi-bell-slash', !muted);
            }

            var label = form.querySelector('button span');
            if (label) label.textContent = muted ? 'Turn on notifications' : 'Turn off notifications';
        });
    }

    function removeRows(notificationKey, adjustTotals) {
        findRows(notificationKey).forEach(function (row) {
            var menu = row.closest('.notification-menu');
            var toggle = row.querySelector('.notification-menu__actions-toggle');
            var wasMuted = row.classList.contains('is-muted');
            var isSeen = row.classList.contains('is-seen');

            if (adjustTotals && menu) {
                var totals = readTotals(menu);
                if (wasMuted) {
                    totals.muted -= 1;
                } else {
                    totals.active -= 1;
                    if (!isSeen) totals.unread -= 1;
                }
                writeTotals(menu, totals.active, totals.unread, totals.muted);
            }

            if (toggle && window.bootstrap) {
                window.bootstrap.Dropdown.getOrCreateInstance(toggle).hide();
            }

            row.remove();

            if (menu) {
                updateMenu(menu);
            }
        });
    }

    // The panel uses auto-close="outside" so a nested action menu can stay
    // open. That means a notification link needs to close the panel itself
    // before app-nav swaps the page underneath it.
    document.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('.notification-menu__item, .notification-menu__footer') : null;
        if (!link) return;

        var menu = link.closest('.notification-menu');
        var wrap = menu ? menu.closest('.notification-wrap') : null;
        var trigger = wrap ? wrap.querySelector('[data-notification-trigger]') : null;

        // A deliberate row click is an acknowledgement. keepalive lets the
        // write finish even if app-nav replaces the page immediately after.
        markSeen(true);

        if (trigger && window.bootstrap) {
            window.bootstrap.Dropdown.getOrCreateInstance(trigger).hide();
        }
    });

    document.addEventListener('click', function (event) {
        // applyFilter() also stamps data-notification-filter on the whole menu,
        // so this lookup must stay scoped to the tab buttons or it matches
        // every click inside the panel and cancels the row actions/links.
        var tab = event.target.closest ? event.target.closest('.notification-menu__tab[data-notification-filter]') : null;
        if (!tab) return;

        var menu = tab.closest('.notification-menu');
        if (!menu) return;

        event.preventDefault();
        applyFilter(menu, tab.getAttribute('data-notification-filter'));
    });

    // Closing the panel must not leave one of its fixed-position action menus
    // floating over the page.
    document.addEventListener('hidden.bs.dropdown', function (event) {
        var trigger = event.target.closest ? event.target.closest('[data-notification-trigger]') : null;
        if (!trigger) return;

        var wrap = trigger.closest('.notification-wrap');
        var menu = wrap ? wrap.querySelector('.notification-menu') : null;
        if (!menu) return;

        menu.querySelectorAll('.notification-action-menu.show').forEach(function (actionMenu) {
            var holder = actionMenu.parentElement;
            var toggle = holder ? holder.querySelector('[data-bs-toggle="dropdown"]') : null;
            if (toggle && window.bootstrap) {
                window.bootstrap.Dropdown.getOrCreateInstance(toggle).hide();
            }
        });
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-notification-action]')) return;

        event.preventDefault();
        event.stopPropagation();

        var row = form.closest('.notification-menu__row');
        var keyInput = form.querySelector('input[name="notification_key"]')
            || form.querySelector('input[name="ticket_id"]');
        var notificationKey = keyInput ? keyInput.value : '';
        var action = form.dataset.notificationAction;

        setBusy(form, true);

        // Read the attribute rather than form.action: a form control named
        // "action" would otherwise shadow the URL property (DOM clobbering).
        fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            body: new FormData(form),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || 'Could not update the notification.');
                }
                return data;
            });
        }).then(function (data) {
            var serverTotals = applyServerTotals(data);

            if (data.deleted || action === 'delete') {
                removeRows(notificationKey, !serverTotals);
                updateAllMenus();
            } else {
                setBusy(form, false);

                if (action === 'unread' || action === 'read') {
                    var nowUnread = typeof data.unread === 'boolean' ? data.unread : action === 'unread';
                    refreshUnread(notificationKey, nowUnread);
                } else {
                    refreshToggle(notificationKey, !!data.muted, !serverTotals);
                }

                updateAllMenus();

                if (row) {
                    var toggle = row.querySelector('.notification-menu__actions-toggle');
                    if (toggle && window.bootstrap) {
                        window.bootstrap.Dropdown.getOrCreateInstance(toggle).hide();
                    }
                }
            }

            // A feed request that started before this write could otherwise
            // restore the old counts or the removed row.
            feedGeneration += 1;

            if (window.Toast) {
                window.Toast.fire({
                    icon: 'success',
                    title: data.message || 'Notification updated.'
                });
            }
        }).catch(function (error) {
            setBusy(form, false);

            if (window.Toast) {
                window.Toast.fire({
                    icon: 'error',
                    title: error.message || 'Could not update the notification.'
                });
            }
        });
    });

    function feedEndpoint() {
        var wrap = document.querySelector('.notification-wrap[data-notification-feed]');

        return wrap ? (wrap.getAttribute('data-notification-feed') || '') : '';
    }

    function seenEndpoint() {
        var wrap = document.querySelector('.notification-wrap[data-notification-seen-endpoint]');

        return wrap ? (wrap.getAttribute('data-notification-seen-endpoint') || '') : '';
    }

    function seenCsrf() {
        var wrap = document.querySelector('.notification-wrap[data-notification-csrf-name]');
        if (!wrap) return null;

        var name = wrap.getAttribute('data-notification-csrf-name') || '';
        var hash = wrap.getAttribute('data-notification-csrf') || '';
        if (!name || !hash) return null;

        return { name: name, value: hash };
    }

    function hasUnread() {
        var found = false;

        menus().forEach(function (menu) {
            if (readTotals(menu).unread > 0) {
                found = true;
            }
        });

        return found;
    }

    function clearUnreadMarkers() {
        menus().forEach(function (menu) {
            menu.querySelectorAll('.notification-menu__row').forEach(function (row) {
                // A row the admin explicitly marked unread stays unread when
                // the bell is reopened. The server preserves that choice too.
                if (row.classList.contains('is-manual-unread')) return;

                row.classList.add('is-seen');
                row.dataset.notificationSeen = '1';
                row.dataset.notificationNew = '0';
                removeUnreadDot(row);
                moveRowToGroup(row, 'earlier');
            });

            applyFilter(menu, menu.dataset.notificationFilter || 'all');
        });
    }

    // Closing the panel (or opening one of its rows) is the acknowledgement
    // point. The server marks the whole current feed, then returns fresh counts;
    // a notification that arrived during the request stays unread. Marking on
    // close, rather than on open, keeps the Unread tab and blue dots useful
    // while the reader is looking at the panel.
    function markSeen(keepalive) {
        if (seenPromise) return seenPromise;
        if (!hasUnread()) return Promise.resolve(false);

        var url = seenEndpoint();
        var csrf = seenCsrf();
        if (!url || !csrf) return Promise.resolve(false);

        var body;
        try {
            body = new FormData();
            body.append(csrf.name, csrf.value);
        } catch (error) {
            return Promise.resolve(false);
        }

        seenBusy = true;
        seenPromise = fetch(url, {
            method: 'POST',
            body: body,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            cache: 'no-store',
            keepalive: !!keepalive
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || 'Could not mark notifications as read.');
                }
                return data;
            });
        }).then(function (data) {
            clearUnreadMarkers();

            if (!applyServerTotals(data)) {
                menus().forEach(function (menu) {
                    var totals = readTotals(menu);
                    writeTotals(menu, totals.active, 0, totals.muted);
                });
            }

            updateAllMenus();

            // Invalidate any feed request that was captured before this write.
            feedGeneration += 1;
            return true;
        }).catch(function () {
            // Keep the badge and dots in place so the next open retries.
            return false;
        }).then(function (result) {
            seenBusy = false;
            seenPromise = null;
            return result;
        });

        return seenPromise;
    }

    // The header is outside the app-nav swap target, so it would otherwise keep
    // showing the feed captured on the last hard reload. Refresh it when an
    // in-place page change finishes, when the tab becomes visible again, after
    // the panel closes, and on a slow poll for a cancellation made in another
    // session. Never replace an open panel: the admin may be reading it.
    function refreshFeed() {
        // Do not let a background poll land between an action POST and its
        // response; the local +/-1 adjustment would then be applied twice.
        if (feedBusy || seenBusy || document.querySelector('.notification-menu form.is-busy')) return;

        var url = feedEndpoint();
        if (!url) return;

        var generation = feedGeneration;
        feedBusy = true;

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function (response) {
            if (!response.ok) throw new Error('Notification feed unavailable.');
            return response.json();
        }).then(function (data) {
            if (!data || !data.ok || generation !== feedGeneration) return;

            menus().forEach(function (menu) {
                var active = Number(data.count) || 0;
                var muted = Number(data.muted_count) || 0;
                var unread = typeof data.unread_count === 'number' ? data.unread_count : active;

                writeTotals(menu, active, unread, muted);

                // Closed panels always take the latest markup. An open admin
                // panel is left alone because the reader may be acting on it.
                // The officer panel may refresh live while open, but only when
                // its content changed and no row action menu or keyboard focus
                // is in use. Scroll position survives the swap.
                var open = menu.classList.contains('show');
                var officer = menu.closest('.notification-wrap[data-notification-scope="officer"]');
                var signature = typeof data.signature === 'string' ? data.signature : '';
                var signatureChanged = signature !== ''
                    && signature !== (menu.getAttribute('data-notification-signature') || '');
                var actionsOpen = !!menu.querySelector('.notification-action-menu.show, .notification-menu__actions-toggle[aria-expanded="true"]');
                var canReplace = typeof data.html === 'string'
                    && (!open || (officer && signatureChanged && !actionsOpen && !menu.contains(document.activeElement)));

                if (canReplace) {
                    var list = menu.querySelector('[data-notification-list]');
                    var scrollTop = open && list ? list.scrollTop : 0;

                    menu.innerHTML = data.html;

                    if (signature !== '') {
                        menu.setAttribute('data-notification-signature', signature);
                    }

                    if (open) {
                        var freshList = menu.querySelector('[data-notification-list]');
                        if (freshList) freshList.scrollTop = scrollTop;
                    }
                }

                updateMenu(menu);
            });
        }).catch(function () {
            // Keep the last good feed. A transient network failure should not
            // turn the bell into an error state.
        }).then(function () {
            feedBusy = false;
        });
    }

    document.addEventListener('shown.bs.dropdown', function (event) {
        var trigger = event.target.closest ? event.target.closest('[data-notification-trigger]') : null;
        if (!trigger) return;

        // Every fresh open starts on All, matching the social panel's default.
        // The unread state is acknowledged on close instead of on open so the
        // Unread tab and blue dots remain useful while the panel is visible.
        var wrap = trigger.closest('.notification-wrap');
        var menu = wrap ? wrap.querySelector('.notification-menu') : null;
        if (menu) applyFilter(menu, 'all');
    });

    window.addEventListener('app:navigated', refreshFeed);

    // Returning to the tab or window after the cashier records a payment
    // should reveal it immediately instead of waiting for the next poll.
    window.addEventListener('focus', refreshFeed);

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            refreshFeed();
        }
    });

    document.addEventListener('hidden.bs.dropdown', function (event) {
        var trigger = event.target.closest ? event.target.closest('[data-notification-trigger]') : null;
        if (!trigger) return;

        // Closing is the acknowledgement point. Wait for the seen write before
        // refreshing so the fresh markup has the correct New/Earlier split and
        // the Unread tab is empty the next time the panel opens.
        window.setTimeout(function () {
            markSeen().then(function () {
                window.setTimeout(refreshFeed, 120);
            });
        }, 80);
    });

    // Page scripts can ask for a faster refresh than the shell's slow poll.
    // The officer ledger uses this because payments can arrive from the
    // cashier while the enforcer is watching the current tab.
    window.AppNotifications = {
        refresh: refreshFeed,
        markSeen: markSeen
    };

    window.setInterval(refreshFeed, 30000);
})();
</script>

<!-- The navigation engine is loaded after the shell's own listeners and before
     the page scripts. Listeners registered by a page script are recorded and
     removed when that page is swapped out, so no stale handler survives a
     section change. Versioned by file time so a cached copy cannot outlive a fix. -->
<script src="<?= base_url('js/app-nav.js') ?>?v=<?= filemtime(FCPATH . 'js/app-nav.js') ?>"></script>
<!-- app:page-scripts:start -->
<?= $this->renderSection('scripts') ?>
<!-- app:page-scripts:end -->
<?= $this->include('theme/posthog') ?>
<?= $this->include('theme/pwa_scripts') ?>
<?= $this->include('theme/cookie_consent') ?>
</body>
</html>
