<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Notifications - Admin<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .nt-page {
        width: min(100%, 980px);
        margin: 0 auto;
        padding: 0.25rem 0 2rem;
    }

    .nt-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    .nt-header-main {
        display: flex;
        align-items: flex-start;
        gap: 0.95rem;
        min-width: 0;
    }
    .nt-header-icon {
        display: inline-flex;
        flex: 0 0 54px;
        align-items: center;
        justify-content: center;
        width: 54px;
        height: 54px;
        border-radius: 16px;
        background: linear-gradient(145deg, rgba(var(--brand-rgb), 0.16), rgba(var(--brand-rgb), 0.06));
        color: var(--brand-primary);
        font-size: 1.45rem;
        box-shadow: inset 0 0 0 1px rgba(var(--brand-rgb), 0.12);
    }
    .nt-eyebrow {
        margin: 0 0 0.15rem;
        color: var(--brand-primary);
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 0.1em;
        text-transform: uppercase;
    }
    .nt-title {
        margin: 0;
        color: var(--text-strong);
        font-size: 1.55rem;
        font-weight: 800;
        letter-spacing: -0.035em;
        line-height: 1.15;
    }
    .nt-subtitle {
        margin: 0.25rem 0 0;
        color: var(--text-muted);
        font-size: 0.86rem;
        line-height: 1.45;
    }
    .nt-back {
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        gap: 0.4rem;
        padding: 0.55rem 0.8rem;
        border: 1px solid var(--border-soft);
        border-radius: 10px;
        background: var(--surface-card);
        color: var(--text-body);
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
        transition: border-color 0.15s ease, color 0.15s ease, background-color 0.15s ease;
    }
    .nt-back:hover,
    .nt-back:focus-visible {
        border-color: rgba(var(--brand-rgb), 0.3);
        background: rgba(var(--brand-rgb), 0.06);
        color: var(--brand-primary);
    }
    .nt-back:focus-visible {
        outline: 2px solid var(--focus-ring);
        outline-offset: 2px;
    }

    .nt-security-banner {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 0.9rem;
        padding: 0.75rem 0.9rem;
        border: 1px solid rgba(220, 38, 38, 0.22);
        border-radius: 14px;
        background: rgba(220, 38, 38, 0.055);
        color: var(--text-body);
    }
    .nt-security-banner__icon {
        display: inline-flex;
        flex: 0 0 38px;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 11px;
        background: rgba(220, 38, 38, 0.12);
        color: #b91c1c;
        font-size: 1.05rem;
    }
    .nt-security-banner__copy {
        display: flex;
        min-width: 0;
        flex: 1 1 auto;
        flex-direction: column;
        gap: 0.08rem;
    }
    .nt-security-banner__copy strong {
        color: #991b1b;
        font-size: 0.82rem;
        font-weight: 800;
    }
    .nt-security-banner__copy span {
        color: var(--text-muted);
        font-size: 0.76rem;
        line-height: 1.4;
    }
    .nt-security-banner__link {
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        gap: 0.3rem;
        padding: 0.4rem 0.6rem;
        border-radius: 8px;
        background: rgba(220, 38, 38, 0.09);
        color: #b91c1c;
        font-size: 0.72rem;
        font-weight: 800;
        text-decoration: none;
        white-space: nowrap;
    }
    .nt-security-banner__link:hover,
    .nt-security-banner__link:focus-visible {
        background: rgba(220, 38, 38, 0.15);
        color: #991b1b;
    }
    .nt-security-banner__link:focus-visible {
        outline: 2px solid var(--focus-ring);
        outline-offset: 2px;
    }

    .nt-panel {
        overflow: hidden;
        border: 1px solid var(--border-soft);
        border-radius: 16px;
        background: var(--surface-card);
        box-shadow: var(--shadow-sm);
    }
    .nt-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.8rem 0.95rem;
        border-bottom: 1px solid var(--border-soft);
        background: var(--surface-card);
    }
    .nt-filters {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.22rem;
        padding: 0.24rem;
        border-radius: 10px;
        background: var(--surface-muted);
    }
    .nt-filter {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        padding: 0.42rem 0.62rem;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: var(--text-muted);
        font-size: 0.75rem;
        font-weight: 700;
        line-height: 1;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
    }
    .nt-filter span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 18px;
        height: 18px;
        padding: 0 0.3rem;
        border-radius: 999px;
        background: rgba(100, 116, 139, 0.12);
        color: inherit;
        font-size: 0.63rem;
        font-weight: 800;
    }
    .nt-filter:hover,
    .nt-filter:focus-visible {
        color: var(--text-strong);
    }
    .nt-filter:focus-visible {
        outline: 2px solid var(--focus-ring);
        outline-offset: 1px;
    }
    .nt-filter.is-active {
        background: var(--surface-card);
        color: var(--brand-primary);
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
    }
    .nt-filter.is-active span {
        background: rgba(var(--brand-rgb), 0.12);
    }
    .nt-link {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        color: var(--brand-primary);
        font-size: 0.76rem;
        font-weight: 700;
        text-decoration: none;
    }
    .nt-link:hover,
    .nt-link:focus-visible {
        color: var(--brand-secondary);
        text-decoration: underline;
        text-underline-offset: 3px;
    }
    .nt-link:focus-visible {
        outline: 2px solid var(--focus-ring);
        outline-offset: 2px;
        border-radius: 4px;
    }

    .nt-list {
        display: flex;
        flex-direction: column;
    }
    .nt-row {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        padding: 0.95rem 1rem;
        border-bottom: 1px solid var(--border-soft);
        color: var(--text-body);
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .nt-row:last-child {
        border-bottom: 0;
    }
    .nt-row:hover,
    .nt-row:focus-visible {
        background: rgba(var(--brand-rgb), 0.045);
    }
    .nt-row:focus-visible {
        outline: 2px solid var(--focus-ring);
        outline-offset: -2px;
    }
    .nt-row[hidden] {
        display: none;
    }
    .nt-avatar {
        display: inline-flex;
        flex: 0 0 48px;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: hsl(var(--avatar-hue, 222), 85%, 93%);
        color: hsl(var(--avatar-hue, 222), 52%, 34%);
        font-size: 0.9rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        line-height: 1;
        text-transform: uppercase;
    }
    .nt-avatar--event {
        font-size: 1.08rem;
        letter-spacing: 0;
        text-transform: none;
    }
    .nt-avatar--security {
        background: rgba(220, 38, 38, 0.11);
        color: #b91c1c;
    }
    .nt-avatar--system {
        background: rgba(37, 99, 235, 0.1);
        color: #1d4ed8;
    }
    .nt-avatar--violation {
        background: rgba(245, 158, 11, 0.14);
        color: #b45309;
    }
    .nt-body {
        display: flex;
        min-width: 0;
        flex: 1 1 auto;
        flex-direction: column;
        gap: 0.2rem;
        padding-top: 0.05rem;
    }
    .nt-row-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem;
        min-width: 0;
    }
    .nt-type {
        display: inline-flex;
        align-items: center;
        gap: 0.32rem;
        padding: 0.15rem 0.5rem;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 800;
        line-height: 1.35;
        letter-spacing: 0.015em;
    }
    .nt-type i {
        font-size: 0.68rem;
    }
    .nt-type--payment {
        background: rgba(var(--brand-rgb), 0.1);
        color: var(--brand-primary);
    }
    .nt-type--cancellation {
        background: rgba(220, 38, 38, 0.09);
        color: #b91c1c;
    }
    .nt-type--security {
        background: rgba(220, 38, 38, 0.11);
        color: #b91c1c;
    }
    .nt-type--system {
        background: rgba(37, 99, 235, 0.09);
        color: #1d4ed8;
    }
    .nt-type--violation {
        background: rgba(245, 158, 11, 0.13);
        color: #b45309;
    }
    .nt-new {
        display: inline-flex;
        align-items: center;
        padding: 0.1rem 0.4rem;
        border-radius: 999px;
        background: rgba(16, 185, 129, 0.13);
        color: #047857;
        font-size: 0.6rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        line-height: 1.4;
        text-transform: uppercase;
    }
    .nt-row.is-new {
        background: rgba(var(--brand-rgb), 0.035);
    }
    .nt-off {
        display: inline-flex;
        align-items: center;
        padding: 0.12rem 0.42rem;
        border-radius: 999px;
        background: var(--surface-muted);
        color: var(--text-muted);
        font-size: 0.6rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        line-height: 1.4;
        text-transform: uppercase;
    }
    .nt-time {
        margin-left: auto;
        color: var(--text-muted);
        font-size: 0.7rem;
        white-space: nowrap;
    }
    .nt-name {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 0.4rem;
        color: var(--text-body);
        font-size: 0.84rem;
        line-height: 1.4;
    }
    .nt-name strong {
        color: var(--text-strong);
        font-weight: 700;
    }
    .nt-ticket {
        display: inline-flex;
        align-items: center;
        padding: 0.08rem 0.38rem;
        border: 1px solid var(--border-soft);
        border-radius: 5px;
        background: var(--surface-muted);
        color: var(--text-muted);
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 0.68rem;
        line-height: 1.5;
    }
    .nt-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.4rem;
        color: var(--text-muted);
        font-size: 0.72rem;
        line-height: 1.45;
    }
    .nt-meta > span:not(:last-child)::after {
        content: "·";
        margin-left: 0.4rem;
        color: var(--text-subtle);
    }
    .nt-meta strong {
        color: var(--text-body);
        font-weight: 700;
    }
    .nt-reason {
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .nt-message {
        display: -webkit-box;
        overflow: hidden;
        white-space: normal;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
    }
    .nt-actor {
        color: var(--text-muted);
        font-size: 0.78rem;
        font-weight: 600;
    }
    .nt-occurrences {
        display: inline-flex;
        align-items: center;
        padding: 0.05rem 0.4rem;
        border-radius: 999px;
        background: var(--surface-muted);
        color: var(--text-body);
        font-size: 0.68rem;
        font-weight: 800;
        line-height: 1.5;
        white-space: nowrap;
    }
    .nt-chevron {
        align-self: center;
        margin-left: 0.15rem;
        color: var(--text-subtle);
        font-size: 0.78rem;
    }

    .nt-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.55rem;
        padding: 3rem 1rem;
        text-align: center;
    }
    .nt-empty-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: rgba(16, 185, 129, 0.1);
        color: #059669;
        font-size: 1.3rem;
    }
    .nt-empty strong {
        color: var(--text-strong);
        font-size: 0.98rem;
    }
    .nt-empty span {
        max-width: 30rem;
        color: var(--text-muted);
        font-size: 0.82rem;
        line-height: 1.5;
    }
    .nt-pager {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        padding: 0.75rem 1rem;
        border-top: 1px solid var(--border-soft);
    }
    .nt-pager__summary {
        color: var(--text-muted);
        font-size: 0.72rem;
    }
    .nt-pager__links {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    .nt-pager__link {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.35rem 0.6rem;
        border: 1px solid var(--border-soft);
        border-radius: 8px;
        background: var(--surface-card);
        color: var(--text-body);
        font-size: 0.72rem;
        font-weight: 700;
        text-decoration: none;
    }
    .nt-pager__link:hover,
    .nt-pager__link:focus-visible {
        border-color: rgba(var(--brand-rgb), 0.32);
        background: rgba(var(--brand-rgb), 0.06);
        color: var(--brand-primary);
    }
    .nt-pager__link:focus-visible {
        outline: 2px solid var(--focus-ring);
        outline-offset: 2px;
    }
    .nt-pager__page {
        color: var(--text-muted);
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
    }

    [data-bs-theme="dark"] .nt-type--cancellation,
    [data-bs-theme="dark"] .nt-type--security {
        background: rgba(248, 113, 113, 0.13);
        color: #fca5a5;
    }
    [data-bs-theme="dark"] .nt-type--system {
        background: rgba(96, 165, 250, 0.14);
        color: #93c5fd;
    }
    [data-bs-theme="dark"] .nt-type--violation {
        background: rgba(245, 158, 11, 0.17);
        color: #fbbf24;
    }
    [data-bs-theme="dark"] .nt-new {
        background: rgba(16, 185, 129, 0.18);
        color: #6ee7b7;
    }
    [data-bs-theme="dark"] .nt-row.is-new {
        background: rgba(96, 165, 250, 0.06);
    }
    [data-bs-theme="dark"] .nt-avatar {
        background: hsl(var(--avatar-hue, 222), 55%, 22%);
        color: hsl(var(--avatar-hue, 222), 85%, 82%);
    }
    [data-bs-theme="dark"] .nt-avatar--security {
        background: rgba(248, 113, 113, 0.16);
        color: #fca5a5;
    }
    [data-bs-theme="dark"] .nt-avatar--system {
        background: rgba(96, 165, 250, 0.16);
        color: #93c5fd;
    }
    [data-bs-theme="dark"] .nt-avatar--violation {
        background: rgba(245, 158, 11, 0.17);
        color: #fbbf24;
    }
    [data-bs-theme="dark"] .nt-security-banner {
        border-color: rgba(248, 113, 113, 0.24);
        background: rgba(248, 113, 113, 0.07);
    }
    [data-bs-theme="dark"] .nt-security-banner__icon {
        background: rgba(248, 113, 113, 0.16);
        color: #fca5a5;
    }
    [data-bs-theme="dark"] .nt-security-banner__copy strong {
        color: #fca5a5;
    }
    [data-bs-theme="dark"] .nt-security-banner__link {
        background: rgba(248, 113, 113, 0.12);
        color: #fca5a5;
    }
    [data-bs-theme="dark"] .nt-security-banner__link:hover,
    [data-bs-theme="dark"] .nt-security-banner__link:focus-visible {
        background: rgba(248, 113, 113, 0.2);
        color: #fecaca;
    }
    [data-bs-theme="dark"] .nt-empty-icon {
        background: rgba(16, 185, 129, 0.16);
        color: #6ee7b7;
    }

    @media (max-width: 640px) {
        .nt-header {
            flex-direction: column;
        }
        .nt-back {
            align-self: flex-end;
        }
        .nt-toolbar {
            align-items: flex-start;
            flex-direction: column;
        }
        .nt-link {
            display: none;
        }
        .nt-empty .nt-link {
            display: inline-flex;
        }
        .nt-security-banner {
            align-items: flex-start;
            flex-wrap: wrap;
        }
        .nt-security-banner__link {
            justify-content: center;
            width: 100%;
        }
        .nt-row {
            padding: 0.85rem;
        }
        .nt-avatar {
            flex-basis: 42px;
            width: 42px;
            height: 42px;
            font-size: 0.82rem;
        }
        .nt-time {
            width: 100%;
            margin-left: 0;
        }
        .nt-chevron {
            display: none;
        }
        .nt-pager {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $items          = $feed['items'] ?? [];
    $visibleCount   = (int) ($summary['visible_count'] ?? 0);
    $securityCount  = (int) ($summary['security_count'] ?? 0);
    $securityUnread = (int) ($summary['security_unread_count'] ?? 0);

    $categoryCounts   = $feed['category_counts'] ?? [];
    $selectedCategory = isset($category) && is_string($category) && $category !== '' ? $category : null;
    $currentPage      = max(1, (int) ($page ?? 1));
    $pageSize         = max(1, (int) ($perPage ?? 25));
    $pageCount        = max(1, (int) ($pages ?? 1));
    $total            = max(0, (int) ($total ?? $visibleCount));
    $newKeys          = isset($newKeys) && is_array($newKeys) ? $newKeys : [];
    $newKeyMap        = array_fill_keys($newKeys, true);

    // Keep the core destinations visible even at zero so the security centre
    // and enforcement activity are discoverable before the first event
    // arrives. Every other category still appears automatically when it has
    // activity.
    foreach (['security', 'violation', 'system'] as $coreCategory) {
        if (! array_key_exists($coreCategory, $categoryCounts)) {
            $categoryCounts[$coreCategory] = 0;
        }
    }

    $categoryOrder = [
        'security'     => 10,
        'violation'    => 20,
        'payment'      => 30,
        'cancellation' => 40,
        'system'       => 90,
    ];
    uksort($categoryCounts, static function (string $a, string $b) use ($categoryOrder): int {
        $left  = $categoryOrder[$a] ?? 100;
        $right = $categoryOrder[$b] ?? 100;

        if ($left === $right) {
            return strcmp($a, $b);
        }

        return $left <=> $right;
    });

    $filterUrl = static function (?string $categoryKey, int $targetPage = 1): string {
        $params = [];
        if ($categoryKey !== null && $categoryKey !== '') {
            $params['category'] = $categoryKey;
        }
        if ($targetPage > 1) {
            $params['page'] = $targetPage;
        }

        return base_url('notifications') . ($params === [] ? '' : '?' . http_build_query($params));
    };

    $activeCategoryLabel = $selectedCategory !== null
        ? app_notification_category_meta($selectedCategory)['label']
        : 'All';
    $rangeStart = $total === 0 ? 0 : (($currentPage - 1) * $pageSize + 1);
    $rangeEnd   = $total === 0 ? 0 : min($total, $rangeStart + count($items) - 1);
    $pagerSummary = 'Showing ' . $rangeStart . '–' . $rangeEnd . ' of ' . $total
        . ($selectedCategory !== null
            ? ' in ' . $activeCategoryLabel
            : ' notification' . ($total === 1 ? '' : 's'));
?>
<div class="nt-page">
    <header class="nt-header">
        <div class="nt-header-main">
            <span class="nt-header-icon" aria-hidden="true"><i class="bi bi-bell"></i></span>
            <div>
                <p class="nt-eyebrow">Admin activity centre</p>
                <h1 class="nt-title">Admin notifications</h1>
                <p class="nt-subtitle">Security alerts, enforcement activity, payments and admin/system changes. Opening this page marks new notifications as read.</p>
            </div>
        </div>
        <a class="nt-back btn-back-electric" href="<?= base_url('dashboard') ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>Dashboard</span>
        </a>
    </header>

    <?php if ($securityCount > 0): ?>
        <section class="nt-security-banner" aria-label="Security attention">
            <span class="nt-security-banner__icon" aria-hidden="true"><i class="bi bi-shield-exclamation"></i></span>
            <span class="nt-security-banner__copy">
                <strong>Security attention</strong>
                <span>
                    <?= $securityCount ?> security notification<?= $securityCount === 1 ? '' : 's' ?> in the feed<?= $securityUnread > 0 ? ', ' . $securityUnread . ' unread' : '' ?>.
                    Review blocked sign-ins, admin-area attempts, scanner probes and account changes.
                </span>
            </span>
            <a class="nt-security-banner__link" href="<?= base_url('notifications?category=security') ?>">
                Review security
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </section>
    <?php endif; ?>

    <section class="nt-panel" aria-labelledby="nt-feed-title">
        <h2 class="visually-hidden" id="nt-feed-title">Admin activity feed</h2>

        <div class="nt-toolbar">
            <div class="nt-filters" role="group" aria-label="Filter notifications">
                <a class="nt-filter<?= $selectedCategory === null ? ' is-active' : '' ?>"
                   href="<?= esc($filterUrl(null), 'attr') ?>"
                   <?= $selectedCategory === null ? 'aria-current="page"' : '' ?>>
                    All <span><?= $visibleCount ?></span>
                </a>
                <?php foreach ($categoryCounts as $categoryKey => $categoryCount): ?>
                    <?php
                        $categoryMeta = app_notification_category_meta($categoryKey);
                        $safeCategory = trim((string) preg_replace('/[^a-z0-9_-]/', '', (string) $categoryKey)) ?: 'system';
                    ?>
                    <a class="nt-filter<?= $selectedCategory === $safeCategory ? ' is-active' : '' ?>"
                       href="<?= esc($filterUrl($safeCategory), 'attr') ?>"
                       <?= $selectedCategory === $safeCategory ? 'aria-current="page"' : '' ?>>
                        <?= esc($categoryMeta['label']) ?> <span><?= $categoryCount ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($items === []): ?>
            <div class="nt-empty">
                <span class="nt-empty-icon" aria-hidden="true"><i class="bi bi-<?= $selectedCategory === null ? 'check2' : 'funnel' ?>"></i></span>
                <strong><?= $selectedCategory === null ? "You're all caught up" : 'No notifications in ' . esc($activeCategoryLabel) ?></strong>
                <span>
                    <?php if ($selectedCategory === null): ?>
                        New security alerts, enforcement activity and admin/system notices will appear here.
                    <?php else: ?>
                        There is nothing in this section yet. Try another filter or view all activity.
                    <?php endif; ?>
                </span>
                <?php if ($selectedCategory !== null): ?>
                    <a class="nt-link" href="<?= esc($filterUrl(null), 'attr') ?>">Show all notifications</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="nt-list">
                <?php foreach ($items as $item): ?>
                    <?php
                        $category      = strtolower(trim((string) ($item['category'] ?? $item['type'] ?? 'system'))) ?: 'system';
                        $categoryClass = trim((string) preg_replace('/[^a-z0-9_-]/', '', $category)) ?: 'system';
                        $type          = (string) ($item['type'] ?? 'event');
                        $meta          = app_notification_category_meta($category);
                        $label         = trim((string) ($item['label'] ?? $meta['singular'])) ?: $meta['singular'];
                        $title         = trim((string) ($item['title'] ?? '')) ?: $label;
                        $message       = trim((string) ($item['message'] ?? ''));
                        $occurrences   = max(0, (int) ($item['occurrences'] ?? 0));
                        $severity      = strtolower((string) ($item['severity'] ?? $meta['severity']));
                        if (! in_array($severity, ['info', 'warning', 'critical'], true)) {
                            $severity = 'info';
                        }
                        $icon          = trim((string) ($item['icon'] ?? '')) ?: $meta['icon'];
                        if (preg_match('/^[a-z0-9-]{1,64}$/', $icon) !== 1) {
                            $icon = $meta['icon'];
                        }
                        $occurredAt    = (string) ($item['occurred_at'] ?? '');
                        $when          = app_notification_time($occurredAt);
                        $isMuted       = ! empty($item['is_muted']);
                        $isNew         = isset($newKeyMap[(string) ($item['key'] ?? '')]);
                        $url           = (string) ($item['url'] ?? '#');
                        $ariaLabel     = $title;
                    ?>
                    <a class="nt-row<?= $isNew ? ' is-new' : '' ?>"
                       href="<?= esc($url, 'attr') ?>"
                       data-nt-category="<?= esc($categoryClass, 'attr') ?>"
                       data-nt-type="<?= esc($type, 'attr') ?>"
                       <?= $isMuted ? 'aria-label="Turned off notification: ' . esc($ariaLabel, 'attr') . '"' : '' ?>>
                        <span class="nt-avatar nt-avatar--event nt-avatar--<?= esc($categoryClass, 'attr') ?>"
                              aria-hidden="true"><i class="bi <?= esc($icon, 'attr') ?>"></i></span>
                        <span class="nt-body">
                            <span class="nt-row-head">
                                <span class="nt-type nt-type--<?= esc($categoryClass, 'attr') ?>">
                                    <i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i>
                                    <?= esc($label) ?>
                                </span>
                                <?php if ($isNew): ?>
                                    <span class="nt-new">New</span>
                                <?php endif; ?>
                                <?php if ($isMuted): ?>
                                    <span class="nt-off">Turned off</span>
                                <?php endif; ?>
                                <?php if ($when !== ''): ?>
                                    <time class="nt-time" datetime="<?= esc($occurredAt, 'attr') ?>"><?= esc($when) ?></time>
                                <?php endif; ?>
                            </span>
                            <span class="nt-name">
                                <strong><?= esc($title) ?></strong>
                            </span>
                            <span class="nt-meta">
                                <?php if ($message !== ''): ?>
                                    <span class="nt-message" title="<?= esc($message, 'attr') ?>"><?= esc($message) ?></span>
                                <?php endif; ?>
                                <?php if ($occurrences > 1): ?>
                                    <span class="nt-occurrences">×<?= $occurrences ?> events</span>
                                <?php endif; ?>
                            </span>
                        </span>
                        <i class="bi bi-chevron-right nt-chevron" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($total > 0): ?>
                <div class="nt-pager">
                    <span class="nt-pager__summary"><?= esc($pagerSummary) ?></span>
                    <?php if ($pageCount > 1): ?>
                        <div class="nt-pager__links">
                            <?php if ($currentPage > 1): ?>
                                <a class="nt-pager__link" href="<?= esc($filterUrl($selectedCategory, $currentPage - 1), 'attr') ?>">
                                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                                    Previous
                                </a>
                            <?php endif; ?>
                            <span class="nt-pager__page">Page <?= $currentPage ?> of <?= $pageCount ?></span>
                            <?php if ($currentPage < $pageCount): ?>
                                <a class="nt-pager__link" href="<?= esc($filterUrl($selectedCategory, $currentPage + 1), 'attr') ?>">
                                    Next
                                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
