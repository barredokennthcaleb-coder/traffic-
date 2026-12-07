<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Support Contact - Admin<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .sc-page {
        width: min(100%, 1120px);
        margin: 0 auto;
        padding: 0.25rem 0 2.5rem;
    }

    .sc-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.25rem;
    }

    .sc-header-main {
        display: flex;
        align-items: flex-start;
        gap: 0.95rem;
        min-width: 0;
    }

    .sc-header-icon {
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

    .sc-title {
        margin: 0;
        font-size: 1.45rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: var(--bs-body-color);
    }

    .sc-subtitle {
        margin: 0.25rem 0 0;
        max-width: 72ch;
        color: var(--bs-secondary-color);
        font-size: 0.9rem;
        line-height: 1.55;
    }

    .sc-card {
        border: 1px solid var(--bs-border-color);
        border-radius: 16px;
        box-shadow: 0 8px 30px rgba(15, 23, 42, 0.04);
    }

    .sc-card .card-body {
        padding: 1.25rem;
    }

    .sc-card h5,
    .sc-card h6 {
        font-weight: 800;
        letter-spacing: -0.01em;
    }

    .sc-label {
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: var(--bs-secondary-color);
        margin-bottom: 0.35rem;
    }

    .sc-identity-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        padding: 0.8rem 0.9rem;
        margin-bottom: 0.65rem;
        border: 1px solid rgba(var(--brand-rgb), 0.18);
        border-radius: 13px;
        background: rgba(var(--brand-rgb), 0.055);
    }

    .sc-identity-name {
        color: var(--bs-body-color);
        font-size: 0.9rem;
        font-weight: 800;
        overflow-wrap: anywhere;
    }

    .sc-channel-list {
        display: grid;
        gap: 0.65rem;
    }

    .sc-channel {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        min-width: 0;
        padding: 0.85rem 0.9rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 13px;
        background: var(--bs-tertiary-bg);
    }

    .sc-channel.is-empty {
        background: transparent;
        opacity: 0.78;
    }

    .sc-channel-icon {
        display: inline-flex;
        flex: 0 0 42px;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: rgba(var(--brand-rgb), 0.11);
        color: var(--brand-primary);
        font-size: 1.05rem;
    }

    .sc-channel.is-empty .sc-channel-icon {
        background: rgba(100, 116, 139, 0.12);
        color: var(--bs-secondary-color);
    }

    .sc-channel-copy {
        min-width: 0;
        flex: 1 1 auto;
    }

    .sc-channel-label {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        flex-wrap: wrap;
        font-size: 0.86rem;
        font-weight: 800;
        color: var(--bs-body-color);
    }

    .sc-channel-value {
        margin-top: 0.14rem;
        color: var(--bs-secondary-color);
        font-size: 0.8rem;
        line-height: 1.45;
        overflow-wrap: anywhere;
    }

    .sc-channel-value.is-placeholder {
        font-style: italic;
    }

    .sc-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        flex: 0 0 auto;
        padding: 0.23rem 0.55rem;
        border-radius: 999px;
        font-size: 0.69rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }

    .sc-chip--ready {
        background: rgba(16, 185, 129, 0.14);
        color: #047857;
    }

    .sc-chip--empty {
        background: rgba(100, 116, 139, 0.12);
        color: var(--bs-secondary-color);
    }

    .sc-chip--preferred {
        background: rgba(245, 158, 11, 0.18);
        color: #92400e;
    }

    .sc-preference-box {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-top: 1rem;
        padding: 0.8rem 0.9rem;
        border: 1px solid rgba(var(--brand-rgb), 0.18);
        border-radius: 12px;
        background: rgba(var(--brand-rgb), 0.055);
    }

    .sc-preference-box i {
        color: var(--brand-primary);
        font-size: 1.1rem;
    }

    .sc-preference-title {
        font-size: 0.8rem;
        font-weight: 800;
        color: var(--bs-body-color);
    }

    .sc-preference-copy {
        color: var(--bs-secondary-color);
        font-size: 0.78rem;
        line-height: 1.45;
    }

    .sc-header-actions {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 0.55rem;
        flex: 0 0 auto;
    }

    .sc-live {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.34rem 0.72rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        white-space: nowrap;
    }

    .sc-live--saved {
        background: rgba(16, 185, 129, 0.13);
        color: #047857;
    }

    .sc-live--fallback {
        background: rgba(245, 158, 11, 0.16);
        color: #b45309;
    }

    .sc-live-dot {
        width: 7px;
        height: 7px;
        flex: 0 0 7px;
        border-radius: 50%;
        background: currentColor;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.16);
    }

    .sc-live--fallback .sc-live-dot {
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.16);
    }

    .sc-live-meta {
        margin: 0.65rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.78rem;
        line-height: 1.5;
    }

    .sc-live-meta strong {
        color: var(--bs-body-color);
        font-weight: 700;
    }

    .sc-header-preview {
        font-size: 0.76rem;
        font-weight: 700;
    }

    .sc-channel-actions {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        flex: 0 0 auto;
    }

    .sc-channel-action {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.28rem 0.55rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 8px;
        background: var(--bs-body-bg);
        color: var(--bs-secondary-color);
        font-size: 0.74rem;
        font-weight: 700;
        text-decoration: none;
        transition: color 0.16s ease, border-color 0.16s ease, background-color 0.16s ease;
    }

    .sc-channel-action:hover,
    .sc-channel-action:focus-visible {
        color: var(--brand-primary);
        border-color: rgba(var(--brand-rgb), 0.35);
        background: rgba(var(--brand-rgb), 0.06);
    }

    .sc-channel-note {
        display: flex;
        align-items: flex-start;
        gap: 0.3rem;
        margin-top: 0.3rem;
        font-size: 0.74rem;
        line-height: 1.4;
    }

    .sc-channel-note--warning {
        color: #b45309;
    }

    .sc-inline-warning {
        display: flex;
        align-items: flex-start;
        gap: 0.55rem;
        margin-top: 1rem;
        padding: 0.75rem 0.9rem;
        border: 1px solid rgba(245, 158, 11, 0.3);
        border-radius: 11px;
        background: rgba(245, 158, 11, 0.09);
        color: #92400e;
        font-size: 0.8rem;
        line-height: 1.5;
    }

    .sc-inline-warning[hidden] {
        display: none !important;
    }

    .sc-form-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-top: 1.1rem;
        padding: 0.7rem 0.8rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 12px;
        background: rgba(100, 116, 139, 0.045);
    }

    .sc-form-actions-copy {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        color: var(--bs-secondary-color);
        font-size: 0.78rem;
        line-height: 1.4;
    }

    .sc-dirty-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.24rem 0.55rem;
        border-radius: 999px;
        background: rgba(245, 158, 11, 0.14);
        color: #b45309;
        font-size: 0.7rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .sc-dirty-badge[hidden] {
        display: none !important;
    }

    .sc-form-control-tip {
        display: block;
        margin-top: 0.25rem;
        color: var(--bs-secondary-color);
        font-size: 0.76rem;
        line-height: 1.45;
    }

    .sc-preview-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.55rem;
    }

    .sc-preview-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.18rem 0.45rem;
        border-radius: 999px;
        background: rgba(100, 116, 139, 0.12);
        color: var(--bs-secondary-color);
        font-size: 0.66rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }

    .sc-preview-note {
        margin: 0.75rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.72rem;
        line-height: 1.45;
    }

    .sc-disclosure {
        border-top: 1px solid var(--bs-border-color);
        margin-top: 0.9rem;
        padding-top: 0.75rem;
    }

    .sc-disclosure summary {
        cursor: pointer;
        color: var(--bs-body-color);
        font-size: 0.82rem;
        font-weight: 700;
        line-height: 1.4;
    }

    .sc-disclosure summary::marker {
        color: var(--brand-primary);
    }

    .sc-disclosure p {
        margin: 0.55rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.78rem;
        line-height: 1.55;
    }

    .sc-system-link {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.8rem;
        font-weight: 700;
        text-decoration: none;
    }

    .sc-system-link:hover,
    .sc-system-link:focus-visible {
        text-decoration: underline;
    }

    .sc-preview {
        padding: 1rem;
        border: 1px dashed rgba(var(--brand-rgb), 0.28);
        border-radius: 14px;
        background:
            radial-gradient(circle at 18% 12%, rgba(5, 150, 105, 0.12), transparent 13rem),
            var(--bs-tertiary-bg);
    }

    .sc-preview-eyebrow {
        margin: 0;
        color: var(--bs-secondary-color);
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .sc-preview-lead {
        margin: 0.45rem 0 0.75rem;
        color: var(--bs-body-color);
        font-size: 0.9rem;
        font-weight: 700;
    }

    .sc-preview-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        min-height: 38px;
        padding: 0.45rem 0.9rem;
        border: 1px solid transparent;
        border-radius: 999px;
        background: #059669;
        color: #fff;
        font-size: 0.82rem;
        font-weight: 800;
        text-decoration: none;
    }

    .sc-preview-action.is-muted {
        background: transparent;
        border-color: var(--bs-border-color);
        color: var(--bs-secondary-color);
    }

    .sc-preview-copy {
        margin: 0.75rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.78rem;
        line-height: 1.55;
    }

    .sc-help {
        padding-left: 1.15rem;
        margin: 0;
        color: var(--bs-secondary-color);
        font-size: 0.86rem;
        line-height: 1.65;
    }

    .sc-help li + li {
        margin-top: 0.35rem;
    }

    .sc-form-note {
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
        padding: 0.8rem 0.9rem;
        border: 1px solid rgba(var(--brand-rgb), 0.15);
        border-radius: 12px;
        background: rgba(var(--brand-rgb), 0.045);
        color: var(--bs-secondary-color);
        font-size: 0.8rem;
        line-height: 1.55;
    }

    .sc-form-note i {
        flex: 0 0 auto;
        color: var(--brand-primary);
        font-size: 1rem;
    }

    .sc-danger-zone {
        border-top: 1px solid var(--bs-border-color);
        margin-top: 1.25rem;
        padding-top: 1.1rem;
    }

    .sc-danger-zone h6 {
        margin-bottom: 0.3rem;
    }

    .sc-danger-zone p {
        margin-bottom: 0.75rem;
        color: var(--bs-secondary-color);
        font-size: 0.8rem;
        line-height: 1.55;
    }

    .sc-error-summary {
        scroll-margin-top: 1rem;
    }

    @media (prefers-reduced-motion: reduce) {
        .sc-live-dot,
        .sc-channel-action,
        .sc-preview-action {
            animation: none !important;
            transition: none !important;
        }
    }

    @media (max-width: 575.98px) {
        .sc-header {
            flex-direction: column;
        }

        .sc-header-actions {
            align-items: flex-start;
            flex-direction: row;
            flex-wrap: wrap;
        }

        .sc-header-icon {
            flex-basis: 46px;
            width: 46px;
            height: 46px;
            font-size: 1.2rem;
        }

        .sc-title {
            font-size: 1.25rem;
        }

        .sc-channel {
            align-items: flex-start;
            flex-wrap: wrap;
        }

        .sc-channel-actions {
            width: 100%;
            justify-content: flex-end;
            margin-top: 0.2rem;
        }

        .sc-form-actions {
            align-items: stretch;
            flex-direction: column;
        }

        .sc-form-actions .d-flex {
            width: 100%;
        }

        .sc-form-actions .btn {
            flex: 1 1 auto;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $contact      = is_array($contact ?? null) ? $contact : [];
    $hasSaved     = ! empty($hasSaved);
    $isEditing    = ! empty($isEditing);
    $loadError    = trim((string) ($loadError ?? ''));
    $errors       = session()->getFlashdata('errors');
    $errors       = is_array($errors) ? $errors : [];
    $liveStateLabel = $hasSaved ? 'Live on sign-in' : 'Fallback details';
    $liveStateClass = $hasSaved ? 'sc-live--saved' : 'sc-live--fallback';

    $channelLabels = is_array($channels ?? null) ? $channels : [
        'contact_page' => 'Contact page',
        'facebook'     => 'Facebook',
        'messenger'    => 'Messenger',
        'email'        => 'Email via Gmail',
        'phone'        => 'Call or text',
    ];

    $channelMeta = [
        'contact_page' => [
            'icon'        => 'bi-globe2',
            'description' => 'A general help or contact page',
            'external'    => true,
        ],
        'facebook' => [
            'icon'        => 'bi-facebook',
            'description' => 'The official Facebook page',
            'external'    => true,
        ],
        'messenger' => [
            'icon'        => 'bi-messenger',
            'description' => 'A Messenger conversation',
            'external'    => true,
        ],
        'email' => [
            'icon'        => 'bi-envelope',
            'description' => 'Opens Gmail Compose',
            'external'    => true,
        ],
        'phone' => [
            'icon'        => 'bi-telephone',
            'description' => 'Uses the device dialer',
            'external'    => false,
        ],
    ];

    $contactValue  = static fn (string $key): string => trim((string) ($contact[$key] ?? ''));
    $displayName   = $contactValue('name');

    $channelValues = [
        'contact_page' => $contactValue('contactPage'),
        'facebook'     => $contactValue('facebook'),
        'messenger'    => $contactValue('messenger'),
        'email'        => $contactValue('email'),
        'phone'        => $contactValue('phone'),
    ];

    $safeHttpUrl = static function (string $value): string {
        $url = trim($value);

        if ($url === '') {
            return '';
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host   = parse_url($url, PHP_URL_HOST);

        return in_array($scheme, ['http', 'https'], true) && is_string($host) && $host !== ''
            ? $url
            : '';
    };

    $channelRows = [];
    foreach ($channelLabels as $key => $label) {
        $channelValue = $channelValues[$key] ?? '';
        $href         = '';
        $actionLabel  = 'Open';

        if ($key === 'email') {
            $email = strtolower(trim($channelValue));

            if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                $href = 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode($email)
                    . '&su=' . rawurlencode('Traffic System sign-in help');
                $actionLabel = 'Compose';
            }
        } elseif ($key === 'phone') {
            $phoneHref = preg_replace('/[^\d+]/', '', $channelValue) ?? '';

            if (preg_match('/\d/', $phoneHref) === 1) {
                $href = 'tel:' . $phoneHref;
                $actionLabel = 'Call';
            }
        } else {
            $href = $safeHttpUrl($channelValue);
        }

        $channelRows[] = [
            'key'          => $key,
            'label'        => $label,
            'value'        => $channelValue,
            'href'         => $href,
            'action_label' => $actionLabel,
            'icon'         => $channelMeta[$key]['icon'] ?? 'bi-link-45deg',
            'description'  => $channelMeta[$key]['description'] ?? '',
            'external'     => $channelMeta[$key]['external'] ?? true,
        ];
    }

    // Two channels that point to the same destination create duplicate choices
    // on the public chooser and leave one of them stale after the other changes.
    $destinationGroups = [];
    foreach (['contact_page', 'facebook', 'messenger'] as $urlKey) {
        $url = trim($channelValues[$urlKey] ?? '');

        if ($url === '') {
            continue;
        }

        $normalized = strtolower(rtrim($url, '/'));

        if ($normalized !== '') {
            $destinationGroups[$normalized][] = $urlKey;
        }
    }

    $duplicateNotes   = [];
    $duplicateMessages = [];

    foreach ($destinationGroups as $group) {
        if (count($group) < 2) {
            continue;
        }

        $groupLabels = array_map(
            static fn (string $key): string => $channelLabels[$key] ?? $key,
            $group
        );

        $duplicateMessages[] = implode(' and ', $groupLabels)
            . ' point to the same destination. Keep one, or make the links different.';

        foreach ($group as $key) {
            $others = array_values(array_diff($groupLabels, [$channelLabels[$key] ?? $key]));
            $duplicateNotes[$key] = 'Same destination as ' . implode(', ', $others) . '.';
        }
    }

    $duplicateSummary = implode(' ', $duplicateMessages);
    $facebookShareUrl = str_contains(strtolower((string) $channelValues['facebook']), 'facebook.com/share/')
        || str_contains(strtolower((string) $channelValues['facebook']), 'mibextid=');
    $facebookShareWarning = $facebookShareUrl
        ? 'This looks like a Facebook share link. Use your page’s canonical URL instead so the link stays stable.'
        : '';

    $previewChannelData = [];
    foreach ($channelRows as $row) {
        $previewChannelData[$row['key']] = [
            'label' => $row['label'],
            'icon'  => $row['icon'],
        ];
    }

    $activeChannels   = array_values(array_filter(
        $channelRows,
        static fn (array $row): bool => $row['value'] !== ''
    ));
    $activeChannelKeys = array_column($activeChannels, 'key');
    $preferred          = $contactValue('preferred');
    $preferredIsActive  = $preferred !== '' && in_array($preferred, $activeChannelKeys, true);
    $preferredLabel     = $preferredIsActive ? ($channelLabels[$preferred] ?? $preferred) : '';
    $preferredRow       = null;

    if ($preferredIsActive) {
        foreach ($channelRows as $row) {
            if ($row['key'] === $preferred) {
                $preferredRow = $row;
                break;
            }
        }
    }

    $activeCount = count($activeChannels);

    if ($preferredIsActive) {
        $previewMode = 'preferred';
    } elseif ($activeCount === 1) {
        $previewMode = 'single';
    } elseif ($activeCount > 1) {
        $previewMode = 'chooser';
    } else {
        $previewMode = 'none';
    }

    $previewChannel = $preferredIsActive
        ? $preferredRow
        : ($activeCount === 1 ? $activeChannels[0] : null);

    $value = static fn (string $field, string $default = ''): string => (string) old($field, $default);
    $errorClass = static fn (string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
    $errorText = static function (string $field) use ($errors): string {
        return isset($errors[$field]) ? (string) $errors[$field] : '';
    };

    $updatedLabel = '';
    if (! empty($contact['updated_at'])) {
        $updatedTimestamp = strtotime((string) $contact['updated_at']);
        if ($updatedTimestamp !== false) {
            $updatedLabel = date('M j, Y g:i A', $updatedTimestamp);
        }
    }

    $updatedBy = trim((string) ($contact['updated_by_name'] ?? ''));
    $updatedBy = $updatedBy !== '' ? $updatedBy : 'Administrator';
?>
<div class="sc-page">
    <div class="sc-header">
        <div class="sc-header-main">
            <div class="sc-header-icon" aria-hidden="true">
                <i class="bi bi-person-lines-fill"></i>
            </div>
            <div>
                <h1 class="sc-title">Support Contact</h1>
                <p class="sc-subtitle">
                    Choose the public helpdesk details shown on the sign-in and account recovery screens.
                    This page publishes contact links only — never passwords, API keys, or recovery codes.
                </p>
                <?php if ($hasSaved): ?>
                    <p class="sc-live-meta">
                        Last published <strong><?= esc($updatedLabel !== '' ? $updatedLabel : 'recently') ?></strong>
                        by <strong><?= esc($updatedBy) ?></strong>.
                    </p>
                <?php else: ?>
                    <p class="sc-live-meta">Public pages are showing fallback details until you publish shared settings.</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="sc-header-actions">
            <span class="sc-live <?= esc($liveStateClass, 'attr') ?>">
                <span class="sc-live-dot" aria-hidden="true"></span>
                <?= esc($liveStateLabel) ?>
            </span>
            <a class="btn btn-light border btn-sm sc-header-preview" href="#scUserPreview">
                <i class="bi bi-eye me-1" aria-hidden="true"></i>Preview user view
            </a>
        </div>
    </div>

    <?php if ($loadError !== ''): ?>
        <div class="alert alert-danger border-0 shadow-sm" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-database-exclamation fs-5" aria-hidden="true"></i>
                <div>
                    <div class="fw-bold">The support contact settings are not available.</div>
                    <div class="small mt-1"><?= esc($loadError) ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (! $hasSaved && ! $isEditing): ?>
        <div class="alert alert-info border-0 shadow-sm" role="status">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-info-circle fs-5" aria-hidden="true"></i>
                <div>
                    <div class="fw-bold">No shared settings have been saved yet.</div>
                    <div class="small mt-1">
                        The public pages are using fallback details. Use Edit to publish a shared contact identity.
                    </div>
                </div>
            </div>
        </div>
    <?php elseif (! $hasSaved): ?>
        <div class="alert alert-info border-0 shadow-sm" role="status">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-info-circle fs-5" aria-hidden="true"></i>
                <div>
                    <div class="fw-bold">You are setting up the shared public contact details.</div>
                    <div class="small mt-1">
                        The fields below are prefilled from the current fallback. Saving creates the shared record
                        that the sign-in and recovery pages will use from then on.
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger border-0 shadow-sm sc-error-summary" id="supportContactErrors"
             tabindex="-1" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill fs-5" aria-hidden="true"></i>
                <div>
                    <div class="fw-bold">Please correct the following:</div>
                    <ul class="mb-0 mt-1 ps-3 small">
                        <?php foreach ($errors as $error): ?>
                            <li><?= esc((string) $error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <?php if ($isEditing): ?>
                <div class="card sc-card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                            <div>
                                <h5 class="mb-1">Public contact details</h5>
                                <p class="small text-muted mb-0">
                                    Only the channels you fill in are shown. Empty channels are hidden.
                                </p>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <span class="sc-dirty-badge" id="scDirtyBadge" hidden>
                                    <i class="bi bi-pencil" aria-hidden="true"></i>Unsaved changes
                                </span>
                                <?php if ($hasSaved): ?>
                                    <a class="btn btn-light border btn-sm flex-shrink-0"
                                       href="<?= base_url('settings/support-contact') ?>"
                                       data-sc-discard>
                                        Cancel
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form method="post"
                              action="<?= base_url('settings/support-contact') ?>"
                              id="supportContactForm">
                            <?= csrf_field() ?>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label sc-label" for="display_name">Display name</label>
                                    <input type="text"
                                           class="form-control<?= $errorClass('display_name') ?>"
                                           id="display_name"
                                           name="display_name"
                                           maxlength="120"
                                           autocomplete="name"
                                           value="<?= esc($value('display_name', $contactValue('name'))) ?>"
                                           placeholder="Helpdesk Administrator"
                                           aria-describedby="display_name_help">
                                    <div class="form-text" id="display_name_help">
                                        Shown on the recovery page beside the contact details.
                                    </div>
                                    <?php if ($errorText('display_name') !== ''): ?>
                                        <div class="invalid-feedback d-block"><?= esc($errorText('display_name')) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label sc-label" for="email">Email address</label>
                                    <input type="email"
                                           class="form-control<?= $errorClass('email') ?>"
                                           id="email"
                                           name="email"
                                           maxlength="191"
                                           autocomplete="email"
                                           autocapitalize="none"
                                           spellcheck="false"
                                           value="<?= esc($value('email', $contactValue('email'))) ?>"
                                           placeholder="helpdesk@gmail.com"
                                           aria-describedby="email_help">
                                    <div class="form-text" id="email_help">
                                        The public button opens Gmail Compose. Use a shared helpdesk inbox and
                                        double-check the spelling — this address is shown publicly.
                                    </div>
                                    <?php if ($errorText('email') !== ''): ?>
                                        <div class="invalid-feedback d-block"><?= esc($errorText('email')) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label sc-label" for="phone">Phone number</label>
                                    <input type="tel"
                                           class="form-control<?= $errorClass('phone') ?>"
                                           id="phone"
                                           name="phone"
                                           maxlength="40"
                                           autocomplete="tel"
                                           value="<?= esc($value('phone', $contactValue('phone'))) ?>"
                                           placeholder="+63 917 000 0000"
                                           aria-describedby="phone_help">
                                    <div class="form-text" id="phone_help">
                                        The call or text link uses the device's phone app. Include the country
                                        code if users may call from outside your area.
                                    </div>
                                    <?php if ($errorText('phone') !== ''): ?>
                                        <div class="invalid-feedback d-block"><?= esc($errorText('phone')) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label sc-label" for="preferred_channel">Preferred channel</label>
                                    <select class="form-select<?= $errorClass('preferred_channel') ?>"
                                            id="preferred_channel"
                                            name="preferred_channel"
                                            aria-describedby="preferred_channel_help">
                                        <option value="">Automatic (direct or chooser)</option>
                                        <?php foreach ($channelLabels as $key => $label): ?>
                                            <option value="<?= esc($key, 'attr') ?>"
                                                <?= $value('preferred_channel', $contactValue('preferred')) === $key ? 'selected' : '' ?>>
                                                <?= esc($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text" id="preferred_channel_help">
                                        A preferred channel opens directly. Leave blank to keep the one-link / chooser behavior.
                                    </div>
                                    <?php if ($errorText('preferred_channel') !== ''): ?>
                                        <div class="invalid-feedback d-block"><?= esc($errorText('preferred_channel')) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-12">
                                    <hr class="my-1">
                                    <div class="sc-label mt-2">Public links</div>
                                    <div class="sc-inline-warning" id="scDuplicateSummary" role="status"
                                         <?= $duplicateSummary === '' ? 'hidden' : '' ?>>
                                        <i class="bi bi-exclamation-triangle mt-1" aria-hidden="true"></i>
                                        <div id="scDuplicateSummaryText"><?= esc($duplicateSummary) ?></div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label sc-label" for="contact_page_url">Contact page URL</label>
                                    <input type="url"
                                           class="form-control<?= $errorClass('contact_page_url') ?>"
                                           id="contact_page_url"
                                           name="contact_page_url"
                                           maxlength="500"
                                           autocomplete="url"
                                           spellcheck="false"
                                           value="<?= esc($value('contact_page_url', $contactValue('contactPage'))) ?>"
                                           placeholder="https://example.com/contact"
                                           aria-describedby="contact_page_url_help">
                                    <div class="form-text" id="contact_page_url_help">
                                        A full public page where users can reach the helpdesk.
                                    </div>
                                    <?php if ($errorText('contact_page_url') !== ''): ?>
                                        <div class="invalid-feedback d-block"><?= esc($errorText('contact_page_url')) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label sc-label" for="facebook_url">Facebook page URL</label>
                                    <input type="url"
                                           class="form-control<?= $errorClass('facebook_url') ?>"
                                           id="facebook_url"
                                           name="facebook_url"
                                           maxlength="500"
                                           autocomplete="url"
                                           spellcheck="false"
                                           value="<?= esc($value('facebook_url', $contactValue('facebook'))) ?>"
                                           placeholder="https://www.facebook.com/yourpage"
                                           aria-describedby="facebook_url_help">
                                    <div class="form-text" id="facebook_url_help">
                                        Opens the official Facebook page in a new tab.
                                    </div>
                                    <div class="sc-inline-warning" id="scFacebookShareWarning" role="status"
                                         <?= $facebookShareWarning === '' ? 'hidden' : '' ?>>
                                        <i class="bi bi-link-45deg mt-1" aria-hidden="true"></i>
                                        <div id="scFacebookShareWarningText"><?= esc($facebookShareWarning) ?></div>
                                    </div>
                                    <?php if ($errorText('facebook_url') !== ''): ?>
                                        <div class="invalid-feedback d-block"><?= esc($errorText('facebook_url')) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label sc-label" for="messenger_url">Messenger URL</label>
                                    <input type="url"
                                           class="form-control<?= $errorClass('messenger_url') ?>"
                                           id="messenger_url"
                                           name="messenger_url"
                                           maxlength="500"
                                           autocomplete="url"
                                           spellcheck="false"
                                           value="<?= esc($value('messenger_url', $contactValue('messenger'))) ?>"
                                           placeholder="https://m.me/yourpage"
                                           aria-describedby="messenger_url_help">
                                    <div class="form-text" id="messenger_url_help">
                                        Opens the Messenger conversation in a new tab.
                                    </div>
                                    <?php if ($errorText('messenger_url') !== ''): ?>
                                        <div class="invalid-feedback d-block"><?= esc($errorText('messenger_url')) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-12">
                                    <div class="sc-form-note">
                                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                        <div>
                                            These details are published publicly. Never put passwords, API keys,
                                            App Passwords, or recovery codes here. Integration secrets belong in
                                            <code>.env</code> or the dedicated encrypted settings page.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <?php if (isset($errors['channels'])): ?>
                                <div class="alert alert-danger border-0 small mt-3 mb-0" role="alert">
                                    <?= esc((string) $errors['channels']) ?>
                                </div>
                            <?php endif; ?>

                            <div class="sc-form-actions">
                                <div class="sc-form-actions-copy">
                                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                                    <span>Publishing updates the sign-in and recovery pages immediately.</span>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <?php if ($hasSaved): ?>
                                        <a class="btn btn-light border" href="<?= base_url('settings/support-contact') ?>"
                                           data-sc-discard>Cancel</a>
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-primary px-4 fw-bold" id="scPublishButton">
                                        <span class="spinner-border spinner-border-sm me-1 d-none"
                                              data-sc-spinner aria-hidden="true"></span>
                                        <i class="bi bi-check2-circle me-1" data-sc-submit-icon aria-hidden="true"></i>
                                        <span data-sc-submit-label>Publish changes</span>
                                    </button>
                                </div>
                            </div>
                        </form>

                        <?php if ($hasSaved): ?>
                            <div class="sc-danger-zone">
                                <h6 class="text-danger">Reset to fallback</h6>
                                <p>
                                    Remove the saved record and let the public pages use the <code>.env</code>
                                    values or the first active administrator again.
                                </p>
                                <button type="button" class="btn btn-outline-danger btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#resetSupportContactModal">
                                    <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Remove saved settings
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="card sc-card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                            <div>
                                <h5 class="mb-1">Public contact details</h5>
                                <p class="small text-muted mb-0">
                                    These are the channels users see when they need help signing in.
                                </p>
                            </div>
                            <a class="btn btn-primary btn-sm flex-shrink-0"
                               href="<?= base_url('settings/support-contact?edit=1') ?>">
                                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit
                            </a>
                        </div>

                        <div class="sc-identity-summary">
                            <span class="sc-label mb-0">Public display name</span>
                            <span class="sc-identity-name"><?= esc($displayName !== '' ? $displayName : 'Not set') ?></span>
                        </div>

                        <?php if ($duplicateSummary !== '' || $facebookShareWarning !== ''): ?>
                            <div class="sc-inline-warning" role="status">
                                <i class="bi bi-exclamation-triangle mt-1" aria-hidden="true"></i>
                                <div>
                                    <?php if ($duplicateSummary !== ''): ?>
                                        <div><?= esc($duplicateSummary) ?></div>
                                    <?php endif; ?>
                                    <?php if ($facebookShareWarning !== ''): ?>
                                        <div class="<?= $duplicateSummary !== '' ? 'mt-1' : '' ?>"><?= esc($facebookShareWarning) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="sc-channel-list">
                            <?php foreach ($channelRows as $row): ?>
                                <?php $isReady = $row['value'] !== ''; ?>
                                <div class="sc-channel <?= $isReady ? '' : 'is-empty' ?>">
                                    <span class="sc-channel-icon" aria-hidden="true">
                                        <i class="bi <?= esc($row['icon'], 'attr') ?>"></i>
                                    </span>
                                    <div class="sc-channel-copy">
                                        <div class="sc-channel-label">
                                            <?= esc($row['label']) ?>
                                            <?php if ($preferredIsActive && $preferred === $row['key']): ?>
                                                <span class="sc-chip sc-chip--preferred">
                                                    <i class="bi bi-star-fill" aria-hidden="true"></i>Preferred
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($isReady): ?>
                                            <div class="sc-channel-value"><?= esc($row['value']) ?></div>
                                            <?php if (isset($duplicateNotes[$row['key']])): ?>
                                                <div class="sc-channel-note sc-channel-note--warning">
                                                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                                                    <span><?= esc($duplicateNotes[$row['key']]) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="sc-channel-value is-placeholder">Not configured</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="sc-channel-actions">
                                        <?php if ($isReady && $row['href'] !== ''): ?>
                                            <a class="sc-channel-action"
                                               href="<?= esc($row['href']) ?>"
                                               <?= $row['external'] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                                               aria-label="<?= esc($row['action_label'] . ' ' . $row['label'], 'attr') ?><?= $row['external'] ? ' (opens in a new tab)' : '' ?>">
                                                <i class="bi <?= $row['external'] ? 'bi-box-arrow-up-right' : 'bi-arrow-up-right' ?>" aria-hidden="true"></i>
                                                <span><?= esc($row['action_label']) ?></span>
                                            </a>
                                        <?php endif; ?>
                                        <span class="sc-chip <?= $isReady ? 'sc-chip--ready' : 'sc-chip--empty' ?>">
                                            <?= $isReady ? 'Live' : 'Off' ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="sc-preference-box">
                            <i class="bi bi-signpost-split" aria-hidden="true"></i>
                            <div>
                                <div class="sc-preference-title">Login shortcut</div>
                                <div class="sc-preference-copy">
                                    <?php if ($preferredIsActive): ?>
                                        Contact admin opens <?= esc($preferredLabel) ?> directly.
                                    <?php elseif ($activeCount === 1): ?>
                                        Contact admin opens <?= esc($activeChannels[0]['label']) ?> directly.
                                    <?php elseif ($activeCount > 1): ?>
                                        Contact admin opens a chooser with <?= (int) $activeCount ?> available channels.
                                    <?php else: ?>
                                        No channel is configured, so the sign-in page shows the generic contact message.
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="card sc-card" id="scUserPreview">
                <div class="card-body">
                    <div class="sc-preview-head">
                        <h6 class="mb-0">What users see</h6>
                        <span class="sc-preview-badge">Preview only</span>
                    </div>
                    <div class="sc-preview">
                        <p class="sc-preview-eyebrow">Traffic System</p>
                        <p class="sc-preview-lead">Have trouble logging in?</p>

                        <span class="sc-preview-action <?= $previewMode === 'none' ? 'is-muted' : '' ?>"
                              id="scPreviewAction">
                            <i class="bi <?= esc($previewMode === 'none' ? 'bi-person-badge' : ($previewChannel['icon'] ?? 'bi-chat-dots'), 'attr') ?>"
                               id="scPreviewIcon" aria-hidden="true"></i>
                            <span id="scPreviewActionLabel"><?= $previewMode === 'none' ? 'Contact your administrator' : 'Contact admin' ?></span>
                        </span>

                        <p class="sc-preview-copy" id="scPreviewCopy">
                            <?php if ($previewMode === 'preferred'): ?>
                                Opens <?= esc($preferredLabel) ?> directly. Users do not need to choose from the other channels.
                            <?php elseif ($previewMode === 'single'): ?>
                                Opens <?= esc($previewChannel['label'] ?? 'the only channel') ?> directly because it is the only configured channel.
                            <?php elseif ($previewMode === 'chooser'): ?>
                                Opens a chooser with the configured channels. Set a preferred channel above to skip the chooser.
                            <?php else: ?>
                                No contact channel is available. Add at least one public channel above.
                            <?php endif; ?>
                        </p>
                    </div>
                    <p class="sc-preview-note">
                        This mirrors the contact area on the sign-in page. The public page applies the same
                        preferred-channel rules.
                    </p>
                </div>
            </div>

            <div class="card sc-card mt-4">
                <div class="card-body">
                    <h6 class="mb-2">How the contact button works</h6>
                    <ol class="sc-help">
                        <li>One configured channel opens directly from Contact admin.</li>
                        <li>Several channels open the contact chooser modal.</li>
                        <li>A preferred channel opens directly, even when others exist.</li>
                    </ol>
                    <details class="sc-disclosure">
                        <summary>Privacy and security</summary>
                        <p>
                            These details are public. Never put passwords, API keys, App Passwords, or
                            one-time recovery codes here. Password-recovery email uses a separate system
                            sender.
                        </p>
                    </details>
                </div>
            </div>

            <div class="card sc-card mt-4">
                <div class="card-body">
                    <h6 class="mb-2">Password recovery email</h6>
                    <p class="small text-muted mb-3">
                        Recovery codes use a different sender from the public help channels. Manage that
                        sender separately on the Password Recovery Email page.
                    </p>
                    <a class="sc-system-link" href="<?= base_url('email-delivery') ?>">
                        Open Password Recovery Email <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($hasSaved): ?>
    <div class="modal fade" id="resetSupportContactModal" tabindex="-1"
         aria-labelledby="resetSupportContactModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="resetSupportContactModalTitle">Remove saved support contact settings?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0 small text-muted">
                        The public pages will stop using this shared record and fall back to the
                        <code>.env</code> contact values or the first active administrator. You can save
                        the form again at any time.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <form method="post" action="<?= base_url('settings/support-contact/reset') ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger fw-bold">
                            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Remove settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="application/json" id="scChannelData"><?= json_encode($previewChannelData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script>
    (function () {
        const errorSummary = document.getElementById('supportContactErrors');
        if (errorSummary) {
            errorSummary.focus();
        }

        const form = document.getElementById('supportContactForm');
        const preview = document.getElementById('scUserPreview');

        if (!form || !preview) {
            return;
        }

        const channelDataNode = document.getElementById('scChannelData');
        let channelData = {};

        try {
            channelData = JSON.parse(channelDataNode ? channelDataNode.textContent : '{}') || {};
        } catch (e) {
            channelData = {};
        }

        const fields = {
            contact_page: 'contact_page_url',
            facebook: 'facebook_url',
            messenger: 'messenger_url',
            email: 'email',
            phone: 'phone'
        };
        const urlChannels = [
            { key: 'contact_page', field: 'contact_page_url' },
            { key: 'facebook', field: 'facebook_url' },
            { key: 'messenger', field: 'messenger_url' }
        ];
        const previewAction = document.getElementById('scPreviewAction');
        const previewIcon = document.getElementById('scPreviewIcon');
        const previewLabel = document.getElementById('scPreviewActionLabel');
        const previewCopy = document.getElementById('scPreviewCopy');
        const duplicateSummary = document.getElementById('scDuplicateSummary');
        const duplicateSummaryText = document.getElementById('scDuplicateSummaryText');
        const shareWarning = document.getElementById('scFacebookShareWarning');
        const shareWarningText = document.getElementById('scFacebookShareWarningText');
        const dirtyBadge = document.getElementById('scDirtyBadge');
        const submitButton = document.getElementById('scPublishButton');
        const submitSpinner = submitButton ? submitButton.querySelector('[data-sc-spinner]') : null;
        const submitIcon = submitButton ? submitButton.querySelector('[data-sc-submit-icon]') : null;
        const submitLabel = submitButton ? submitButton.querySelector('[data-sc-submit-label]') : null;
        let dirty = false;
        let submitting = false;

        const value = (name) => {
            const field = form.elements.namedItem(name);
            return field ? String(field.value || '').trim() : '';
        };
        const channelLabel = (key) => (channelData[key] && channelData[key].label) || key;
        const channelIcon = (key) => (channelData[key] && channelData[key].icon) || 'bi-chat-dots';
        const activeChannels = () => Object.keys(fields)
            .map((key) => ({ key: key, label: channelLabel(key), icon: channelIcon(key), value: value(fields[key]) }))
            .filter((channel) => channel.value !== '');

        const updatePreview = () => {
            if (!previewAction || !previewCopy || !previewLabel || !previewIcon) {
                return;
            }

            const active = activeChannels();
            const preferredKey = value('preferred_channel');
            const preferred = active.find((channel) => channel.key === preferredKey);
            let icon = 'bi-person-badge';
            let label = 'Contact your administrator';
            let copy = 'No contact channel is available. Add at least one public channel above.';
            let muted = active.length === 0;

            if (preferred) {
                icon = preferred.icon;
                label = 'Contact admin';
                copy = 'Opens ' + preferred.label + ' directly. Users do not need to choose from the other channels.';
                muted = false;
            } else if (active.length === 1) {
                icon = active[0].icon;
                label = 'Contact admin';
                copy = 'Opens ' + active[0].label + ' directly because it is the only configured channel.';
                muted = false;
            } else if (active.length > 1) {
                icon = 'bi-chat-dots';
                label = 'Contact admin';
                copy = 'Opens a chooser with ' + active.length + ' channels. Set a preferred channel above to skip the chooser.';
                muted = false;
            }

            previewAction.classList.toggle('is-muted', muted);
            previewIcon.className = 'bi ' + icon;
            previewLabel.textContent = label;
            previewCopy.textContent = copy;
        };

        const updateWarnings = () => {
            const groups = new Map();

            urlChannels.forEach((channel) => {
                const raw = value(channel.field).replace(/\/+$/, '').toLowerCase();

                if (raw === '') {
                    return;
                }

                if (!groups.has(raw)) {
                    groups.set(raw, []);
                }

                groups.get(raw).push(channel.key);
            });

            const messages = [];

            groups.forEach((keys) => {
                if (keys.length < 2) {
                    return;
                }

                messages.push(
                    keys.map(channelLabel).join(' and ')
                    + ' point to the same destination. Keep one, or make the links different.'
                );
            });

            if (duplicateSummary) {
                duplicateSummary.hidden = messages.length === 0;
                if (duplicateSummaryText) {
                    duplicateSummaryText.textContent = messages.join(' ');
                }
            }

            if (shareWarning) {
                const facebookUrl = value('facebook_url').toLowerCase();
                const looksShared = facebookUrl.includes('facebook.com/share/')
                    || facebookUrl.includes('mibextid=');

                shareWarning.hidden = !looksShared;
                if (shareWarningText) {
                    shareWarningText.textContent = looksShared
                        ? 'This looks like a Facebook share link. Use your page’s canonical URL instead so the link stays stable.'
                        : '';
                }
            }
        };

        const markDirty = () => {
            if (dirty) {
                return;
            }

            dirty = true;
            if (dirtyBadge) {
                dirtyBadge.hidden = false;
            }
        };

        const handleChange = () => {
            markDirty();
            updatePreview();
            updateWarnings();
        };

        form.addEventListener('input', handleChange);
        form.addEventListener('change', handleChange);

        // On a validation return the form holds the attempted values while the
        // preview was rendered from the saved record. Sync it once on load.
        updatePreview();
        updateWarnings();

        if (typeof window.addEventListener === 'function') {
            window.addEventListener('beforeunload', function (event) {
                if (!dirty || submitting) {
                    return;
                }

                event.preventDefault();
                event.returnValue = '';
            });
        }

        // In-place navigation swaps the page without firing beforeunload, so
        // guard links that would leave an unpublished edit behind.
        document.addEventListener('click', function (event) {
            if (!dirty || submitting) {
                return;
            }

            const link = event.target && event.target.closest ? event.target.closest('a[href]') : null;

            if (!link || link.target === '_blank') {
                return;
            }

            const href = link.getAttribute('href') || '';

            if (href === '' || href.charAt(0) === '#') {
                return;
            }

            const discard = link.hasAttribute('data-sc-discard');
            event.preventDefault();
            event.stopImmediatePropagation();

            const proceed = () => {
                dirty = false;
                window.location.assign(link.href);
            };

            if (typeof window.AppConfirm === 'function') {
                window.AppConfirm({
                    icon: 'question',
                    title: discard ? 'Discard unpublished changes?' : 'Leave this page?',
                    text: discard
                        ? 'Your edits will not be saved.'
                        : 'You have unpublished changes. Leaving now will discard them.',
                    confirmButtonText: discard ? 'Discard changes' : 'Leave page',
                    cancelButtonText: 'Keep editing'
                }).then(function (result) {
                    if (result && result.isConfirmed) {
                        proceed();
                    }
                });
            } else if (window.confirm('Discard unpublished changes?')) {
                proceed();
            }
        }, true);

        form.addEventListener('submit', function () {
            if (submitting) {
                return;
            }

            submitting = true;
            dirty = false;

            if (dirtyBadge) {
                dirtyBadge.hidden = true;
            }

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.setAttribute('aria-busy', 'true');
            }

            if (submitSpinner) {
                submitSpinner.classList.remove('d-none');
            }

            if (submitIcon) {
                submitIcon.classList.add('d-none');
            }

            if (submitLabel) {
                submitLabel.textContent = 'Publishing…';
            }
        });
    })();
</script>
<?= $this->endSection() ?>
