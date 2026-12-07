<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Password Requests - Admin<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .pr-page {
        width: min(100%, 1180px);
        margin: 0 auto;
        padding: 0.25rem 0 2.5rem;
    }

    .pr-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.35rem;
    }

    .pr-header-main {
        display: flex;
        align-items: flex-start;
        gap: 0.95rem;
        min-width: 0;
    }

    .pr-header-icon {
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

    .pr-title {
        margin: 0;
        font-size: 1.45rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: var(--bs-body-color);
    }

    .pr-subtitle {
        margin: 0.25rem 0 0;
        max-width: 68ch;
        color: var(--bs-secondary-color);
        font-size: 0.9rem;
        line-height: 1.55;
    }

    .pr-count {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.4rem 0.7rem;
        border-radius: 999px;
        background: rgba(var(--brand-rgb), 0.1);
        color: var(--brand-primary);
        font-size: 0.78rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .pr-card {
        background: var(--bs-body-bg);
        border: 1px solid var(--bs-border-color);
        border-radius: 16px;
        box-shadow: 0 8px 30px rgba(15, 23, 42, 0.04);
    }

    .pr-card--pending {
        border-color: rgba(245, 158, 11, 0.35);
        box-shadow: 0 10px 32px rgba(245, 158, 11, 0.08);
    }

    .pr-card-body {
        padding: 1.15rem 1.25rem;
    }

    .pr-account {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        min-width: 0;
    }

    .pr-avatar {
        display: inline-flex;
        flex: 0 0 44px;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border-radius: 14px;
        background: rgba(var(--brand-rgb), 0.12);
        color: var(--brand-primary);
        font-weight: 800;
        font-size: 1rem;
    }

    .pr-name {
        margin: 0;
        font-weight: 800;
        font-size: 0.98rem;
        color: var(--bs-body-color);
        overflow-wrap: anywhere;
    }

    .pr-meta {
        margin: 0.2rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.8rem;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .pr-status {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.28rem 0.6rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .pr-status--pending  { background: rgba(245, 158, 11, 0.14); color: #b45309; }
    .pr-status--approved { background: rgba(34, 197, 94, 0.14); color: #15803d; }
    .pr-status--completed{ background: rgba(59, 130, 246, 0.14); color: #1d4ed8; }
    .pr-status--declined { background: rgba(100, 116, 139, 0.14); color: #475569; }
    .pr-status--expired  { background: rgba(239, 68, 68, 0.12); color: #b91c1c; }

    .pr-note {
        display: flex;
        align-items: flex-start;
        gap: 0.55rem;
        padding: 0.85rem 0.95rem;
        border-radius: 12px;
        background: var(--bs-tertiary-bg);
        color: var(--bs-secondary-color);
        font-size: 0.82rem;
        line-height: 1.55;
    }

    .pr-verify {
        padding: 0.85rem 0.95rem;
        border: 1px dashed rgba(245, 158, 11, 0.5);
        border-radius: 12px;
        background: rgba(245, 158, 11, 0.06);
    }

    .pr-verify .form-check-label {
        font-size: 0.82rem;
        line-height: 1.5;
        color: var(--bs-body-color);
    }

    .pr-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.55rem;
    }

    .pr-history {
        overflow: hidden;
    }

    .pr-history table {
        margin-bottom: 0;
        font-size: 0.84rem;
    }

    .pr-history thead th {
        background: var(--bs-tertiary-bg);
        color: var(--bs-secondary-color);
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .pr-history td {
        vertical-align: middle;
    }

    .pr-actions-col,
    .pr-actions-cell {
        text-align: right;
        white-space: nowrap;
    }

    .pr-actions-cell .btn {
        --bs-btn-padding-y: 0.25rem;
        --bs-btn-padding-x: 0.5rem;
        --bs-btn-font-size: 0.78rem;
    }

    .pr-detail-toggle i {
        transition: transform 0.18s ease;
    }

    .pr-detail-toggle[aria-expanded="true"] i {
        transform: rotate(180deg);
    }

    .pr-detail-row[hidden] {
        display: none;
    }

    .pr-detail-row > td {
        padding: 0;
        border-top: 0;
        background: var(--bs-tertiary-bg);
    }

    .pr-detail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 0.85rem 1.25rem;
        padding: 0.95rem 1rem;
    }

    .pr-detail-label {
        display: block;
        color: var(--bs-secondary-color);
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }

    .pr-detail-value {
        display: block;
        margin-top: 0.15rem;
        color: var(--bs-body-color);
        font-size: 0.82rem;
        overflow-wrap: anywhere;
    }

    .pr-code {
        display: inline-block;
        padding: 0.45rem 0.7rem;
        border-radius: 8px;
        background: #0b1027;
        color: #fbbf24;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 1.05rem;
        font-weight: 800;
        letter-spacing: 0.12em;
    }

    .pr-empty {
        padding: 2.5rem 1.25rem;
        text-align: center;
        color: var(--bs-secondary-color);
    }

    .pr-empty i {
        display: block;
        margin-bottom: 0.65rem;
        font-size: 2.2rem;
        opacity: 0.45;
    }

    .pr-search-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.55rem;
        margin: -0.35rem 0 1.25rem;
    }

    .pr-search-field {
        position: relative;
        flex: 1 1 320px;
        max-width: 540px;
    }

    .pr-search-field > i {
        position: absolute;
        top: 50%;
        left: 0.95rem;
        z-index: 2;
        transform: translateY(-50%);
        color: var(--bs-secondary-color);
        pointer-events: none;
    }

    .pr-search-field .form-control {
        min-height: 42px;
        padding-left: 2.45rem;
        border-radius: 10px;
    }

    .pr-search-bar .btn {
        min-height: 42px;
    }

    .pr-search-hint {
        flex-basis: 100%;
        margin: 0;
        color: var(--bs-secondary-color);
        font-size: 0.76rem;
        line-height: 1.45;
    }

    .pr-pagination {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.85rem 1rem;
        border-top: 1px solid var(--bs-border-color);
    }

    .pr-pagination .page-link {
        border-radius: 8px;
    }

    .pr-pagination .page-item + .page-item .page-link {
        margin-left: 0.22rem;
    }

    .pr-pagination--standalone {
        padding: 0.75rem 0 0;
        border-top: 0;
    }

    @media (max-width: 575.98px) {
        .pr-header {
            flex-direction: column;
        }

        .pr-card-body {
            padding: 1rem;
        }

        .pr-actions .btn {
            flex: 1 1 auto;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$routePath = static function (string $route): string {
    $path = parse_url(base_url($route), PHP_URL_PATH);

    return is_string($path) && $path !== '' ? $path : '/' . ltrim($route, '/');
};

$requestsPath = $routePath('password-reset-requests');
$usersPath    = $routePath('users');
$displayName  = static function (array $person, bool $includeMiddle = false): string {
    if (function_exists('user_full_name')) {
        return user_full_name($person, $includeMiddle);
    }

    $parts = array_filter([
        trim((string) ($person['firstname'] ?? '')),
        $includeMiddle ? trim((string) ($person['middle_initial'] ?? '')) : '',
        trim((string) ($person['lastname'] ?? '')),
        trim((string) ($person['name_suffix'] ?? '')),
    ], static fn (string $part): bool => $part !== '');

    return trim((string) preg_replace('/\s+/', ' ', implode(' ', $parts)));
};
$statusLabels = [
    'pending'   => 'Pending review',
    'approved'  => 'Approved',
    'completed' => 'Completed',
    'declined'  => 'Declined',
    'expired'   => 'Expired',
];
$sourceLabels = [
    'self_service' => 'Forgot Password page',
    'admin'        => 'Generated by an administrator',
];
$timeOrDash = static function ($value): string {
    $value = trim((string) ($value ?? ''));

    return $value === '' ? '—' : \App\Libraries\RecoveryCodeService::displayTime($value);
};
$warningFlash = session()->getFlashdata('warning');

$search            = (string) ($search ?? '');
$pendingCount      = (int) ($pendingCount ?? 0);
$pendingMatches    = (int) ($pendingMatches ?? $pendingCount);
$pendingPage       = max(1, (int) ($pendingPage ?? 1));
$pendingPerPage    = max(1, (int) ($pendingPerPage ?? 10));
$pendingTotalPages = max(1, (int) ($pendingTotalPages ?? 1));
$pendingStart      = $pendingMatches === 0 ? 0 : (($pendingPage - 1) * $pendingPerPage) + 1;
$pendingEnd        = min($pendingMatches, $pendingPage * $pendingPerPage);
$historyTotal      = (int) ($historyTotal ?? 0);
$historyPage       = max(1, (int) ($historyPage ?? 1));
$historyPerPage    = max(1, (int) ($historyPerPage ?? 20));
$historyTotalPages = max(1, (int) ($historyTotalPages ?? 1));
$historyStart      = $historyTotal === 0 ? 0 : (($historyPage - 1) * $historyPerPage) + 1;
$historyEnd        = min($historyTotal, $historyPage * $historyPerPage);
$searchParam       = $search !== '' ? '?q=' . rawurlencode($search) : '';
$refreshUrl        = $requestsPath . $searchParam;
$pageQuery         = static function (array $query): array {
    return array_filter($query, static fn ($value): bool => $value !== null && $value !== '');
};
$pendingPageUrl    = static function (int $page) use ($requestsPath, $search, $pageQuery): string {
    $query = $pageQuery([
        'q'            => $search,
        'pending_page' => $page > 1 ? $page : null,
    ]);

    return $requestsPath . ($query === [] ? '' : '?' . http_build_query($query)) . '#pendingRequestsHeading';
};
$pageUrl           = static function (int $page) use ($requestsPath, $search, $pageQuery): string {
    $query = $pageQuery([
        'q'    => $search,
        'page' => $page > 1 ? $page : null,
    ]);

    return $requestsPath . ($query === [] ? '' : '?' . http_build_query($query)) . '#requestHistoryHeading';
};
$firstPendingPage = max(1, min($pendingPage - 2, max(1, $pendingTotalPages - 4)));
$lastPendingPage  = min($pendingTotalPages, $firstPendingPage + 4);
$firstHistoryPage = max(1, min($historyPage - 2, max(1, $historyTotalPages - 4)));
$lastHistoryPage  = min($historyTotalPages, $firstHistoryPage + 4);
?>

<div class="pr-page">
    <header class="pr-header">
        <div class="pr-header-main">
            <div class="pr-header-icon" aria-hidden="true">
                <i class="bi bi-shield-lock"></i>
            </div>
            <div>
                <h1 class="pr-title">Password Requests</h1>
                <p class="pr-subtitle">
                    Verify the requester's identity before approving. Approval creates a one-time code and sends it
                    only to the account's registered Gmail address.
                </p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="pr-count">
                <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                <?= $pendingCount ?> pending
            </span>
            <a class="btn btn-sm btn-outline-secondary" href="<?= esc($refreshUrl) ?>">
                <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Refresh
            </a>
        </div>
    </header>

    <form class="pr-search-bar" method="GET" action="<?= esc($requestsPath) ?>" role="search">
        <div class="pr-search-field">
            <label class="visually-hidden" for="requestSearch">Search password requests</label>
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" class="form-control" id="requestSearch" name="q"
                   value="<?= esc($search) ?>" maxlength="100"
                   placeholder="Search name, username, or Gmail address"
                   autocomplete="off" spellcheck="false">
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-search me-1" aria-hidden="true"></i>Search
        </button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-outline-secondary" href="<?= esc($requestsPath) ?>">
                <i class="bi bi-x-lg me-1" aria-hidden="true"></i>Clear
            </a>
        <?php endif; ?>
        <p class="pr-search-hint">
            Searches the account holder and the Gmail address recorded on the request. Pending requests stay visible first.
        </p>
    </form>

    <?php if ($warningFlash): ?>
        <div class="alert alert-warning border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i><?= esc($warningFlash) ?>
        </div>
    <?php endif; ?>

    <div class="alert <?= $mailStatus['configured'] ? 'alert-info' : 'alert-warning' ?> border-0 shadow-sm mb-4" role="status">
        <div class="d-flex align-items-start gap-2">
            <i class="bi <?= $mailStatus['configured'] ? 'bi-envelope-check' : 'bi-envelope-slash' ?> fs-5" aria-hidden="true"></i>
            <div class="small">
                <strong><?= $mailStatus['configured'] ? 'Recovery email is ready.' : 'Recovery email is not configured.' ?></strong>
                <?= esc($mailStatus['message']) ?>
                <?php if (! $mailStatus['configured']): ?>
                    <div class="mt-1">
                        <a class="alert-link fw-semibold" href="<?= base_url('email-delivery') ?>">Open Password Recovery Email</a>
                        to add the system Gmail address and its 16-character App Password. No code can be issued
                        until delivery is configured. Never put a personal Gmail password there.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <section aria-labelledby="pendingRequestsHeading" class="mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <h2 class="h6 fw-bold mb-0" id="pendingRequestsHeading">
                <i class="bi bi-hourglass-split me-1 text-warning" aria-hidden="true"></i>
                Waiting for verification
                <?php if ($search !== ''): ?>
                    <span class="text-muted fw-normal">(<?= $pendingMatches ?> matching)</span>
                <?php endif; ?>
            </h2>
            <a class="small text-decoration-none text-nowrap" href="<?= esc($usersPath) ?>">
                Open user directory <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
        </div>

        <?php
        $pending = array_values(array_filter(
            $requests,
            static fn (array $request): bool => (string) ($request['status'] ?? '') === 'pending'
        ));
        ?>

        <?php if ($pending === []): ?>
            <div class="pr-card pr-empty">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                <?php if ($search !== ''): ?>
                    <div class="fw-semibold text-body">No pending requests match this search.</div>
                    <div class="small mt-1">
                        <a href="<?= esc($requestsPath) ?>">Clear the search</a> to see the full queue.
                    </div>
                <?php else: ?>
                    <div class="fw-semibold text-body">No pending password requests.</div>
                    <div class="small mt-1">New requests from the Forgot Password page will appear here.</div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="d-grid gap-3">
                <?php foreach ($pending as $request): ?>
                    <?php
                    $requestId  = (int) ($request['id'] ?? 0);
                    $fullName   = $displayName($request);
                    $display    = $fullName !== '' ? $fullName : (string) ($request['username'] ?? 'Unknown user');
                    $initial    = strtoupper(substr((string) ($request['username'] ?? 'U'), 0, 1));
                    $approveUrl = $requestsPath . '/approve/' . $requestId;
                    $declineUrl = $requestsPath . '/decline/' . $requestId;
                    ?>
                    <article class="pr-card pr-card--pending" id="request-<?= $requestId ?>">
                        <div class="pr-card-body">
                            <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap mb-3">
                                <div class="pr-account">
                                    <div class="pr-avatar" aria-hidden="true"><?= esc($initial) ?></div>
                                    <div>
                                        <h3 class="pr-name"><?= esc($display) ?></h3>
                                        <p class="pr-meta mb-0">
                                            @<?= esc((string) ($request['username'] ?? '')) ?>
                                            &middot; <?= esc((string) ($request['account_email'] ?? $request['email'] ?? '')) ?>
                                        </p>
                                        <p class="pr-meta mb-0">
                                            Requested <?= esc(\App\Libraries\RecoveryCodeService::displayTime((string) ($request['requested_at'] ?? ''))) ?>
                                            &middot; Expires <?= esc(\App\Libraries\RecoveryCodeService::displayTime((string) ($request['expires_at'] ?? ''))) ?>
                                        </p>
                                    </div>
                                </div>
                                <span class="pr-status pr-status--pending">
                                    <i class="bi bi-hourglass-split" aria-hidden="true"></i> Pending review
                                </span>
                            </div>

                            <div class="pr-note mb-3">
                                <i class="bi bi-info-circle mt-0.5" aria-hidden="true"></i>
                                <div>
                                    Confirm the person is the account owner before approving. The code is valid for
                                    <?= (int) \App\Libraries\RecoveryCodeService::CODE_TTL_MINUTES ?> minutes,
                                    works once, and is sent only to the registered Gmail address.
                                </div>
                            </div>

                            <div class="row g-3 align-items-end">
                                <div class="col-12 col-lg-7">
                                    <form method="POST" action="<?= esc($approveUrl) ?>" class="pr-approve-form">
                                        <?= csrf_field() ?>
                                        <div class="pr-verify mb-3">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input" type="checkbox"
                                                       name="verified_identity" value="1"
                                                       id="verifiedIdentity<?= $requestId ?>" required
                                                       <?= $mailStatus['configured'] ? '' : 'disabled' ?>>
                                                <label class="form-check-label" for="verifiedIdentity<?= $requestId ?>">
                                                    I verified this person's identity and confirmed they asked to reset the password.
                                                </label>
                                            </div>
                                        </div>
                                        <div class="pr-actions">
                                            <button type="submit" class="btn btn-primary fw-semibold pr-approve-btn"
                                                    <?= $mailStatus['configured'] ? '' : 'disabled' ?>>
                                                <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                                                Approve &amp; email code
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary pr-clear-focus"
                                                    data-target="verifiedIdentity<?= $requestId ?>">
                                                Clear
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-12 col-lg-5">
                                    <form method="POST" action="<?= esc($declineUrl) ?>" class="pr-decline-form"
                                          data-username="<?= esc($display) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger w-100">
                                            <i class="bi bi-x-octagon me-1" aria-hidden="true"></i>
                                            Decline request
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($pendingTotalPages > 1): ?>
            <div class="pr-pagination pr-pagination--standalone">
                <div class="small text-muted">
                    Showing <?= number_format($pendingStart) ?>&ndash;<?= number_format($pendingEnd) ?>
                    of <?= number_format($pendingMatches) ?> pending
                </div>

                <nav aria-label="Pending password request pages">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $pendingPage <= 1 ? 'disabled' : '' ?>">
                            <?php if ($pendingPage <= 1): ?>
                                <span class="page-link" aria-disabled="true">Previous</span>
                            <?php else: ?>
                                <a class="page-link" href="<?= esc($pendingPageUrl($pendingPage - 1)) ?>" rel="prev">Previous</a>
                            <?php endif; ?>
                        </li>

                        <?php for ($page = $firstPendingPage; $page <= $lastPendingPage; $page++): ?>
                            <li class="page-item <?= $page === $pendingPage ? 'active' : '' ?>">
                                <?php if ($page === $pendingPage): ?>
                                    <span class="page-link" aria-current="page"><?= $page ?></span>
                                <?php else: ?>
                                    <a class="page-link" href="<?= esc($pendingPageUrl($page)) ?>"><?= $page ?></a>
                                <?php endif; ?>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= $pendingPage >= $pendingTotalPages ? 'disabled' : '' ?>">
                            <?php if ($pendingPage >= $pendingTotalPages): ?>
                                <span class="page-link" aria-disabled="true">Next</span>
                            <?php else: ?>
                                <a class="page-link" href="<?= esc($pendingPageUrl($pendingPage + 1)) ?>" rel="next">Next</a>
                            <?php endif; ?>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </section>

    <section aria-labelledby="requestHistoryHeading">
        <h2 class="h6 fw-bold mb-2" id="requestHistoryHeading">
            <i class="bi bi-clock-history me-1 text-secondary" aria-hidden="true"></i>
            Request history
            <span class="text-muted fw-normal">(<?= number_format($historyTotal) ?>)</span>
        </h2>

        <div class="pr-card pr-history">
            <?php $history = array_values(array_filter(
                $requests,
                static fn (array $request): bool => (string) ($request['status'] ?? '') !== 'pending'
            )); ?>

            <?php if ($history === []): ?>
                <div class="pr-empty">
                    <i class="bi bi-journal-text" aria-hidden="true"></i>
                    <?php if ($search !== ''): ?>
                        <div class="fw-semibold text-body">No history rows match this search.</div>
                        <div class="small mt-1"><a href="<?= esc($requestsPath) ?>">Clear the search</a> to see all requests.</div>
                    <?php else: ?>
                        <div class="fw-semibold text-body">No request history yet.</div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="ps-3">Request</th>
                                <th scope="col">Account</th>
                                <th scope="col">Status</th>
                                <th scope="col">Requested</th>
                                <th scope="col">Handled by</th>
                                <th scope="col">Delivery</th>
                                <th scope="col" class="pr-actions-col pe-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $request): ?>
                                <?php
                                $requestId = (int) ($request['id'] ?? 0);
                                $status    = (string) ($request['status'] ?? 'expired');
                                $fullName  = $displayName($request);
                                $display   = $fullName !== '' ? $fullName : (string) ($request['username'] ?? 'Unknown user');
                                $adminName = $displayName([
                                    'firstname'   => $request['admin_firstname'] ?? '',
                                    'lastname'    => $request['admin_lastname'] ?? '',
                                    'name_suffix' => $request['admin_name_suffix'] ?? '',
                                ]);
                                if ($adminName === '') {
                                    $adminName = (string) ($request['admin_username'] ?? '');
                                }
                                if ($adminName === '') {
                                    $adminName = '—';
                                }
                                $archiveUrl = $requestsPath . '/archive/' . $requestId;
                                $detailsId  = 'request-' . $requestId . '-details';
                                $source     = (string) ($request['source'] ?? '');
                                ?>
                                <tr id="request-<?= $requestId ?>">
                                    <td class="ps-3 text-muted">#<?= $requestId ?></td>
                                    <td>
                                        <div class="fw-semibold text-body"><?= esc($display) ?></div>
                                        <div class="small text-muted"><?= esc((string) ($request['account_email'] ?? $request['email'] ?? '')) ?></div>
                                    </td>
                                    <td>
                                        <span class="pr-status pr-status--<?= esc($status) ?>">
                                            <?= esc($statusLabels[$status] ?? ucfirst($status)) ?>
                                        </span>
                                    </td>
                                    <td class="text-muted">
                                        <?= esc(\App\Libraries\RecoveryCodeService::displayTime((string) ($request['requested_at'] ?? ''))) ?>
                                    </td>
                                    <td class="text-muted">
                                        <?= esc($adminName) ?>
                                    </td>
                                    <td class="text-muted">
                                        <?php if (($request['delivery_status'] ?? '') === 'emailed'): ?>
                                            <span class="text-success"><i class="bi bi-envelope-check me-1" aria-hidden="true"></i>Emailed</span>
                                        <?php elseif (in_array(($request['delivery_status'] ?? ''), ['manual', 'failed'], true)): ?>
                                            <span class="text-danger"><i class="bi bi-envelope-x me-1" aria-hidden="true"></i>Email failed</span>
                                        <?php elseif ($status === 'pending'): ?>
                                            <span class="text-muted">Waiting</span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-3 pr-actions-cell">
                                        <div class="d-inline-flex align-items-center gap-2">
                                            <button type="button"
                                                    class="btn btn-outline-secondary pr-detail-toggle"
                                                    data-target="<?= esc($detailsId, 'attr') ?>"
                                                    data-request="<?= $requestId ?>"
                                                    aria-expanded="false"
                                                    aria-controls="<?= esc($detailsId, 'attr') ?>"
                                                    aria-label="Show details for request #<?= $requestId ?>">
                                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                                                <span class="pr-detail-toggle-label">Details</span>
                                            </button>
                                            <form method="POST" action="<?= esc($archiveUrl) ?>"
                                                  class="pr-archive-form d-inline"
                                                  data-request="<?= $requestId ?>">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger"
                                                        aria-label="Delete request #<?= $requestId ?> from history">
                                                    <i class="bi bi-trash3" aria-hidden="true"></i>
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <tr class="pr-detail-row" id="<?= esc($detailsId, 'attr') ?>" hidden>
                                    <td colspan="7">
                                        <div class="pr-detail-grid">
                                            <div>
                                                <span class="pr-detail-label">Source</span>
                                                <span class="pr-detail-value">
                                                    <?= esc($sourceLabels[$source] ?? ($source !== '' ? ucfirst(str_replace('_', ' ', $source)) : '—')) ?>
                                                </span>
                                            </div>
                                            <div>
                                                <span class="pr-detail-label">Expires</span>
                                                <span class="pr-detail-value"><?= esc($timeOrDash($request['expires_at'] ?? '')) ?></span>
                                            </div>
                                            <div>
                                                <span class="pr-detail-label">Identity verified</span>
                                                <span class="pr-detail-value"><?= esc($timeOrDash($request['verified_at'] ?? '')) ?></span>
                                            </div>
                                            <div>
                                                <span class="pr-detail-label">Approved</span>
                                                <span class="pr-detail-value"><?= esc($timeOrDash($request['approved_at'] ?? '')) ?></span>
                                            </div>
                                            <div>
                                                <span class="pr-detail-label">Code sent</span>
                                                <span class="pr-detail-value"><?= esc($timeOrDash($request['code_sent_at'] ?? '')) ?></span>
                                            </div>
                                            <div>
                                                <span class="pr-detail-label">Completed</span>
                                                <span class="pr-detail-value"><?= esc($timeOrDash($request['completed_at'] ?? '')) ?></span>
                                            </div>
                                            <div>
                                                <span class="pr-detail-label">Requested from</span>
                                                <span class="pr-detail-value">
                                                    <?= esc(trim((string) ($request['requested_ip'] ?? '')) !== '' ? (string) $request['requested_ip'] : '—') ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pr-pagination">
                    <div class="small text-muted">
                        Showing <?= number_format($historyStart) ?>&ndash;<?= number_format($historyEnd) ?>
                        of <?= number_format($historyTotal) ?>
                    </div>

                    <?php if ($historyTotalPages > 1): ?>
                        <nav aria-label="Password request history pages">
                            <ul class="pagination pagination-sm mb-0">
                                <li class="page-item <?= $historyPage <= 1 ? 'disabled' : '' ?>">
                                    <?php if ($historyPage <= 1): ?>
                                        <span class="page-link" aria-disabled="true">Previous</span>
                                    <?php else: ?>
                                        <a class="page-link" href="<?= esc($pageUrl($historyPage - 1)) ?>" rel="prev">Previous</a>
                                    <?php endif; ?>
                                </li>

                                <?php for ($page = $firstHistoryPage; $page <= $lastHistoryPage; $page++): ?>
                                    <li class="page-item <?= $page === $historyPage ? 'active' : '' ?>">
                                        <?php if ($page === $historyPage): ?>
                                            <span class="page-link" aria-current="page"><?= $page ?></span>
                                        <?php else: ?>
                                            <a class="page-link" href="<?= esc($pageUrl($page)) ?>"><?= $page ?></a>
                                        <?php endif; ?>
                                    </li>
                                <?php endfor; ?>

                                <li class="page-item <?= $historyPage >= $historyTotalPages ? 'disabled' : '' ?>">
                                    <?php if ($historyPage >= $historyTotalPages): ?>
                                        <span class="page-link" aria-disabled="true">Next</span>
                                    <?php else: ?>
                                        <a class="page-link" href="<?= esc($pageUrl($historyPage + 1)) ?>" rel="next">Next</a>
                                    <?php endif; ?>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        document.querySelectorAll('.pr-clear-focus').forEach(function (button) {
            button.addEventListener('click', function () {
                const target = document.getElementById(this.dataset.target || '');
                if (target) {
                    target.checked = false;
                    target.focus();
                }
            });
        });

        document.querySelectorAll('.pr-approve-form').forEach(function (form) {
            form.addEventListener('submit', function () {
                const button = form.querySelector('.pr-approve-btn');
                if (!button) return;

                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Approving…';
            });
        });

        document.querySelectorAll('.pr-decline-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const name = form.dataset.username || 'this user';
                const message = 'Decline the password reset request from ' + name + '? No code will be generated.';

                const ask = window.AppDanger
                    ? window.AppDanger({
                        title: 'Decline request?',
                        text: message,
                        confirmText: 'Decline',
                        cancelText: 'Keep pending'
                    })
                    : (window.Swal && typeof window.Swal.fire === 'function'
                        ? window.Swal.fire({
                            icon: 'warning',
                            title: 'Decline request?',
                            text: message,
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Decline',
                            cancelButtonText: 'Keep pending',
                            reverseButtons: true,
                            focusCancel: true,
                            customClass: { popup: 'swal-danger' }
                        })
                        : null);

                if (ask) {
                    event.preventDefault();
                    ask.then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });

        document.querySelectorAll('.pr-detail-toggle').forEach(function (button) {
            button.addEventListener('click', function () {
                const details = document.getElementById(this.dataset.target || '');
                if (!details) return;

                const expanded = this.getAttribute('aria-expanded') === 'true';
                details.hidden = expanded;
                this.setAttribute('aria-expanded', String(!expanded));

                const label = this.querySelector('.pr-detail-toggle-label');
                if (label) label.textContent = expanded ? 'Details' : 'Hide';

                const requestId = this.dataset.request || '';
                this.setAttribute('aria-label', (expanded ? 'Show' : 'Hide') + ' details for request #' + requestId);
            });
        });

        document.querySelectorAll('.pr-archive-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const requestId = form.dataset.request || '';
                const message = 'Delete request #' + requestId + ' from the history? '
                    + 'The audit record is archived and hidden from this list.';

                const ask = window.AppDanger
                    ? window.AppDanger({
                        title: 'Delete request?',
                        text: message,
                        confirmText: 'Delete',
                        cancelText: 'Cancel'
                    })
                    : (window.Swal && typeof window.Swal.fire === 'function'
                        ? window.Swal.fire({
                            icon: 'warning',
                            title: 'Delete request?',
                            text: message,
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Delete',
                            cancelButtonText: 'Cancel',
                            reverseButtons: true,
                            focusCancel: true,
                            customClass: { popup: 'swal-danger' }
                        })
                        : null);

                if (ask) {
                    event.preventDefault();
                    ask.then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });

        if (window.location.hash) {
            const target = document.getElementById(window.location.hash.slice(1));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                target.classList.add('shadow');
                setTimeout(() => target.classList.remove('shadow'), 2400);
            }
        }
    })();
</script>
<?= $this->endSection() ?>
