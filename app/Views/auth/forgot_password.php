<?php
/**
 * Administrator-assisted account recovery.
 *
 * Step 1 creates a review request. Step 2 consumes the one-time code that an
 * administrator issues only after verifying the requester. The account's
 * registered Gmail address is always the destination; this form never accepts
 * a delivery address supplied by the visitor.
 */
$support = is_array($supportContact ?? null) ? $supportContact : [];
$supportName  = trim((string) ($support['name'] ?? ''));
$supportEmail = strtolower(trim((string) ($support['email'] ?? '')));
$supportEmail = filter_var($supportEmail, FILTER_VALIDATE_EMAIL) !== false ? $supportEmail : '';
$supportPhone = trim((string) ($support['phone'] ?? ''));
$supportPhoneHref = preg_replace('/[^\d+]/', '', $supportPhone);
$supportPhoneHref = preg_match('/\d/', $supportPhoneHref) ? $supportPhoneHref : '';
$supportEmailUrl = $supportEmail !== ''
    ? 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode($supportEmail)
        . '&su=' . rawurlencode('Traffic System account recovery')
    : '';
$flashSuccess = session()->getFlashdata('success');
$flashWarning = session()->getFlashdata('warning');
$flashError   = session()->getFlashdata('error');
$recoveryEmail = (string) old('email', '');

$recoveryPending        = is_array($recoveryPending ?? null) ? $recoveryPending : null;
$recoveryLastSubmission = is_array($recoveryLastSubmission ?? null) ? $recoveryLastSubmission : null;
$recoveryRetryAt        = (int) ($recoveryRetryAt ?? 0);
$recoveryStatusTtl      = max(60, (int) ($recoveryStatusTtl ?? 3600));
$showRecoveryStatus     = (bool) ($showRecoveryStatus ?? false);

$now = time();

$pendingEmail       = strtolower(trim((string) ($recoveryPending['email'] ?? '')));
$pendingRequestedAt = (string) ($recoveryPending['requested_at'] ?? '');
$pendingRequestedTs = $pendingRequestedAt !== '' ? strtotime($pendingRequestedAt) : false;
$pendingExpiresAt   = (string) ($recoveryPending['expires_at'] ?? '');
$pendingExpiresTs   = $pendingExpiresAt !== '' ? strtotime($pendingExpiresAt) : false;
$pendingCodeExpires = (string) ($recoveryPending['code_expires_at'] ?? '');
$pendingCodeExpiresTs = $pendingCodeExpires !== '' ? strtotime($pendingCodeExpires) : false;
$pendingStatus      = strtolower(trim((string) ($recoveryPending['status'] ?? 'pending')));
$pendingEmailMatches = $recoveryPending !== null
    && $pendingEmail !== ''
    && ($recoveryEmail === '' || strtolower($recoveryEmail) === $pendingEmail);
$pendingIsExpired = $pendingStatus === 'expired'
    || ($pendingStatus === 'pending' && $pendingExpiresTs !== false && $pendingExpiresTs <= $now);

$pendingState = ! $pendingEmailMatches
    ? ''
    : match ($pendingStatus) {
        'approved'  => 'approved',
        'declined'  => 'declined',
        'expired'   => 'expired',
        'completed' => 'completed',
        default     => $pendingIsExpired ? 'expired' : 'pending',
    };

$lastEmail     = strtolower(trim((string) ($recoveryLastSubmission['email'] ?? '')));
$lastAt        = (int) ($recoveryLastSubmission['at'] ?? 0);
$lastIsCurrent = $lastAt > 0
    && ($now - $lastAt) <= $recoveryStatusTtl
    && ($recoveryEmail === '' || strtolower($recoveryEmail) === $lastEmail);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Recovery - Traffic System</title>
    <link rel="icon" type="image/png" href="<?= base_url('img/pic-1.png') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico') ?>">
    <?= view('theme/pwa_head', ['pwaThemeDark' => '#f4f8f6', 'pwaThemeLight' => '#f4f8f6']) ?>
    <link href="<?= base_url('vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('vendor/bootstrap-icons/bootstrap-icons.css') ?>" rel="stylesheet">
    <style>
        :root {
            --recovery-green: #059669;
            --recovery-green-dark: #047857;
            --recovery-ink: #10231c;
            --recovery-muted: #5a6f67;
            --recovery-line: #dce9e3;
            --recovery-soft: #f4faf7;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background:
                radial-gradient(circle at 12% 8%, rgba(16, 185, 129, 0.16), transparent 32rem),
                radial-gradient(circle at 88% 90%, rgba(5, 150, 105, 0.12), transparent 30rem),
                #f4f8f6;
            color: var(--recovery-ink);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        .recovery-shell {
            width: min(1080px, 100%);
            display: grid;
            grid-template-columns: minmax(280px, 0.88fr) minmax(0, 1.12fr);
            background: #ffffff;
            border: 1px solid var(--recovery-line);
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 30px 80px rgba(6, 78, 59, 0.14), 0 8px 24px rgba(15, 23, 42, 0.06);
        }
        .recovery-aside {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 32px;
            padding: 38px 34px;
            color: #ecfdf5;
            background:
                radial-gradient(circle at 20% 0%, rgba(52, 211, 153, 0.28), transparent 20rem),
                linear-gradient(155deg, #065f46 0%, #064e3b 42%, #0b1729 100%);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: #ffffff;
            text-decoration: none;
            font-weight: 800;
            letter-spacing: 0.01em;
        }
        .brand-mark {
            width: 44px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(167, 243, 208, 0.3);
            color: #a7f3d0;
            font-size: 1.25rem;
        }
        .brand small {
            display: block;
            margin-top: 2px;
            color: #a7f3d0;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .aside-copy h1 {
            margin: 0 0 12px;
            font-size: clamp(1.65rem, 2.5vw, 2.15rem);
            line-height: 1.15;
            letter-spacing: -0.025em;
            color: #ffffff;
        }
        .aside-copy p {
            margin: 0;
            color: #c7d2fe;
            color: rgba(236, 253, 245, 0.78);
            font-size: 0.94rem;
            line-height: 1.65;
        }
        .recovery-steps {
            display: grid;
            gap: 14px;
            margin: 24px 0 0;
            padding: 0;
            list-style: none;
        }
        .recovery-steps li {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            color: rgba(236, 253, 245, 0.82);
            font-size: 0.83rem;
            line-height: 1.5;
        }
        .recovery-steps .step-dot {
            flex: 0 0 auto;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(167, 243, 208, 0.14);
            border: 1px solid rgba(167, 243, 208, 0.3);
            color: #a7f3d0;
            font-size: 0.72rem;
            font-weight: 800;
        }
        .aside-contact {
            padding: 16px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .aside-contact-label {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 8px;
            color: #a7f3d0;
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.09em;
            text-transform: uppercase;
        }
        .aside-contact-name {
            color: #ffffff;
            font-size: 0.92rem;
            font-weight: 700;
            line-height: 1.4;
        }
        .aside-contact a,
        .aside-contact span.contact-line {
            display: flex;
            align-items: flex-start;
            gap: 7px;
            margin-top: 7px;
            color: rgba(236, 253, 245, 0.82);
            font-size: 0.79rem;
            line-height: 1.4;
            text-decoration: none;
            overflow-wrap: anywhere;
        }
        .aside-contact a:hover { color: #ffffff; text-decoration: underline; }
        .aside-contact i { color: #6ee7b7; margin-top: 1px; }
        .recovery-main {
            padding: 38px 42px 30px;
            min-width: 0;
        }
        .recovery-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 24px;
        }
        .recovery-head h2 {
            margin: 0 0 7px;
            font-size: clamp(1.35rem, 2vw, 1.7rem);
            letter-spacing: -0.025em;
            color: var(--recovery-ink);
        }
        .recovery-head p {
            margin: 0;
            color: var(--recovery-muted);
            font-size: 0.86rem;
            line-height: 1.55;
        }
        .signin-link {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--recovery-green-dark);
            font-size: 0.8rem;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }
        .signin-link:hover { color: #064e3b; text-decoration: underline; }
        .form-card {
            padding: 20px;
            border: 1px solid var(--recovery-line);
            border-radius: 18px;
            background: #ffffff;
        }
        .form-card + .form-card { margin-top: 16px; }
        .form-card--muted {
            background: var(--recovery-soft);
            border-style: dashed;
        }
        .step-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 10px;
            margin-bottom: 10px;
            border-radius: 999px;
            background: #ecfdf5;
            border: 1px solid #bbf7d0;
            color: #047857;
            font-size: 0.67rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .step-pill--waiting {
            background: #f8fafc;
            border-color: #e2e8f0;
            color: #64748b;
        }
        .form-card h3 {
            margin: 0 0 5px;
            color: var(--recovery-ink);
            font-size: 1rem;
            font-weight: 800;
            letter-spacing: -0.01em;
        }
        .form-card .card-help {
            margin: 0 0 15px;
            color: var(--recovery-muted);
            font-size: 0.79rem;
            line-height: 1.55;
        }
        .form-label {
            margin-bottom: 6px;
            color: #334155;
            font-size: 0.79rem;
            font-weight: 700;
        }
        .input-shell { position: relative; }
        .input-icon {
            position: absolute;
            z-index: 2;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #7c8f88;
            font-size: 0.95rem;
            pointer-events: none;
        }
        .form-control {
            min-height: 46px;
            padding: 0.68rem 0.8rem 0.68rem 2.55rem;
            border: 1px solid #cddbd5;
            border-radius: 12px;
            background: #ffffff;
            color: var(--recovery-ink);
            font-size: 16px;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .form-control::placeholder { color: #98a8a2; }
        .form-control:focus {
            border-color: var(--recovery-green);
            box-shadow: 0 0 0 4px rgba(5, 150, 105, 0.12);
            background: #ffffff;
            color: var(--recovery-ink);
        }
        .password-control { padding-right: 50px; }
        .password-toggle {
            position: absolute;
            z-index: 3;
            top: 50%;
            right: 7px;
            transform: translateY(-50%);
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 9px;
            background: transparent;
            color: #71827b;
            cursor: pointer;
        }
        .password-toggle:hover { background: #f0f7f4; color: #065f46; }
        .password-toggle:focus-visible,
        .btn-recovery:focus-visible,
        .signin-link:focus-visible,
        a:focus-visible {
            outline: 3px solid rgba(5, 150, 105, 0.4);
            outline-offset: 2px;
        }
        .btn-recovery {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 46px;
            padding: 0.72rem 1rem;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 9px 20px rgba(5, 150, 105, 0.22);
            color: #ffffff;
            font-size: 0.9rem;
            font-weight: 800;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }
        .btn-recovery:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 24px rgba(5, 150, 105, 0.3);
            color: #ffffff;
        }
        .btn-recovery--dark {
            background: #10231c;
            box-shadow: 0 9px 20px rgba(16, 35, 28, 0.18);
        }
        .btn-recovery--dark:hover {
            background: #064e3b;
            box-shadow: 0 12px 24px rgba(6, 78, 59, 0.26);
        }
        .match-hint {
            min-height: 18px;
            margin: 6px 0 12px;
            color: #7a8f87;
            font-size: 0.73rem;
            line-height: 1.4;
        }
        .match-hint.is-match { color: #047857; }
        .match-hint.is-mismatch { color: #b91c1c; }
        .security-note {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin: 0 0 15px;
            padding: 10px 12px;
            border-radius: 10px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #854d0e;
            font-size: 0.75rem;
            line-height: 1.5;
        }
        .security-note i { margin-top: 1px; }
        .alert {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-bottom: 16px;
            padding: 11px 13px;
            border: 0;
            border-radius: 11px;
            font-size: 0.8rem;
            line-height: 1.5;
        }
        .alert-success { background: #ecfdf5; color: #065f46; border-left: 4px solid #10b981; }
        .alert-warning { background: #fffbeb; color: #92400e; border-left: 4px solid #f59e0b; }
        .alert-danger { background: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444; }
        .recovery-status {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            margin-bottom: 16px;
            padding: 13px 14px;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            background: #f0fdf4;
            color: #065f46;
        }
        .recovery-status--pending {
            border-color: #fde68a;
            background: #fffbeb;
            color: #92400e;
        }
        .recovery-status--danger {
            border-color: #fecaca;
            background: #fef2f2;
            color: #991b1b;
        }
        .recovery-status--danger .recovery-status__icon {
            background: rgba(239, 68, 68, 0.12);
            color: #b91c1c;
        }
        .recovery-status--muted {
            border-color: var(--recovery-line);
            background: var(--recovery-soft);
            color: var(--recovery-muted);
        }
        .recovery-status__icon {
            flex: 0 0 34px;
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(5, 150, 105, 0.1);
            color: var(--recovery-green-dark);
        }
        .recovery-status--pending .recovery-status__icon {
            background: rgba(245, 158, 11, 0.16);
            color: #b45309;
        }
        .recovery-status strong {
            display: block;
            margin-bottom: 3px;
            font-size: 0.83rem;
        }
        .recovery-status p {
            margin: 0;
            font-size: 0.76rem;
            line-height: 1.5;
        }
        .recovery-status p + p { margin-top: 4px; }
        .recovery-status__meta { opacity: 0.85; }
        .retry-note {
            display: flex;
            align-items: center;
            gap: 7px;
            margin: 8px 0 0;
            color: #92400e;
            font-size: 0.75rem;
            line-height: 1.4;
        }
        .retry-note[hidden] { display: none; }
        .recovery-foot {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 20px;
            color: #86968f;
            font-size: 0.68rem;
            line-height: 1.4;
        }
        .recovery-foot a { color: var(--recovery-green-dark); font-weight: 700; text-decoration: none; }
        .recovery-foot a:hover { text-decoration: underline; }
        .manual-contact {
            margin: 14px 0 0;
            color: var(--recovery-muted);
            font-size: 0.75rem;
            line-height: 1.5;
        }
        .manual-contact a { color: var(--recovery-green-dark); font-weight: 700; }

        @media (max-width: 900px) {
            body { align-items: flex-start; padding: 14px; }
            .recovery-shell { grid-template-columns: 1fr; border-radius: 22px; }
            .recovery-aside { gap: 22px; padding: 26px; }
            .aside-copy h1 { font-size: 1.55rem; }
            .recovery-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 18px; }
            .recovery-main { padding: 26px 24px 22px; }
        }
        @media (max-width: 560px) {
            body { padding: 0; background: #f4f8f6; }
            .recovery-shell { border: 0; border-radius: 0; min-height: 100dvh; box-shadow: none; }
            .recovery-aside { padding: 22px 20px 24px; }
            .recovery-steps { grid-template-columns: 1fr; }
            .recovery-main { padding: 22px 16px 26px; }
            .recovery-head { flex-direction: column; gap: 8px; }
            .form-card { padding: 16px; border-radius: 15px; }
            .recovery-foot { align-items: flex-start; flex-direction: column; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; scroll-behavior: auto !important; }
        }
    </style>
</head>
<body>

<main class="recovery-shell" aria-labelledby="recoveryTitle">
    <aside class="recovery-aside">
        <div>
            <a class="brand" href="<?= base_url('login') ?>" aria-label="Traffic System sign in">
                <span class="brand-mark" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                <span>
                    Traffic System
                    <small>Account recovery</small>
                </span>
            </a>

            <div class="aside-copy" style="margin-top: 36px;">
                <h1 id="recoveryTitle">Locked out? Your administrator can verify you.</h1>
                <p>
                    Recovery is administrator-assisted. The system sends the one-time code only to the
                    Gmail address already registered on your account &mdash; never to a different address.
                </p>

                <ol class="recovery-steps" aria-label="How account recovery works">
                    <li><span class="step-dot">1</span><span>Request a code with your registered Gmail address.</span></li>
                    <li><span class="step-dot">2</span><span>An administrator verifies your identity and approves it.</span></li>
                    <li><span class="step-dot">3</span><span>Use the emailed code once to choose a new password.</span></li>
                </ol>
            </div>
        </div>

        <div class="aside-contact">
            <div class="aside-contact-label">
                <i class="bi bi-headset" aria-hidden="true"></i>
                Administrator contact
            </div>
            <?php if ($supportName !== ''): ?>
                <div class="aside-contact-name"><?= esc($supportName) ?></div>
            <?php else: ?>
                <div class="aside-contact-name">System administrator</div>
            <?php endif; ?>

            <?php if ($supportEmailUrl !== ''): ?>
                <a href="<?= esc($supportEmailUrl) ?>" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-envelope-fill" aria-hidden="true"></i>
                    <span><?= esc($supportEmail) ?></span>
                    <span class="visually-hidden"> (opens Gmail Compose in a new tab)</span>
                </a>
            <?php endif; ?>

            <?php if ($supportPhone !== ''): ?>
                <a href="tel:<?= esc($supportPhoneHref) ?>">
                    <i class="bi bi-telephone-fill" aria-hidden="true"></i>
                    <span><?= esc($supportPhone) ?></span>
                </a>
            <?php endif; ?>

            <?php if ($supportEmailUrl === '' && $supportPhoneHref === ''): ?>
                <span class="contact-line">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Use your usual official channel to reach the administrator.</span>
                </span>
            <?php endif; ?>
        </div>
    </aside>

    <section class="recovery-main">
        <div class="recovery-head">
            <div>
                <h2>Recover your account</h2>
                <p>Request a one-time code, then use it to set a new password.</p>
            </div>
            <a class="signin-link" href="<?= base_url('login') ?>">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                Sign in
            </a>
        </div>

        <?php if (is_string($flashWarning) && $flashWarning !== ''): ?>
            <div class="alert alert-warning" role="status" aria-live="polite">
                <i class="bi bi-clock-history" aria-hidden="true"></i>
                <span><?= esc($flashWarning) ?></span>
            </div>
        <?php endif; ?>

        <?php if (is_string($flashError) && $flashError !== ''): ?>
            <div class="alert alert-danger" role="alert" aria-live="assertive">
                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                <span><?= esc($flashError) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($showRecoveryStatus && $pendingState === 'approved'): ?>
            <div class="recovery-status" role="status" aria-live="polite">
                <span class="recovery-status__icon" aria-hidden="true">
                    <i class="bi bi-shield-check"></i>
                </span>
                <div>
                    <strong>Request approved</strong>
                    <p>
                        A one-time code was sent to <strong><?= esc(app_recovery_mask_email($pendingEmail)) ?></strong>.
                        Use Step 2 below to set a new password.
                    </p>
                    <?php if ($pendingCodeExpiresTs !== false): ?>
                        <p class="recovery-status__meta">
                            <?= $pendingCodeExpiresTs > $now
                                ? 'The code expires ' . esc(date('M j, Y g:i A', $pendingCodeExpiresTs)) . '.'
                                : 'That code has expired. Submit a new request to get a fresh one.' ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($showRecoveryStatus && $pendingState === 'declined'): ?>
            <div class="recovery-status recovery-status--danger" role="status" aria-live="polite">
                <span class="recovery-status__icon" aria-hidden="true"><i class="bi bi-shield-x"></i></span>
                <div>
                    <strong>Request declined</strong>
                    <p>
                        The administrator declined this password reset request.
                        Contact the administrator if you believe this was a mistake.
                    </p>
                </div>
            </div>
        <?php elseif ($showRecoveryStatus && $pendingState === 'expired'): ?>
            <div class="recovery-status recovery-status--muted" role="status" aria-live="polite">
                <span class="recovery-status__icon" aria-hidden="true"><i class="bi bi-hourglass-bottom"></i></span>
                <div>
                    <strong>Request expired</strong>
                    <p>This request expired before it was approved. Submit a new request above.</p>
                </div>
            </div>
        <?php elseif ($showRecoveryStatus && $pendingState === 'completed'): ?>
            <div class="recovery-status" role="status" aria-live="polite">
                <span class="recovery-status__icon" aria-hidden="true"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <strong>Password already reset</strong>
                    <p>
                        This recovery request is complete.
                        <a href="<?= base_url('login') ?>">Sign in</a> with your new password.
                    </p>
                </div>
            </div>
        <?php elseif ($showRecoveryStatus && $pendingState === 'pending'): ?>
            <div class="recovery-status recovery-status--pending" role="status" aria-live="polite">
                <span class="recovery-status__icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
                <div>
                    <strong>Awaiting administrator review</strong>
                    <p>
                        Your request for <strong><?= esc(app_recovery_mask_email($pendingEmail)) ?></strong>
                        was submitted <?= $pendingRequestedTs !== false ? esc(date('M j, Y g:i A', $pendingRequestedTs)) : 'recently' ?>.
                        You do not need to submit again; the same address will not create a duplicate
                        or speed up review.
                    </p>
                    <?php if ($pendingExpiresTs !== false): ?>
                        <p class="recovery-status__meta">
                            It stays on file until <?= esc(date('M j, Y g:i A', $pendingExpiresTs)) ?>.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($lastIsCurrent): ?>
            <div class="recovery-status recovery-status--muted" role="status" aria-live="polite">
                <span class="recovery-status__icon" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
                <div>
                    <strong>Last request from this browser</strong>
                    <p>
                        Submitted <?= esc(date('M j, Y g:i A', $lastAt)) ?>.
                        If the address is registered, an administrator will review it.
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
            <div class="alert alert-success" role="status" aria-live="polite">
                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                <span><?= esc($flashSuccess) ?></span>
            </div>
        <?php endif; ?>

        <form class="form-card" id="requestCodeForm" method="POST" action="<?= base_url('forgot-password/request') ?>">
            <?= csrf_field() ?>
            <span class="step-pill">
                <i class="bi bi-1-circle-fill" aria-hidden="true"></i>
                Step 1 &middot; Request
            </span>
            <h3>Request a code</h3>
            <p class="card-help">
                Enter the Gmail address already registered on your account and double-check the spelling.
                If it is active, an administrator will be notified to review the request. Submitting the
                same address again will not create a duplicate request or move it ahead in the queue.
            </p>

            <label for="request_email" class="form-label">Registered Gmail address</label>
            <div class="input-shell">
                <i class="bi bi-envelope input-icon" aria-hidden="true"></i>
                <input type="email" class="form-control" id="request_email" name="email"
                       value="<?= esc($recoveryEmail) ?>" placeholder="name@gmail.com"
                       autocomplete="email" inputmode="email" maxlength="254" required>
            </div>

            <?php if ($recoveryRetryAt > $now): ?>
                <p class="retry-note" id="recoveryRetryNote" data-retry-at="<?= $recoveryRetryAt ?>">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    <span data-retry-text>Please wait <?= esc(app_recovery_wait_label($recoveryRetryAt - $now)) ?> before trying again.</span>
                </p>
            <?php endif; ?>

            <button type="submit" class="btn-recovery mt-3">
                <i class="bi bi-send-fill" aria-hidden="true"></i>
                Request a code
            </button>
            <p class="manual-contact">
                No code is sent automatically. An administrator must verify you first.
            </p>
        </form>

        <form class="form-card form-card--muted" id="useCodeForm" method="POST" action="<?= base_url('forgot-password/reset') ?>">
            <?= csrf_field() ?>
            <span class="step-pill step-pill--waiting">
                <i class="bi bi-2-circle-fill" aria-hidden="true"></i>
                Step 2 &middot; Use code
            </span>
            <h3>Already have a code?</h3>
            <p class="card-help">
                After an administrator approves your request, the one-time code arrives at your registered
                Gmail address. It expires quickly and can be used only once.
            </p>

            <div class="mb-3">
                <label for="reset_email" class="form-label">Registered Gmail address</label>
                <div class="input-shell">
                    <i class="bi bi-envelope input-icon" aria-hidden="true"></i>
                    <input type="email" class="form-control" id="reset_email" name="email"
                           value="<?= esc($recoveryEmail) ?>" placeholder="name@gmail.com"
                           autocomplete="email" inputmode="email" maxlength="254" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="recovery_code" class="form-label">One-time recovery code</label>
                <div class="input-shell">
                    <i class="bi bi-key input-icon" aria-hidden="true"></i>
                    <input type="text" class="form-control" id="recovery_code" name="recovery_code"
                           placeholder="e.g. ABCD-1234-EF56" autocomplete="one-time-code"
                           autocapitalize="characters" spellcheck="false" required>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="new_password" class="form-label">New password</label>
                    <div class="input-shell">
                        <i class="bi bi-lock input-icon" aria-hidden="true"></i>
                        <input type="password" class="form-control password-control" id="new_password"
                               name="new_password" placeholder="At least 10 characters"
                               minlength="10" autocomplete="new-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="new_password"
                                aria-label="Show new password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <label for="confirm_password" class="form-label">Confirm new password</label>
                    <div class="input-shell">
                        <i class="bi bi-shield-lock input-icon" aria-hidden="true"></i>
                        <input type="password" class="form-control password-control" id="confirm_password"
                               name="confirm_password" placeholder="Type it again"
                               minlength="10" autocomplete="new-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="confirm_password"
                                aria-label="Show confirm password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>

            <p class="match-hint" id="passwordMatchHint" aria-live="polite">Passwords must be at least 10 characters and match.</p>

            <div class="security-note" role="note">
                <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                <span>Choosing a new password signs out every other device and clears older recovery credentials.</span>
            </div>

            <button type="submit" class="btn-recovery btn-recovery--dark">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                Reset password
            </button>
        </form>

        <div class="recovery-foot">
            <span>Traffic System &middot; Administrator-assisted recovery</span>
            <a href="<?= base_url('login') ?>">Back to sign in</a>
        </div>
    </section>
</main>

<script>
(function () {
    const emailInput = document.getElementById('request_email');
    const resetEmailInput = document.getElementById('reset_email');
    const password = document.getElementById('new_password');
    const confirm = document.getElementById('confirm_password');
    const hint = document.getElementById('passwordMatchHint');

    // Server-side limits are the source of truth. This only mirrors the known
    // retry time so the button cannot be pressed before the window ends.
    const retryNote = document.getElementById('recoveryRetryNote');
    if (retryNote) {
        const retryAt = parseInt(retryNote.getAttribute('data-retry-at'), 10);
        const retryText = retryNote.querySelector('[data-retry-text]');
        const requestButton = document.querySelector('#requestCodeForm button[type="submit"]');

        if (retryAt && retryText) {
            (function tickRetry() {
                const remaining = Math.max(0, Math.ceil(retryAt - (Date.now() / 1000)));

                if (remaining <= 0) {
                    retryNote.hidden = true;
                    if (requestButton) {
                        requestButton.disabled = false;
                        requestButton.removeAttribute('aria-disabled');
                    }
                    return;
                }

                const minutes = Math.floor(remaining / 60);
                const seconds = remaining % 60;
                retryText.textContent = 'Please wait '
                    + (minutes > 0 ? minutes + ' min ' : '')
                    + seconds + ' sec before trying again.';

                if (requestButton) {
                    requestButton.disabled = true;
                    requestButton.setAttribute('aria-disabled', 'true');
                }

                window.setTimeout(tickRetry, 1000);
            })();
        }
    }

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const target = document.getElementById(button.getAttribute('data-password-toggle'));
            if (!target) return;

            const visible = target.type === 'password';
            target.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', visible ? 'true' : 'false');
            button.setAttribute('aria-label', (visible ? 'Hide ' : 'Show ') + target.id.replace(/_/g, ' '));

            const icon = button.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', !visible);
                icon.classList.toggle('bi-eye-slash', visible);
            }
        });
    });

    function updateMatchHint() {
        if (!password || !confirm || !hint) return;

        hint.classList.remove('is-match', 'is-mismatch');

        if (confirm.value === '') {
            hint.textContent = 'Passwords must be at least 10 characters and match.';
            return;
        }

        if (password.value.length < 10) {
            hint.textContent = 'Use at least 10 characters.';
            return;
        }

        if (password.value === confirm.value) {
            hint.textContent = 'Passwords match. You can continue.';
            hint.classList.add('is-match');
        } else {
            hint.textContent = 'Passwords do not match yet.';
            hint.classList.add('is-mismatch');
        }
    }

    if (password && confirm) {
        password.addEventListener('input', updateMatchHint);
        confirm.addEventListener('input', updateMatchHint);
    }

    // Saves a few keystrokes when someone requests a code and then immediately
    // moves to the code form on the same page.
    if (emailInput && resetEmailInput) {
        emailInput.addEventListener('input', function () {
            if (resetEmailInput.value.trim() === '') {
                resetEmailInput.value = emailInput.value;
            }
        });
    }

    // Keep the number of submissions sane when a browser retries a slow POST.
    document.querySelectorAll('#requestCodeForm, #useCodeForm').forEach(function (form) {
        form.addEventListener('submit', function () {
            const button = form.querySelector('button[type="submit"]');
            if (!button) return;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Please wait...';
        });
    });
})();
</script>
<?= view('theme/posthog') ?>
<?= view('theme/pwa_scripts') ?>
</body>
</html>
