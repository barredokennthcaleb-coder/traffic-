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
    .nt-filter-empty {
        padding: 2.2rem 1rem;
        color: var(--text-muted);
        font-size: 0.82rem;
        text-align: center;
    }
    .nt-footnote {
        padding: 0.7rem 1rem;
        border-top: 1px solid var(--border-soft);
        color: var(--text-muted);
        font-size: 0.7rem;
        text-align: center;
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
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $items          = $feed['items'] ?? [];
    $visibleCount   = (int) ($summary['visible_count'] ?? 0);
    $securityCount  = (int) ($summary['security_count'] ?? 0);
    $securityUnread = (int) ($summary['security_unread_count'] ?? 0);

    // Keep the core destinations visible even at zero so the security centre
    // is discoverable before the first alert arrives. Any future event
    // category still appears automatically when it has activity.
    $categoryCounts = ['payment' => 0, 'cancellation' => 0, 'security' => 0];
    foreach ($items as $item) {
        $category = strtolower(trim((string) ($item['category'] ?? $item['type'] ?? 'system'))) ?: 'system';
        $categoryCounts[$category] = ($categoryCounts[$category] ?? 0) + 1;
    }

    $categoryOrder = ['payment' => 10, 'cancellation' => 20, 'security' => 30, 'system' => 40];
    uksort($categoryCounts, static function (string $a, string $b) use ($categoryOrder): int {
        $left  = $categoryOrder[$a] ?? 100;
        $right = $categoryOrder[$b] ?? 100;

        if ($left === $right) {
            return strcmp($a, $b);
        }

        return $left <=> $right;
    });

    $showingNote = $visibleCount > count($items);
    $initial = static function (string $value): string {
        if ($value === '') {
            return '';
        }

        return function_exists('mb_substr') ? mb_substr($value, 0, 1) : substr($value, 0, 1);
    };
    $hues = [222, 262, 160, 32, 340, 190];
?>
<div class="nt-page">
    <header class="nt-header">
        <div class="nt-header-main">
            <span class="nt-header-icon" aria-hidden="true"><i class="bi bi-bell"></i></span>
            <div>
                <p class="nt-eyebrow">Activity centre</p>
                <h1 class="nt-title">Notifications</h1>
                <p class="nt-subtitle">Payments, cancellations, security alerts and system activity in one feed. Opening this page marks new notifications as read.</p>
            </div>
        </div>
        <a class="nt-back" href="<?= base_url('dashboard') ?>">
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
        <h2 class="visually-hidden" id="nt-feed-title">Notification feed</h2>

        <div class="nt-toolbar">
            <div class="nt-filters" role="group" aria-label="Filter notifications">
                <button type="button" class="nt-filter is-active" data-nt-filter="all" aria-pressed="true">
                    All <span><?= count($items) ?></span>
                </button>
                <?php foreach ($categoryCounts as $category => $categoryCount): ?>
                    <?php
                        $categoryMeta = app_notification_category_meta($category);
                        $categoryKey  = trim((string) preg_replace('/[^a-z0-9_-]/', '', $category)) ?: 'system';
                    ?>
                    <button type="button" class="nt-filter" data-nt-filter="<?= esc($categoryKey, 'attr') ?>" aria-pressed="false">
                        <?= esc($categoryMeta['label']) ?> <span><?= $categoryCount ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <a class="nt-link" href="<?= base_url('penalties') ?>">
                Open penalties
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
        </div>

        <?php if ($items === []): ?>
            <div class="nt-empty">
                <span class="nt-empty-icon" aria-hidden="true"><i class="bi bi-check2"></i></span>
                <strong>You're all caught up</strong>
                <span>New payments, cancellations, security alerts and system notices will appear here.</span>
            </div>
        <?php else: ?>
            <div class="nt-list" data-nt-list>
                <?php foreach ($items as $item): ?>
                    <?php
                        $category      = strtolower(trim((string) ($item['category'] ?? $item['type'] ?? 'system'))) ?: 'system';
                        $categoryClass = trim((string) preg_replace('/[^a-z0-9_-]/', '', $category)) ?: 'system';
                        $type          = (string) ($item['type'] ?? 'payment');
                        $isLegacy      = in_array($category, ['payment', 'cancellation'], true);
                        $isCancellation = $category === 'cancellation';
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
                        $key           = trim((string) ($item['key'] ?? ''));
                        $name          = trim((string) ($item['name'] ?? '')) ?: ($isLegacy ? 'Unknown violator' : '');
                        $ticket        = trim((string) ($item['ticket'] ?? ''));
                        $amount        = (float) ($item['amount'] ?? 0);
                        $offenses      = (int) ($item['violation_count'] ?? 1);
                        $reason        = trim((string) ($item['reason'] ?? ''));
                        $occurredAt    = (string) ($item['occurred_at'] ?? '');
                        $when          = app_notification_time($occurredAt);
                        $isMuted       = ! empty($item['is_muted']);
                        $url           = (string) ($item['url'] ?? '#');

                        $initials  = '';
                        $avatarHue = 0;
                        if ($isLegacy) {
                            $nameParts = preg_split('/\s+/', $name) ?: [];
                            $firstPart = (string) ($nameParts[0] ?? '');
                            $lastPart  = count($nameParts) > 1 ? (string) $nameParts[count($nameParts) - 1] : '';
                            $initials  = strtoupper($initial($firstPart) . $initial($lastPart)) ?: '?';
                            $avatarHue = $hues[abs(crc32($key !== '' ? $key : $name)) % count($hues)];
                        }

                        $ariaLabel = $isLegacy
                            ? $name . ($ticket !== '' ? ' · ' . $ticket : '')
                            : $title;
                    ?>
                    <a class="nt-row"
                       href="<?= esc($url, 'attr') ?>"
                       data-nt-category="<?= esc($categoryClass, 'attr') ?>"
                       data-nt-type="<?= esc($type, 'attr') ?>"
                       <?= $isMuted ? 'aria-label="Turned off notification: ' . esc($ariaLabel, 'attr') . '"' : '' ?>>
                        <?php if ($isLegacy): ?>
                            <span class="nt-avatar"
                                  style="--avatar-hue: <?= (int) $avatarHue ?>;"
                                  aria-hidden="true"><?= esc($initials) ?></span>
                        <?php else: ?>
                            <span class="nt-avatar nt-avatar--event nt-avatar--<?= esc($categoryClass, 'attr') ?>"
                                  aria-hidden="true"><i class="bi <?= esc($icon, 'attr') ?>"></i></span>
                        <?php endif; ?>
                        <span class="nt-body">
                            <span class="nt-row-head">
                                <span class="nt-type nt-type--<?= esc($categoryClass, 'attr') ?>">
                                    <i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i>
                                    <?= esc($label) ?>
                                </span>
                                <?php if ($isMuted): ?>
                                    <span class="nt-off">Turned off</span>
                                <?php endif; ?>
                                <?php if ($when !== ''): ?>
                                    <time class="nt-time" datetime="<?= esc($occurredAt, 'attr') ?>"><?= esc($when) ?></time>
                                <?php endif; ?>
                            </span>
                            <span class="nt-name">
                                <?php if ($isLegacy): ?>
                                    <strong><?= esc($name) ?></strong>
                                    <?php if ($ticket !== ''): ?>
                                        <span class="nt-ticket"><?= esc($ticket) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <strong><?= esc($title) ?></strong>
                                <?php endif; ?>
                            </span>
                            <span class="nt-meta">
                                <?php if ($isLegacy): ?>
                                    <?php if ($isCancellation): ?>
                                        <?php if ($reason !== ''): ?>
                                            <span class="nt-reason" title="<?= esc($reason, 'attr') ?>">Reason: <?= esc($reason) ?></span>
                                        <?php endif; ?>
                                        <?php if ($offenses > 1): ?>
                                            <span><?= esc($offenses . ' violations') ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span><strong><?= '₱' . number_format($amount, 2) ?></strong></span>
                                        <?php if ($offenses > 1): ?>
                                            <span><?= esc($offenses . ' violations') ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if ($message !== ''): ?>
                                        <span class="nt-message" title="<?= esc($message, 'attr') ?>"><?= esc($message) ?></span>
                                    <?php endif; ?>
                                    <?php if ($occurrences > 1): ?>
                                        <span class="nt-occurrences">×<?= $occurrences ?> events</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </span>
                        </span>
                        <i class="bi bi-chevron-right nt-chevron" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="nt-filter-empty" data-nt-filter-empty hidden>No notifications match this filter.</div>
            <?php if ($showingNote): ?>
                <div class="nt-footnote">
                    Showing the latest <?= count($items) ?> of <?= $visibleCount ?> notifications. Use the bell for a quick view.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    'use strict';

    var buttons = document.querySelectorAll('[data-nt-filter]');
    var rows = document.querySelectorAll('[data-nt-category]');
    var empty = document.querySelector('[data-nt-filter-empty]');

    if (!buttons.length) return;

    function hasFilter(filter) {
        return Array.prototype.some.call(buttons, function (button) {
            return button.getAttribute('data-nt-filter') === filter;
        });
    }

    function applyFilter(filter) {
        if (!hasFilter(filter)) {
            filter = 'all';
        }

        var shown = 0;

        rows.forEach(function (row) {
            var matches = filter === 'all' || row.getAttribute('data-nt-category') === filter;
            row.hidden = !matches;
            if (matches) shown += 1;
        });

        buttons.forEach(function (button) {
            var active = button.getAttribute('data-nt-filter') === filter;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (empty) {
            empty.hidden = shown !== 0;
        }

        if (window.history && window.history.replaceState) {
            var url = new URL(window.location.href);
            if (filter === 'all') {
                url.searchParams.delete('category');
            } else {
                url.searchParams.set('category', filter);
            }
            window.history.replaceState(null, '', url);
        }
    }

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            applyFilter(button.getAttribute('data-nt-filter'));
        });
    });

    var initial = '';
    try {
        initial = (new URLSearchParams(window.location.search).get('category') || '').toLowerCase();
    } catch (error) {
        initial = '';
    }

    if (initial && hasFilter(initial)) {
        applyFilter(initial);
    }
})();
</script>
<?= $this->endSection() ?>
