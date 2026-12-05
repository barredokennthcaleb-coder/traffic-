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
$warningFlash = session()->getFlashdata('warning');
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
                <?= (int) $pendingCount ?> pending
            </span>
            <a class="btn btn-sm btn-outline-secondary" href="<?= esc($requestsPath) ?>">
                <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Refresh
            </a>
        </div>
    </header>

    <?php if ($warningFlash): ?>
        <div class="alert alert-warning border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i><?= esc($warningFlash) ?>
        </div>
    <?php endif; ?>

    <?php if (is_array($fallbackCode) && ! empty($fallbackCode['code'])): ?>
        <div class="alert alert-danger border-0 shadow-sm mb-3" role="alert" aria-live="assertive">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-envelope-exclamation-fill fs-5" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <div class="fw-bold mb-1">Email delivery failed &mdash; show this code once</div>
                    <p class="mb-2 small">
                        Hand this code to the verified owner of
                        <strong><?= esc((string) ($fallbackCode['username'] ?? 'the account')) ?></strong>.
                        It will not be shown again. It expires at
                        <strong><?= esc((string) ($fallbackCode['expires_at_display'] ?? '')) ?></strong>.
                    </p>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <code class="pr-code" id="fallbackRecoveryCode"><?= esc((string) $fallbackCode['code']) ?></code>
                        <button type="button" class="btn btn-sm btn-dark" id="copyFallbackCode">
                            <i class="bi bi-clipboard me-1" aria-hidden="true"></i>Copy code
                        </button>
                    </div>
                    <div class="small mt-2 opacity-75"><?= esc((string) ($fallbackCode['email_error'] ?? '')) ?></div>
                    <div class="small mt-2">
                        <a class="alert-link fw-semibold" href="<?= base_url('email-delivery') ?>">Fix email delivery</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="alert <?= $mailStatus['configured'] ? 'alert-info' : 'alert-warning' ?> border-0 shadow-sm mb-4" role="status">
        <div class="d-flex align-items-start gap-2">
            <i class="bi <?= $mailStatus['configured'] ? 'bi-envelope-check' : 'bi-envelope-slash' ?> fs-5" aria-hidden="true"></i>
            <div class="small">
                <strong><?= $mailStatus['configured'] ? 'Email delivery is ready.' : 'Manual handover mode.' ?></strong>
                <?= esc($mailStatus['message']) ?>
                <?php if (! $mailStatus['configured']): ?>
                    <div class="mt-1">
                        <a class="alert-link fw-semibold" href="<?= base_url('email-delivery') ?>">Open Settings &gt; Email Delivery</a>
                        to add the system Gmail address and its 16-character App Password. Never put a
                        personal Gmail password there.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <section aria-labelledby="pendingRequestsHeading" class="mb-4">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
            <h2 class="h6 fw-bold mb-0" id="pendingRequestsHeading">
                <i class="bi bi-hourglass-split me-1 text-warning" aria-hidden="true"></i>
                Waiting for verification
            </h2>
            <a class="small text-decoration-none" href="<?= esc($usersPath) ?>">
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
                <div class="fw-semibold text-body">No pending password requests.</div>
                <div class="small mt-1">New requests from the Forgot Password page will appear here.</div>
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
                                                       id="verifiedIdentity<?= $requestId ?>" required>
                                                <label class="form-check-label" for="verifiedIdentity<?= $requestId ?>">
                                                    I verified this person's identity and confirmed they asked to reset the password.
                                                </label>
                                            </div>
                                        </div>
                                        <div class="pr-actions">
                                            <button type="submit" class="btn btn-primary fw-semibold pr-approve-btn">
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
    </section>

    <section aria-labelledby="requestHistoryHeading">
        <h2 class="h6 fw-bold mb-2" id="requestHistoryHeading">
            <i class="bi bi-clock-history me-1 text-secondary" aria-hidden="true"></i>
            Recent request history
        </h2>

        <div class="pr-card pr-history">
            <?php $history = array_values(array_filter(
                $requests,
                static fn (array $request): bool => (string) ($request['status'] ?? '') !== 'pending'
            )); ?>

            <?php if ($history === []): ?>
                <div class="pr-empty">
                    <i class="bi bi-journal-text" aria-hidden="true"></i>
                    <div class="fw-semibold text-body">No request history yet.</div>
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
                                <th scope="col" class="pe-3">Delivery</th>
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
                                    <td class="pe-3 text-muted">
                                        <?php if (($request['delivery_status'] ?? '') === 'emailed'): ?>
                                            <span class="text-success"><i class="bi bi-envelope-check me-1" aria-hidden="true"></i>Emailed</span>
                                        <?php elseif (($request['delivery_status'] ?? '') === 'manual'): ?>
                                            <span class="text-warning-emphasis"><i class="bi bi-hand-index-thumb me-1" aria-hidden="true"></i>Manual handover</span>
                                        <?php elseif ($status === 'pending'): ?>
                                            <span class="text-muted">Waiting</span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        const fallbackCopy = document.getElementById('copyFallbackCode');
        const fallbackCode = document.getElementById('fallbackRecoveryCode');

        if (fallbackCopy && fallbackCode) {
            fallbackCopy.addEventListener('click', function () {
                const code = fallbackCode.textContent.trim();
                if (!code) return;

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(code);
                }

                const original = this.innerHTML;
                this.innerHTML = '<i class="bi bi-check2 me-1" aria-hidden="true"></i>Copied!';
                setTimeout(() => { this.innerHTML = original; }, 2000);
            });
        }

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

                if (window.Swal && typeof window.Swal.fire === 'function') {
                    event.preventDefault();

                    window.Swal.fire({
                        icon: 'warning',
                        title: 'Decline request?',
                        text: message,
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        confirmButtonText: 'Decline',
                        cancelButtonText: 'Keep pending',
                        reverseButtons: true,
                        focusCancel: true
                    }).then(function (result) {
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
