<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Email Delivery - Admin<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .ed-page {
        width: min(100%, 1120px);
        margin: 0 auto;
        padding: 0.25rem 0 2.5rem;
    }

    .ed-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.25rem;
    }

    .ed-header-main {
        display: flex;
        align-items: flex-start;
        gap: 0.95rem;
        min-width: 0;
    }

    .ed-header-icon {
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

    .ed-title {
        margin: 0;
        font-size: 1.45rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: var(--bs-body-color);
    }

    .ed-subtitle {
        margin: 0.25rem 0 0;
        max-width: 70ch;
        color: var(--bs-secondary-color);
        font-size: 0.9rem;
        line-height: 1.55;
    }

    .ed-card {
        border: 1px solid var(--bs-border-color);
        border-radius: 16px;
        box-shadow: 0 8px 30px rgba(15, 23, 42, 0.04);
    }

    .ed-card .card-body {
        padding: 1.25rem;
    }

    .ed-card h5,
    .ed-card h6 {
        font-weight: 800;
        letter-spacing: -0.01em;
    }

    .ed-label {
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: var(--bs-secondary-color);
        margin-bottom: 0.35rem;
    }

    .ed-source {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.3rem 0.65rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .ed-source--database { background: rgba(16, 185, 129, 0.14); color: #047857; }
    .ed-source--env      { background: rgba(59, 130, 246, 0.14); color: #1d4ed8; }
    .ed-source--none     { background: rgba(245, 158, 11, 0.16); color: #b45309; }

    .ed-status-list {
        margin: 0;
        font-size: 0.86rem;
    }

    .ed-status-list dt {
        color: var(--bs-secondary-color);
        font-weight: 600;
        margin-top: 0.65rem;
    }

    .ed-status-list dd {
        margin: 0.1rem 0 0;
        font-weight: 700;
        color: var(--bs-body-color);
        overflow-wrap: anywhere;
    }

    .ed-help {
        padding-left: 1.15rem;
        margin: 0;
        color: var(--bs-secondary-color);
        line-height: 1.65;
    }

    .ed-help li + li {
        margin-top: 0.35rem;
    }

    .ed-test-detail {
        max-height: 160px;
        overflow: auto;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        font-size: 0.78rem;
        margin-top: 0.6rem;
        padding: 0.65rem;
        border-radius: 10px;
        background: rgba(15, 23, 42, 0.06);
    }

    @media (max-width: 575.98px) {
        .ed-header {
            flex-direction: column;
        }

        .ed-header-icon {
            flex-basis: 46px;
            width: 46px;
            height: 46px;
            font-size: 1.2rem;
        }

        .ed-title {
            font-size: 1.25rem;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $source = (string) ($status['source'] ?? 'none');
    $sourceLabel = match ($source) {
        'database' => 'Saved in this app',
        'env'      => '.env configuration',
        default    => 'Not configured',
    };
    $sourceClass = match ($source) {
        'database' => 'ed-source--database',
        'env'      => 'ed-source--env',
        default    => 'ed-source--none',
    };

    $value = static function (string $key, string $default = '') use ($old, $settings): string {
        if (array_key_exists($key, $old) && $old[$key] !== '') {
            return (string) $old[$key];
        }

        return (string) ($settings[$key] ?? $default);
    };

    $defaultSender = str_ends_with(strtolower((string) ($suggestedTestEmail ?? '')), '@gmail.com')
        ? (string) $suggestedTestEmail
        : '';

    $testResult = is_array($testResult ?? null) ? $testResult : null;
?>
<div class="ed-page">
    <div class="ed-header">
        <div class="ed-header-main">
            <div class="ed-header-icon" aria-hidden="true">
                <i class="bi bi-envelope-at"></i>
            </div>
            <div>
                <h1 class="ed-title">Email Delivery</h1>
                <p class="ed-subtitle">
                    Configure the system Gmail sender used for password recovery codes. Codes are always
                    sent to the Gmail address already stored on the user's account, never to an address
                    typed into the public form.
                </p>
            </div>
        </div>
        <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('password-reset-requests') ?>">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Password requests
        </a>
    </div>

    <?php if (empty($status['configured'])): ?>
        <div class="alert alert-warning border-0 shadow-sm" role="status">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-envelope-slash fs-5" aria-hidden="true"></i>
                <div>
                    <div class="fw-bold">Email delivery is not ready.</div>
                    <div class="small mt-1"><?= esc((string) ($status['message'] ?? '')) ?></div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-success border-0 shadow-sm" role="status">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-envelope-check fs-5" aria-hidden="true"></i>
                <div>
                    <div class="fw-bold">Email delivery is ready.</div>
                    <div class="small mt-1"><?= esc((string) ($status['message'] ?? '')) ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($status['encryption_ready'])): ?>
        <div class="alert alert-danger border-0 shadow-sm" role="alert">
            <div class="fw-bold mb-1">The encryption key is missing.</div>
            <div class="small">
                Run <code>php spark key:generate</code> on the server before saving an App Password.
                Credentials are never stored in plaintext.
            </div>
        </div>
    <?php endif; ?>

    <?php if ($testResult !== null): ?>
        <div class="alert <?= ! empty($testResult['ok']) ? 'alert-success' : 'alert-danger' ?> border-0 shadow-sm" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi <?= ! empty($testResult['ok']) ? 'bi-check-circle' : 'bi-exclamation-triangle' ?> fs-5" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <div class="fw-bold"><?= ! empty($testResult['ok']) ? 'Test email sent.' : 'Test email failed.' ?></div>
                    <div class="small mt-1"><?= esc((string) ($testResult['message'] ?? '')) ?></div>
                    <?php if (! empty($testResult['detail'])): ?>
                        <pre class="ed-test-detail mb-0"><?= esc((string) $testResult['detail']) ?></pre>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card ed-card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                        <div>
                            <h5 class="mb-1">Gmail sender</h5>
                            <div class="small text-muted">
                                Use a dedicated Gmail account. The App Password is encrypted before it is
                                saved and is never displayed again.
                            </div>
                        </div>
                        <span class="ed-source <?= $sourceClass ?>"><?= esc($sourceLabel) ?></span>
                    </div>

                    <form method="post" action="<?= base_url('email-delivery/save') ?>" autocomplete="off">
                        <?= csrf_field() ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="ed-label" for="from_email">Sender Gmail address</label>
                                <input
                                    type="email"
                                    class="form-control"
                                    id="from_email"
                                    name="from_email"
                                    maxlength="191"
                                    value="<?= esc($value('from_email', $defaultSender)) ?>"
                                    placeholder="traffic.system@gmail.com"
                                    autocomplete="off"
                                    required
                                >
                                <div class="form-text">This address appears in the From line.</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ed-label" for="from_name">Sender name</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="from_name"
                                    name="from_name"
                                    maxlength="120"
                                    value="<?= esc($value('from_name', 'Traffic System')) ?>"
                                    placeholder="Traffic System"
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="ed-label" for="smtp_user">SMTP username</label>
                                <input
                                    type="email"
                                    class="form-control"
                                    id="smtp_user"
                                    name="smtp_user"
                                    maxlength="191"
                                    value="<?= esc($value('smtp_user', $defaultSender)) ?>"
                                    placeholder="traffic.system@gmail.com"
                                    autocomplete="off"
                                >
                                <div class="form-text">For Gmail this must be the same Gmail address.</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ed-label" for="smtp_pass">Gmail App Password</label>
                                <div class="input-group">
                                    <input
                                        type="password"
                                        class="form-control"
                                        id="smtp_pass"
                                        name="smtp_pass"
                                        maxlength="64"
                                        value=""
                                        placeholder="<?= ! empty($settings['has_password']) ? 'Saved - leave blank to keep it' : '16-character App Password' ?>"
                                        autocomplete="new-password"
                                        <?= empty($settings['has_password']) ? 'required' : '' ?>
                                    >
                                    <button class="btn btn-outline-secondary" type="button" id="toggleSmtpPass" aria-label="Show App Password">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="form-text">
                                    Spaces are okay. Never use the normal Gmail password.
                                    <?php if (! empty($settings['has_password'])): ?>
                                        Leave this blank to keep the saved password.
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="ed-label" for="smtp_host">SMTP host</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="smtp_host"
                                    name="smtp_host"
                                    maxlength="191"
                                    value="<?= esc($value('smtp_host', 'smtp.gmail.com')) ?>"
                                    placeholder="smtp.gmail.com"
                                    autocomplete="off"
                                >
                            </div>

                            <div class="col-md-4">
                                <label class="ed-label" for="smtp_port">Port</label>
                                <input
                                    type="number"
                                    class="form-control"
                                    id="smtp_port"
                                    name="smtp_port"
                                    min="1"
                                    max="65535"
                                    value="<?= esc($value('smtp_port', '587')) ?>"
                                >
                            </div>

                            <div class="col-md-4">
                                <label class="ed-label" for="smtp_crypto">Encryption</label>
                                <select class="form-select" id="smtp_crypto" name="smtp_crypto">
                                    <option value="tls" <?= $value('smtp_crypto', 'tls') === 'tls' ? 'selected' : '' ?>>TLS (port 587)</option>
                                    <option value="ssl" <?= $value('smtp_crypto', 'tls') === 'ssl' ? 'selected' : '' ?>>SSL (port 465)</option>
                                    <option value="" <?= $value('smtp_crypto', 'tls') === '' ? 'selected' : '' ?>>None</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-check border rounded-3 p-3 bg-light mt-3">
                            <input class="form-check-input ms-0 me-2" type="checkbox" name="send_test" value="1" id="send_test" checked>
                            <label class="form-check-label small fw-semibold" for="send_test">
                                Send a test email to this Gmail address after saving
                            </label>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap mt-3">
                            <button type="submit" class="btn btn-primary px-4 fw-bold">
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save settings
                            </button>

                            <?php if (! empty($settings['has_saved'])): ?>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#clearEmailSettingsModal">
                                    <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Remove saved settings
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card ed-card mt-4">
                <div class="card-body">
                    <h6 class="mb-2">How to create the Gmail App Password</h6>
                    <ol class="ed-help small">
                        <li>Sign in to the dedicated Gmail account and turn on <strong>2-Step Verification</strong>.</li>
                        <li>Open <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer">Google App Passwords</a>.</li>
                        <li>Create an App Password named <strong>Traffic System</strong>.</li>
                        <li>Copy the 16-character password and paste it above. Spaces are okay.</li>
                    </ol>
                    <div class="alert alert-info border-0 small mt-3 mb-0">
                        <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                        Use a dedicated account, not a personal mailbox. Google Workspace administrators can
                        disable App Passwords; if that happens, use an account where they are allowed.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card ed-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <h6 class="mb-0">Connection</h6>
                        <span class="ed-source <?= $sourceClass ?>"><?= esc($sourceLabel) ?></span>
                    </div>

                    <dl class="ed-status-list mt-2">
                        <dt>Status</dt>
                        <dd><?= ! empty($status['configured']) ? 'Ready to send' : 'Needs configuration' ?></dd>

                        <dt>Sender</dt>
                        <dd><?= esc((string) ($settings['from_email'] ?: 'Not saved yet')) ?></dd>

                        <dt>SMTP server</dt>
                        <dd>
                            <?= esc((string) ($settings['smtp_host'] ?: 'smtp.gmail.com')) ?>:
                            <?= (int) ($settings['smtp_port'] ?: 587) ?>
                            (<?= esc(strtoupper((string) ($settings['smtp_crypto'] ?: 'tls'))) ?>)
                        </dd>

                        <dt>Password</dt>
                        <dd>
                            <?php if (! empty($settings['has_password'])): ?>
                                <span class="text-success"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Saved and encrypted</span>
                            <?php else: ?>
                                <span class="text-warning"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>Not saved yet</span>
                            <?php endif; ?>
                        </dd>

                        <?php if (! empty($settings['last_tested_at'])): ?>
                            <dt>Last test</dt>
                            <dd>
                                <?= esc((string) $settings['last_tested_at']) ?>
                                <?php if ($settings['last_test_ok'] === true): ?>
                                    <span class="text-success">passed</span>
                                <?php elseif ($settings['last_test_ok'] === false): ?>
                                    <span class="text-danger">failed</span>
                                <?php endif; ?>
                            </dd>
                        <?php endif; ?>
                    </dl>

                    <?php if (! empty($settings['last_test_error'])): ?>
                        <div class="small text-danger mt-2"><?= esc((string) $settings['last_test_error']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card ed-card mt-4">
                <div class="card-body">
                    <h6 class="mb-2">Send a test email</h6>
                    <p class="small text-muted mb-3">
                        Send a real message through the saved sender. This is the quickest way to confirm
                        Gmail accepts the App Password.
                    </p>
                    <form method="post" action="<?= base_url('email-delivery/test') ?>">
                        <?= csrf_field() ?>
                        <label class="ed-label" for="test_email">Recipient</label>
                        <input
                            type="email"
                            class="form-control mb-2"
                            id="test_email"
                            name="test_email"
                            value="<?= esc((string) ($suggestedTestEmail ?: $settings['from_email'])) ?>"
                            placeholder="you@gmail.com"
                            required
                        >
                        <button type="submit" class="btn btn-outline-primary w-100 fw-bold">
                            <i class="bi bi-send me-1" aria-hidden="true"></i>Send test email
                        </button>
                    </form>
                </div>
            </div>

            <div class="card ed-card mt-4">
                <div class="card-body">
                    <h6 class="mb-2">Security notes</h6>
                    <ul class="ed-help small">
                        <li>The App Password is encrypted at rest and is never shown again.</li>
                        <li>Recovery codes are sent only to the Gmail address stored on the user account.</li>
                        <li>The public request form never chooses or supplies the recipient.</li>
                        <li>If delivery fails, the code is shown once to the administrator for a verified handover.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (! empty($settings['has_saved'])): ?>
    <div class="modal fade" id="clearEmailSettingsModal" tabindex="-1" aria-labelledby="clearEmailSettingsModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="clearEmailSettingsModalTitle">Remove saved email settings?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0 small text-muted">
                        Password recovery codes will fall back to manual handover until a sender is
                        configured again. If <code>email.*</code> values exist in <code>.env</code>, those
                        will be used instead.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <form method="post" action="<?= base_url('email-delivery/clear') ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger fw-bold">
                            <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Remove settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        const password = document.getElementById('smtp_pass');
        const toggle = document.getElementById('toggleSmtpPass');

        if (password && toggle) {
            toggle.addEventListener('click', function () {
                const showing = password.type === 'text';
                password.type = showing ? 'password' : 'text';
                toggle.innerHTML = showing
                    ? '<i class="bi bi-eye" aria-hidden="true"></i>'
                    : '<i class="bi bi-eye-slash" aria-hidden="true"></i>';
                toggle.setAttribute('aria-label', showing ? 'Show App Password' : 'Hide App Password');
            });
        }

        const host = document.getElementById('smtp_host');
        const port = document.getElementById('smtp_port');
        const crypto = document.getElementById('smtp_crypto');

        if (host && port && crypto) {
            const syncGmailDefaults = function () {
                const value = (host.value || '').toLowerCase().trim();

                if (value === 'smtp.gmail.com' || value === 'smtp.googlemail.com') {
                    if (String(port.value) === '465') {
                        crypto.value = 'ssl';
                    } else if (String(port.value) === '587') {
                        crypto.value = 'tls';
                    }
                }
            };

            port.addEventListener('change', syncGmailDefaults);
            host.addEventListener('blur', syncGmailDefaults);
        }
    })();
</script>
<?= $this->endSection() ?>
