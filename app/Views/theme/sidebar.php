<?php 
    $role = session()->get('role'); 
    $username = session()->get('username') ?? 'User';
    $profileImg = session()->get('profile_image');
    $hasSidebarImg = !empty($profileImg) && is_file(FCPATH . 'uploads/profile/' . $profileImg);
    $initial = strtoupper(substr((string) $username, 0, 1));

    // All "which section is this?" decisions live in navigation_helper.php.
    // The side rail and the phone drawer (opened by the top hamburger) read the
    // same table, so they cannot disagree after an in-place navigation, a back
    // step or a reload.
    $currentUri           = app_nav_uri();
    $onViolatorProfile    = strpos($currentUri, 'penalties/violator/') === 0;
    $onLegacyViolatorList = $currentUri === 'penalties/all';
    $fromPaymentHistory   = service('request')->getGet('from') === 'payment';
    $onPaidHistory        = $currentUri === 'penalties/history'
        || (strpos($currentUri, 'penalties/violator/') === 0 && $fromPaymentHistory);
    $onOrSeries           = $currentUri === 'cashier/series'
        || strpos($currentUri, 'cashier/series/') === 0
        || $currentUri === 'cashier/official-or';
?>

<!-- Sidebar -->
<nav class="sidebar p-0" id="appSidebar">
    <button type="button" class="sidebar-toggle" title="Toggle Sidebar" aria-label="Collapse sidebar" aria-expanded="true">
        <i class="bi bi-chevron-left" aria-hidden="true"></i>
    </button>
    
    <div class="position-sticky pt-3 d-flex flex-column" style="min-height: 100vh; min-height: 100dvh;">
        <!-- Brand Header -->
        <div class="sidebar-brand-wrap px-3 mb-3 text-center">
            <div class="brand-logo-container mx-auto">
                <img src="<?= base_url('img/pic-1.png') ?>" alt="Traffic System Logo" class="brand-logo-img">
            </div>
            <div class="brand-title mt-2 fw-bold">Traffic System</div>
            <div class="brand-subtitle text-muted"><?= $role === 'enforcer' ? 'Traffic Enforcer' : 'Citation & Enforcement' ?></div>
        </div>

        <!-- User Quick Card -->
        <div class="sidebar-user-card mx-3 mb-3 p-2 rounded-3">
            <div class="d-flex align-items-center gap-2">
                <div class="sidebar-user-avatar position-relative flex-shrink-0" style="width:36px; height:36px;">
                    <div class="w-100 h-100 rounded-circle overflow-hidden bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="font-size: 0.85rem;">
                        <?php if ($hasSidebarImg): ?>
                            <img src="<?= base_url('uploads/profile/' . esc($profileImg)) ?>" 
                                 alt="" 
                                 class="w-100 h-100 rounded-circle" 
                                 style="object-fit: cover;"
                                 onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                            <span style="display:none;"><?= esc($initial) ?></span>
                        <?php else: ?>
                            <span><?= esc($initial) ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="user-online-dot"></span>
                </div>
                <div class="sidebar-user-info overflow-hidden">
                    <div class="fw-bold text-white text-truncate" style="font-size: 0.85rem;"><?= esc($username) ?></div>
                    <div class="text-white-50 text-uppercase text-truncate" style="font-size: 0.65rem; letter-spacing: 0.05em;">
                        <?= $role === 'enforcer' ? 'Traffic Enforcer' : ($role === 'admin' ? 'System Admin' : 'Driver') ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigation Links: the drawer opened by the phone's hamburger button
             carries the destinations that used to sit in the bottom tab bar. -->
        <ul class="nav flex-column sidebar-nav flex-grow-1 px-2">
            <?php
                // One decision table for the desktop rail and the phone drawer,
                // so the two screen sizes never disagree on the active section.
                foreach (app_nav_primary_links($role) as [$tabLabel, $tabHref, $tabIcon, $tabActive]):
                    $isDashboard = $tabHref === base_url('dashboard');
            ?>
                <li class="nav-item mb-1">
                    <a class="nav-link <?= $tabActive ? 'active' : '' ?>" href="<?= $tabHref ?>"
                       aria-label="<?= esc($tabLabel) ?>"
                       <?= $isDashboard ? 'onclick="try{localStorage.removeItem(\'admin_analytics_hidden\');}catch(e){}"' : '' ?>>
                        <i class="bi <?= $tabIcon ?> nav-icon" aria-hidden="true"></i>
                        <span class="nav-text ms-2"><?= esc($tabLabel) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>

            <?php if ($role === 'admin'): ?>
                <?php
                    // Payments opens a group instead of navigating, so the money
                    // screens live one level down and clicking the row never
                    // reloads the page. OR is a direct link to its section.
                    $onPendingPayments = $currentUri === 'cashier/pending'
                        || strpos($currentUri, 'cashier/process/') === 0;
                    $onPaidHistory     = $currentUri === 'penalties/history'
                        || (strpos($currentUri, 'penalties/violator/') === 0 && $fromPaymentHistory);
                    $onPayments        = app_nav_section_active('payments', $role) || $onPendingPayments;
                ?>
                <li class="nav-item mb-1">
                    <a class="nav-link nav-group-link <?= $onPayments ? 'active' : '' ?>"
                       href="#paymentSubmenu"
                       data-bs-toggle="collapse"
                       role="button"
                       aria-label="Toggle payments submenu"
                       aria-expanded="<?= $onPayments ? 'true' : 'false' ?>"
                       aria-controls="paymentSubmenu">
                        <i class="bi bi-wallet2 nav-icon" aria-hidden="true"></i>
                        <span class="nav-text ms-2">Payments</span>
                        <i class="bi bi-chevron-down nav-caret ms-auto" aria-hidden="true"></i>
                    </a>
                    <div class="collapse <?= $onPayments ? 'show' : '' ?>" id="paymentSubmenu">
                        <ul class="nav flex-column sidebar-subnav">
                            <li class="nav-item">
                                <a class="nav-link <?= $onPendingPayments ? 'active' : '' ?>" href="<?= base_url('cashier/pending') ?>" aria-label="Pending payments">
                                    <i class="bi bi-hourglass-split nav-icon" aria-hidden="true"></i>
                                    <span class="nav-text ms-2">Pending Payments</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= $onPaidHistory ? 'active' : '' ?>" href="<?= base_url('penalties/history') ?>" aria-label="Payment history">
                                    <i class="bi bi-receipt nav-icon" aria-hidden="true"></i>
                                    <span class="nav-text ms-2">History</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <li class="nav-item mb-1">
                    <a class="nav-link <?= $onOrSeries ? 'active' : '' ?>"
                       href="<?= base_url('cashier/series') ?>"
                       aria-label="Official Receipts">
                        <i class="bi bi-receipt-cutoff nav-icon" aria-hidden="true"></i>
                        <span class="nav-text ms-2">OR</span>
                    </a>
                </li>

                <?php
                    // Violation Types, Users and Inspection are supporting
                    // screens, so they live inside one Settings group instead of
                    // each taking a permanent slot in the main navigation.
                    $onViolationTypes = app_nav_section_active('settings', $role);
                    $onUsers          = app_nav_section_active('users', $role);
                    $onInspections    = app_nav_section_active('inspections', $role);
                    $onSupportContact = app_nav_section_active('support_contact', $role);
                    $onBackup         = app_nav_section_active('backup', $role);
                    $onSettings       = $onViolationTypes || $onUsers || $onInspections || $onSupportContact || $onBackup;
                ?>
                <li class="sidebar-nav-divider" aria-hidden="true"></li>
                <li class="nav-item mb-1">
                    <a class="nav-link nav-group-link <?= $onSettings ? 'active' : '' ?>"
                       href="#settingsSubmenu"
                       data-bs-toggle="collapse"
                       role="button"
                       aria-label="Toggle Settings submenu"
                       aria-expanded="<?= $onSettings ? 'true' : 'false' ?>"
                       aria-controls="settingsSubmenu">
                        <i class="bi bi-gear nav-icon" aria-hidden="true"></i>
                        <span class="nav-text ms-2">Settings</span>
                        <i class="bi bi-chevron-down nav-caret ms-auto" aria-hidden="true"></i>
                    </a>
                    <div class="collapse <?= $onSettings ? 'show' : '' ?>" id="settingsSubmenu">
                        <ul class="nav flex-column sidebar-subnav">
                            <li class="nav-item">
                                <a class="nav-link <?= $onInspections ? 'active' : '' ?>" href="<?= base_url('inspections') ?>" aria-label="Inspection">
                                    <i class="bi bi-file-earmark-check nav-icon" aria-hidden="true"></i>
                                    <span class="nav-text ms-2">Inspection</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= $onViolationTypes ? 'active' : '' ?>" href="<?= base_url('violation-types') ?>" aria-label="Violation types">
                                    <i class="bi bi-card-list nav-icon" aria-hidden="true"></i>
                                    <span class="nav-text ms-2">Violation Types</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= $onUsers ? 'active' : '' ?>" href="<?= base_url('users') ?>" aria-label="Users">
                                    <i class="bi bi-people nav-icon" aria-hidden="true"></i>
                                    <span class="nav-text ms-2">Users</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= $onSupportContact ? 'active' : '' ?>" href="<?= base_url('settings/support-contact') ?>" aria-label="Support contact">
                                    <i class="bi bi-person-lines-fill nav-icon" aria-hidden="true"></i>
                                    <span class="nav-text ms-2">Support Contact</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= $onBackup ? 'active' : '' ?>" href="<?= base_url('settings/backup') ?>" aria-label="Backup and restore">
                                    <i class="bi bi-database-down nav-icon" aria-hidden="true"></i>
                                    <span class="nav-text ms-2">Backup</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

            <?php endif; ?>

            <li class="nav-item mb-1 pwa-install-item" hidden>
                <button type="button" class="nav-link w-100 border-0 bg-transparent text-start" data-pwa-install aria-label="Install app">
                    <i class="bi bi-download nav-icon" aria-hidden="true"></i>
                    <span class="nav-text ms-2">Install App</span>
                </button>
            </li>

            <li class="nav-item nav-item-logout mt-auto pt-3 pb-4">
                <form method="post" action="<?= base_url('logout') ?>" class="m-0" data-logout-form>
                    <?= csrf_field() ?>
                    <button type="submit" class="nav-link nav-link-logout w-100 border-0 bg-transparent text-start" aria-label="Logout">
                        <i class="bi bi-box-arrow-right nav-icon"></i>
                        <span class="nav-text ms-2">Logout</span>
                    </button>
                </form>
            </li>
        </ul>
    </div>
</nav>

<style>
.brand-logo-container {
    width: 58px;
    height: 58px;
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.12);
    padding: 8px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.3s ease;
}
.brand-logo-container:hover {
    transform: scale(1.05);
}
.brand-logo-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.brand-title {
    font-size: 0.98rem;
    color: #fff;
    letter-spacing: -0.01em;
}
.brand-subtitle {
    font-size: 0.72rem;
    color: rgba(255, 255, 255, 0.6);
}
.sidebar-user-card {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.08);
    transition: all 0.25s ease;
}
.sidebar-user-card:hover {
    background: rgba(255, 255, 255, 0.09);
    border-color: rgba(255, 255, 255, 0.15);
}
.sidebar-user-avatar {
    width: 36px;
    height: 36px;
    flex-shrink: 0;
}
.user-online-dot {
    position: absolute;
    bottom: -1px;
    right: -1px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #10b981;
    border: 2px solid #1b233a;
    box-shadow: 0 0 6px rgba(16, 185, 129, 0.8);
}
.sidebar-nav .nav-link {
    border-radius: 12px;
    padding: 0.65rem 1rem;
    font-size: 0.9rem;
    font-weight: 500;
    color: rgba(255, 255, 255, 0.75);
    display: flex;
    align-items: center;
    transition: all 0.22s cubic-bezier(0.2, 0, 0, 1);
    position: relative;
}
.sidebar-nav .nav-link:hover {
    color: #fff;
    background: color-mix(in srgb, var(--brand-tint-400) 16%, transparent);
    transform: translateX(6px);
}
.sidebar-nav .nav-link:active {
    transform: scale(0.97) translateX(2px);
    background: rgba(255, 255, 255, 0.18);
}
.sidebar-nav .nav-link.active {
    color: #fff;
    background: rgba(255, 255, 255, 0.14);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
    font-weight: 600;
    border: 1px solid rgba(255, 255, 255, 0.1);
}
.sidebar-nav .nav-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    width: 3px;
    height: 24px;
    border-radius: 0 4px 4px 0;
    background: var(--brand-highlight);
    transform: translate(-4px, -50%);
    opacity: 0;
    transition: transform 0.2s ease, opacity 0.2s ease;
}
.sidebar-nav .nav-link.active::before {
    transform: translate(0, -50%);
    opacity: 1;
    /* The active marker must be final on the same frame as the new screen;
       animating it made the rail look like it was still settling. */
    animation: none;
    transition: none;
}
@keyframes sidebar-active-accent {
    from { opacity: 0; transform: translate(-4px, -50%); }
    to { opacity: 1; transform: translate(0, -50%); }
}
.nav-icon {
    font-size: 1.15rem;
    width: 24px;
    text-align: center;
}
/* Settings group: a parent row that expands to its configuration screens */
.sidebar .nav-group-link .nav-caret {
    font-size: 0.65rem;
    opacity: 0.55;
    transition: transform 0.2s ease, opacity 0.2s ease;
}
.sidebar .nav-group-link[aria-expanded="true"] .nav-caret {
    transform: rotate(180deg);
    opacity: 0.85;
}
.sidebar .nav-group-link:hover .nav-caret { opacity: 0.9; }
.sidebar-nav-divider {
    height: 1px;
    margin: 0.7rem 0.65rem 0.6rem;
    background: rgba(255, 255, 255, 0.14);
}
.sidebar-subnav {
    margin: 2px 0 4px 13px;
    padding-left: 8px;
    border-left: 1px solid rgba(255, 255, 255, 0.12);
}
.sidebar-subnav .nav-link {
    padding: 0.5rem 0.75rem;
    font-size: 0.84rem;
    color: rgba(255, 255, 255, 0.68);
}
.sidebar-subnav .nav-link .nav-icon {
    font-size: 0.98rem;
}
.sidebar-subnav .nav-link.active::before {
    display: none;
}
.sidebar.collapsed .sidebar-subnav {
    display: none;
}
.sidebar.collapsed .sidebar-nav-divider { display: none; }

/* Collapsed rail (80px): there is no room for the wordmark or the account
   name, and leaving them in was wrapping "Traffic System" onto two lines and
   clipping the role text at the edge. On the rail only the logo, the avatar
   and the icons remain, each on the sidebar's centre line. */
.sidebar.collapsed .sidebar-brand-wrap {
    padding-left: 0 !important;
    padding-right: 0 !important;
    margin-bottom: 0.75rem !important;
}
.sidebar.collapsed .brand-title,
.sidebar.collapsed .brand-subtitle {
    display: none;
}
.sidebar.collapsed .brand-logo-container {
    margin-left: auto;
    margin-right: auto;
}
.sidebar.collapsed .sidebar-user-card {
    margin-left: 0.9rem !important;
    margin-right: 0.9rem !important;
    padding: 0.35rem !important;
}
.sidebar.collapsed .sidebar-user-card > .d-flex {
    justify-content: center;
    gap: 0 !important;
}
.sidebar.collapsed .sidebar-user-info {
    display: none;
}
.sidebar.collapsed .sidebar-nav {
    padding-left: 0 !important;
    padding-right: 0 !important;
}
.sidebar.collapsed .nav-caret {
    display: none;
}
.sidebar.collapsed .sidebar-nav .nav-link:hover {
    transform: none;
}

.nav-link-logout {
    color: #f87171 !important;
    background: rgba(239, 68, 68, 0.06);
    border: 1px solid rgba(239, 68, 68, 0.15);
}
.nav-link-logout:hover {
    color: #fff !important;
    background: #dc2626 !important;
    box-shadow: 0 4px 16px rgba(220, 38, 38, 0.35);
    transform: translateX(4px);
}

/* ════════════════════════════════════════════════════════════════════
   SIDEBAR POLISH — presentation only.

   Static CSS in the existing <style> block: no new scripts, no requests,
   no entrance animations and no layout work on load, so navigation and
   page reloads stay exactly as fast. The rail is always dark, so every
   colour here is a translucent white/brand tint that works for Admin,
   Enforcer and Driver alike. Widths, padding and display rules from the
   collapsed-rail and mobile-drawer media queries are deliberately left
   untouched, so both behaviours keep working.
   ════════════════════════════════════════════════════════════════════ */

/* ── Brand header ─────────────────────────────────────────────────── */
.sidebar .brand-logo-container {
    background: linear-gradient(145deg, rgba(255,255,255,.14), rgba(255,255,255,.05));
    border: 1px solid rgba(255,255,255,.18);
    box-shadow: 0 6px 18px rgba(0,0,0,.28), inset 0 1px 0 rgba(255,255,255,.16);
}
.sidebar .brand-logo-container:hover {
    box-shadow: 0 8px 22px rgba(0,0,0,.34), 0 0 0 3px rgba(var(--brand-rgb), .18);
}
.sidebar .brand-title {
    font-size: 1.05rem;
    letter-spacing: -0.015em;
}
.sidebar .brand-subtitle {
    font-size: 0.7rem;
    letter-spacing: 0.05em;
}

/* ── User quick card ──────────────────────────────────────────────── */
.sidebar .sidebar-user-card {
    background: linear-gradient(145deg, rgba(255,255,255,.075), rgba(255,255,255,.03));
    border: 1px solid rgba(255,255,255,.11);
    box-shadow: inset 0 1px 0 rgba(255,255,255,.06);
}
.sidebar .sidebar-user-avatar .rounded-circle {
    border: 2px solid rgba(var(--brand-rgb), .55);
    box-shadow: 0 0 0 3px rgba(var(--brand-rgb), .12);
}
.sidebar .user-online-dot {
    box-shadow: 0 0 7px rgba(16,185,129,.9);
}
.sidebar .sidebar-user-info .text-white-50 {
    font-size: 0.62rem;
    letter-spacing: 0.09em;
}

/* ── Navigation links ─────────────────────────────────────────────── */
.sidebar-nav .nav-link {
    letter-spacing: 0.005em;
}
.sidebar-nav .nav-link .nav-icon {
    opacity: 0.9;
}
.sidebar-nav .nav-link.active {
    background: linear-gradient(90deg, rgba(var(--brand-rgb), .34), rgba(255,255,255,.07));
    border-color: rgba(255,255,255,.16);
    box-shadow: 0 6px 18px rgba(0,0,0,.28), inset 0 1px 0 rgba(255,255,255,.1);
}
.sidebar-nav .nav-link.active .nav-icon {
    opacity: 1;
    filter: drop-shadow(0 0 6px rgba(var(--brand-rgb), .55));
}
.sidebar-nav .nav-link:not(.active):hover {
    background: linear-gradient(90deg, rgba(255,255,255,.1), rgba(255,255,255,.045));
}

/* ── Group rows (Payment / Settings) ──────────────────────────────── */
.sidebar .nav-group-link .nav-caret {
    width: 18px;
    height: 18px;
    border-radius: 6px;
    background: rgba(255,255,255,.08);
}
.sidebar .nav-group-link[aria-expanded="true"] .nav-caret {
    background: rgba(var(--brand-rgb), .35);
}

/* ── Sub-navigation ───────────────────────────────────────────────── */
.sidebar-subnav {
    border-left-color: rgba(var(--brand-rgb), .35);
}
.sidebar-subnav .nav-link {
    border-radius: 9px;
}
.sidebar-subnav .nav-link.active {
    background: rgba(var(--brand-rgb), .3);
    border: 1px solid rgba(var(--brand-rgb), .45);
    color: #fff;
}

/* ── Section divider & logout ─────────────────────────────────────── */
.sidebar-nav-divider {
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.2), transparent);
}
.nav-link-logout {
    background: linear-gradient(90deg, rgba(239,68,68,.13), rgba(239,68,68,.05));
    border-color: rgba(239,68,68,.22);
}
.nav-link-logout:hover {
    background: linear-gradient(90deg, #dc2626, #b91c1c) !important;
}
/* On short screens the nav column scrolls. Pin Sign out to the bottom of that
   column so it stays fully visible instead of being clipped at the edge. */
.sidebar-nav .nav-item-logout {
    position: sticky;
    bottom: 0;
    z-index: 3;
    box-sizing: border-box;
    background: linear-gradient(180deg, rgba(7, 13, 29, 0), #070d1d 22%);
    padding-top: 0.75rem;
}
.sidebar-nav .nav-link-logout {
    box-sizing: border-box;
    color: #fca5a5 !important;
}

@media (max-width: 768px) {
    /* The drawer footer keeps Logout clear of the home indicator and the
       browser's collapsing bottom bar (100dvh handles the latter). */
    .sidebar-nav .nav-item-logout {
        padding-bottom: calc(1.5rem + env(safe-area-inset-bottom, 0px)) !important;
    }
}

/* ── Collapse toggle ──────────────────────────────────────────────── */
.sidebar-toggle {
    background: linear-gradient(145deg, #3b82f6, #1d4ed8);
    border-color: rgba(255,255,255,.22);
    box-shadow: 0 4px 14px rgba(0,102,255,.5), inset 0 1px 0 rgba(255,255,255,.25);
}
.sidebar-toggle:hover,
.sidebar-toggle:focus-visible {
    background: linear-gradient(145deg, #2563eb, #1e40af);
    box-shadow: 0 6px 18px rgba(0,102,255,.6);
}
</style>

<script>
(function () {
    const groupToggles = document.querySelectorAll('.nav-group-link');
    const sidebar      = document.querySelector('.sidebar');
    const isMobile     = () => window.matchMedia('(max-width: 768px)').matches;

    if (!groupToggles.length || !sidebar) return;

    // The collapsed rail has no room for labels, so a group tapped there would
    // open a submenu nobody can see (and the next tap would close it again).
    // On the rail a tap restores the full sidebar and opens the group instead
    // of toggling: the event is consumed here so Bootstrap cannot undo it.
    groupToggles.forEach(function (toggle) {
        toggle.addEventListener('click', function (event) {
            const compactRail = sidebar.classList.contains('collapsed')
                || (isMobile() && !sidebar.classList.contains('active'));
            if (!compactRail) return;

            event.preventDefault();
            event.stopPropagation();

            if (isMobile()) {
                sidebar.classList.add('active');
                sidebar.classList.remove('collapsed');
                document.body.classList.add('sidebar-open');
                const menuButton = document.getElementById('mobileMenuBtn');
                if (menuButton) {
                    menuButton.setAttribute('aria-expanded', 'true');
                    menuButton.setAttribute('aria-label', 'Collapse sidebar');
                }
            } else {
                sidebar.classList.remove('collapsed');
            }

            try { localStorage.setItem('sidebarCollapsed', 'false'); } catch (e) {}

            const target = document.querySelector(toggle.getAttribute('href'));

            if (target && window.bootstrap && window.bootstrap.Collapse) {
                window.bootstrap.Collapse.getOrCreateInstance(target).show();
            }
        });
    });
})();
</script>
