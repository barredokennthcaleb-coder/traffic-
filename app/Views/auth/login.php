<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Traffic System</title>
    <meta name="description" content="Official traffic citation and enforcement system for Kabankalan City. Sign in to manage citations, payments, and inspections, or verify a citation through the public lookup.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= base_url() ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('pwa-icons/favicon-32.png') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico') ?>">
    <link rel="preload" as="image" href="<?= base_url('img/pic-1.png') ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Traffic Citation &amp; Enforcement System">
    <meta property="og:title" content="Login - Traffic System">
    <meta property="og:description" content="Official traffic citation and enforcement system for Kabankalan City. Sign in to manage citations, payments, and inspections, or verify a citation through the public lookup.">
    <meta property="og:url" content="<?= base_url() ?>">
    <meta property="og:image" content="<?= base_url('img/og-image.jpg') ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Traffic Citation and Enforcement System">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Login - Traffic System">
    <meta name="twitter:description" content="Sign in to manage traffic citations and payments, or verify a citation through the public lookup.">
    <meta name="twitter:image" content="<?= base_url('img/og-image.jpg') ?>">
    <?= view('theme/pwa_head', ['pwaThemeDark' => '#faf3f3', 'pwaThemeLight' => '#faf3f3']) ?>
    <link href="<?= base_url('vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('vendor/bootstrap-icons/bootstrap-icons.css') ?>" rel="stylesheet">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            box-sizing: border-box;
            background: #faf3f3ff;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            position: relative;
            color: #1a202c;
        }
        /* blobs removed for clear white theme */
        .login-shell {
            width: 100%;
            max-width: 520px;
            border-radius: 28px;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.08);
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.06);
            background: #ffffff;
        }
        .brand-mark {
            width: 90px;
            height: 90px;
            margin: 0 auto 20px;
        }
        .brand-logo {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 18px;
            background: #f8f9fa;
            border: 1px solid rgba(0,0,0,0.05);
            padding: 8px;
            display: block;
            box-sizing: border-box;
        }
        .brand-fallback {
            width: 100%;
            height: 100%;
            display: grid;
            place-items: center;
            border: 1px solid rgba(0,0,0,0.05);
            border-radius: 18px;
            background: #f0fdf4;
            color: #059669;
            font-size: 1.5rem;
            font-weight: 800;
        }
        [hidden] {
            display: none !important;
        }
        .form-side {
            padding: 42px 40px;
            background: #ffffff;
            box-sizing: border-box;
            width: 100%;
        }
        .form-head {
            text-align: center;
        }
        .form-head h2 {
            margin: 0;
            font-size: 1.65rem;
            font-weight: 800;
            color: #1a202c;
        }
        .form-head p {
            margin-top: 6px;
            color: #64748b;
            margin-bottom: 22px;
        }
        .form-label {
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 0.5rem;
        }
        .input-group-text,
        .form-control,
        .password-toggle {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #2d3748;
        }
        .input-group-text {
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: #a0aec0;
        }
        .form-control {
            border-radius: 0 12px 12px 0;
            padding: 0.78rem 0.9rem;
        }
        .form-control::placeholder {
            color: #64748b;
        }
        .form-control:focus {
            border-color: #6ee7b7;
            box-shadow: 0 0 0 0.25rem rgba(16, 185, 129, 0.2);
            background: #ffffff;
            color: #1a202c;
        }
        #loginForm {
            width: 100%;
        }
        .login-field + .login-field {
            margin-top: 1.5rem;
        }
        .login-field .form-label {
            display: block;
        }
        .input-group {
            display: flex;
            align-items: stretch;
            width: 100%;
        }
        .input-group > .input-group-text {
            display: flex;
            flex: 0 0 42px;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
        }
        .input-group > .form-control {
            flex: 1 1 0;
            width: 1%;
            min-width: 0;
            box-sizing: border-box;
        }
        .login-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 1rem;
        }
        .login-options a {
            white-space: nowrap;
        }
        .form-check {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            min-width: 0;
        }
        .form-check-input {
            flex: 0 0 auto;
            margin: 0;
        }
        .remember-label {
            color: #64748b;
            font-size: 0.875rem;
        }
        .login-actions {
            display: grid;
            margin-top: 1.5rem;
        }
        .password-toggle {
            display: flex;
            flex: 0 0 48px;
            align-items: center;
            justify-content: center;
            border-left: none;
            border-radius: 0 12px 12px 0;
            cursor: pointer;
            padding: 0;
            color: #475569;
            font: inherit;
        }
        .password-toggle:hover {
            color: #047857;
            background: #f8fafc;
        }
        .password-toggle:focus-visible {
            position: relative;
            z-index: 1;
            outline: 2px solid #059669;
            outline-offset: 2px;
        }
        .password-toggle i {
            font-size: 1.1rem;
            line-height: 1;
        }
        .btn-login {
            border: none;
            border-radius: 12px;
            padding: 0.85rem;
            font-size: 1rem;
            font-weight: 700;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff;
            box-shadow: 0 10px 24px rgba(16, 185, 129, 0.3);
            transition: 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 44px;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(16, 185, 129, 0.4);
            color: #ffffff;
        }
        .login-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 1.25rem 0 1rem;
            color: #64748b;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .login-divider::before,
        .login-divider::after {
            content: '';
            flex: 1 1 auto;
            height: 1px;
            background: #e2e8f0;
        }
        .btn-google {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            min-height: 46px;
            padding: 0.7rem 1rem;
            border: 1px solid #dadce0;
            border-radius: 12px;
            background: #ffffff;
            color: #3c4043;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.2s ease, border-color 0.2s ease,
                        box-shadow 0.2s ease, transform 0.2s ease;
        }
        .btn-google:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #1a202c;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
            transform: translateY(-1px);
        }
        .btn-google:focus-visible {
            outline: 3px solid rgba(66, 133, 244, 0.45);
            outline-offset: 2px;
        }
        .btn-google svg {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }
        .google-signin-container {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 44px;
        }
        .google-signin-container > div {
            max-width: 100%;
        }
        .alert {
            border: none;
            border-radius: 12px;
        }
        .alert-success { background-color: #194336; color: #d0ffe8; }
        .alert-danger { background-color: #4a2530; color: #ffd7de; }
        .alert-warning { background-color: #57451f; color: #ffebb5; }
        .help-text {
            color: #64748b;
            font-size: 0.9rem;
            text-align: center;
            margin-top: 12px;
            margin-bottom: 0;
        }
        .login-legal {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.35rem 0.65rem;
            margin-top: 1.1rem;
            color: #64748b;
            font-size: 0.8rem;
            line-height: 1.4;
            text-align: center;
        }
        .login-legal a,
        .login-legal button {
            color: #047857;
            background: none;
            border: 0;
            padding: 0;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .login-legal a:hover,
        .login-legal button:hover {
            color: #064e3b;
            text-decoration: underline;
        }
        .login-legal :focus-visible {
            outline: 3px solid #047857;
            outline-offset: 2px;
            border-radius: 3px;
        }
        .login-support {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid #edf2f7;
            text-align: center;
        }
        .login-support-lead {
            margin: 0;
            color: #64748b;
            font-size: 0.85rem;
            line-height: 1.45;
        }
        .login-support-action {
            display: inline-block;
            margin-top: 2px;
            color: #047857;
            font-size: 0.86rem;
            font-weight: 500;
            line-height: 1.5;
            text-decoration: none;
        }
        .login-support-action:hover {
            color: #064e3b;
            text-decoration: underline;
        }
        .login-support-action:focus-visible {
            outline: 3px solid rgba(5, 150, 105, 0.35);
            outline-offset: 3px;
            border-radius: 4px;
        }
        .login-support-action.is-muted {
            color: #64748b;
            font-weight: 600;
        }
        button.login-support-action {
            padding: 0;
            border: 0;
            background: transparent;
            font-family: inherit;
            cursor: pointer;
        }
        .contact-modal {
            border: 0;
            border-radius: 20px;
            box-shadow: 0 24px 70px rgba(15, 23, 42, 0.2);
            overflow: hidden;
        }
        .contact-modal .modal-header {
            align-items: flex-start;
            padding: 20px 22px 16px;
            border-bottom: 1px solid #edf2f7;
        }
        .contact-modal .modal-title {
            margin: 0;
            color: #1a202c;
            font-size: 1.08rem;
            font-weight: 800;
            line-height: 1.3;
        }
        .contact-modal-eyebrow {
            margin: 0 0 3px;
            color: #047857;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .contact-modal .modal-body {
            padding: 16px 22px 22px;
        }
        .contact-modal-intro {
            margin: 0 0 14px;
            color: #64748b;
            font-size: 0.84rem;
            line-height: 1.5;
        }
        .contact-channel-list {
            display: grid;
            gap: 10px;
        }
        .contact-channel {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: #ffffff;
            color: #1a202c;
            text-decoration: none;
            transition: border-color 150ms ease, background-color 150ms ease,
                        box-shadow 150ms ease, transform 150ms ease;
        }
        .contact-channel:hover {
            border-color: #a7f3d0;
            background: #f0fdf4;
            color: #1a202c;
            box-shadow: 0 8px 20px rgba(5, 150, 105, 0.08);
            transform: translateY(-1px);
        }
        .contact-channel:focus-visible {
            outline: 3px solid rgba(5, 150, 105, 0.35);
            outline-offset: 2px;
        }
        .contact-channel-icon {
            display: grid;
            place-items: center;
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: #ecfdf5;
            color: #047857;
            font-size: 1.12rem;
        }
        .contact-channel-copy {
            display: flex;
            flex-direction: column;
            gap: 1px;
            min-width: 0;
        }
        .contact-channel-label {
            color: #1a202c;
            font-size: 0.83rem;
            font-weight: 700;
            line-height: 1.4;
        }
        .contact-channel-value {
            color: #64748b;
            font-size: 0.76rem;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }
        .contact-channel-arrow {
            flex: 0 0 auto;
            margin-left: auto;
            color: #94a3b8;
            font-size: 0.85rem;
        }
        .contact-channel:hover .contact-channel-arrow {
            color: #047857;
        }
        @media (prefers-reduced-motion: reduce) {
            .contact-channel {
                transition: none;
            }
            .contact-channel:hover {
                transform: none;
            }
            .modal.fade .modal-dialog {
                transition: none;
            }
        }
        .d-none {
            display: none !important;
        }
        .spinner-border {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 0.15em solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: spinner-border 0.75s linear infinite;
        }
        @keyframes spinner-border {
            to { transform: rotate(360deg); }
        }
        @media (max-width: 576px) {
            body {
                padding: 12px;
            }
            .login-shell {
                border-radius: 18px;
            }
            .brand-mark {
                width: 72px;
                height: 72px;
                margin-bottom: 12px;
            }
            .brand-logo,
            .brand-fallback {
                border-radius: 14px;
            }
            .form-side {
                padding: 20px 16px;
            }
            .form-head h2 {
                font-size: 1.3rem;
                line-height: 1.2;
            }
            .form-head p {
                font-size: 0.86rem;
                margin-bottom: 16px;
                line-height: 1.45;
            }
            .form-label {
                font-size: 0.86rem;
                margin-bottom: 0.35rem;
            }
            .form-control {
                /* 16px minimum stops iOS Safari from auto-zooming when typing */
                font-size: 16px;
                padding: 0.68rem 0.78rem;
            }
            .btn-login {
                font-size: 0.9rem;
                padding: 0.72rem;
            }
            .help-text {
                font-size: 0.8rem;
                line-height: 1.4;
            }
            .contact-modal .modal-header {
                padding: 18px 18px 14px;
            }
            .contact-modal .modal-body {
                padding: 14px 18px 18px;
            }
        }
    </style>
</head>
<body>

<?php
$support = is_array($supportContact ?? null) ? $supportContact : [];

$safeContactUrl = static function (mixed $value): string {
    $url = trim((string) $value);

    if ($url === '') {
        return '';
    }

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    $host   = parse_url($url, PHP_URL_HOST);

    return in_array($scheme, ['http', 'https'], true) && is_string($host) && $host !== ''
        ? $url
        : '';
};

$supportEmail = strtolower(trim((string) ($support['email'] ?? '')));
$supportEmail = filter_var($supportEmail, FILTER_VALIDATE_EMAIL) !== false ? $supportEmail : '';
$supportPhone = trim((string) ($support['phone'] ?? ''));
$supportPhoneHref = preg_replace('/[^\d+]/', '', $supportPhone);
$supportPhoneHref = preg_match('/\d/', $supportPhoneHref) ? $supportPhoneHref : '';
$supportFacebook = $safeContactUrl($support['facebook'] ?? '');
$supportMessenger = $safeContactUrl($support['messenger'] ?? '');
$supportContactPage = $safeContactUrl($support['contactPage'] ?? '');

$supportEmailUrl = $supportEmail !== ''
    ? 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode($supportEmail)
        . '&su=' . rawurlencode('Traffic System sign-in help')
    : '';

$contactChannels = [];

if ($supportContactPage !== '') {
    $contactChannels['contact_page'] = [
        'label'    => 'Contact page',
        'detail'   => "Open the administrator's contact page",
        'href'     => $supportContactPage,
        'icon'     => 'bi-globe2',
        'external' => true,
    ];
}

if ($supportFacebook !== '') {
    $contactChannels['facebook'] = [
        'label'    => 'Facebook',
        'detail'   => 'Visit the official administrator page',
        'href'     => $supportFacebook,
        'icon'     => 'bi-facebook',
        'external' => true,
    ];
}

if ($supportMessenger !== '') {
    $contactChannels['messenger'] = [
        'label'    => 'Messenger',
        'detail'   => 'Start a conversation with the administrator',
        'href'     => $supportMessenger,
        'icon'     => 'bi-messenger',
        'external' => true,
    ];
}

if ($supportEmailUrl !== '') {
    $contactChannels['email'] = [
        'label'    => 'Email via Gmail',
        'detail'   => $supportEmail,
        'href'     => $supportEmailUrl,
        'icon'     => 'bi-envelope',
        'external' => true,
    ];
}

if ($supportPhoneHref !== '') {
    $contactChannels['phone'] = [
        'label'    => 'Call or text',
        'detail'   => $supportPhone,
        'href'     => 'tel:' . $supportPhoneHref,
        'icon'     => 'bi-telephone',
        'external' => false,
    ];
}

$contactChannelCount = count($contactChannels);

// A preferred channel wins over the automatic one-channel / chooser rule.
// The saved settings store contact_page with an underscore; accepting the
// older hyphenated spelling keeps hand-written test or .env values working.
$preferredContactChannel = strtolower(trim((string) ($support['preferred'] ?? '')));
if ($preferredContactChannel === 'contact-page') {
    $preferredContactChannel = 'contact_page';
}

$primaryContactChannel = $preferredContactChannel !== '' && isset($contactChannels[$preferredContactChannel])
    ? $contactChannels[$preferredContactChannel]
    : ($contactChannelCount === 1 ? reset($contactChannels) : null);

$contactChannels = array_values($contactChannels);
?>
<div class="login-shell">
    <div class="form-side">
        <div class="form-head text-center">
            <div class="brand-mark">
                <img class="brand-logo" id="brandLogo" src="<?= base_url('img/pic-1.png') ?>" alt="Traffic System Logo" width="90" height="90" fetchpriority="high">
                <span class="brand-fallback" id="brandFallback" aria-hidden="true" hidden>TS</span>
            </div>
            <h2>Traffic System</h2>
            <p>Welcome back. Enter your credentials to continue.</p>
        </div>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i><?= esc(session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle me-2"></i><?= esc(session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('warning')): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?= esc(session()->getFlashdata('warning')) ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('login') ?>" method="POST" id="loginForm">
            <?= csrf_field() ?>
            <div class="login-field">
                <label for="email" class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                    <input type="email" name="email" class="form-control" id="email" 
                           placeholder="Enter your email" 
                           required 
                           value="<?= esc(old('email')) ?>"
                           autocomplete="email"
                           autocapitalize="none"
                           autocorrect="off"
                           spellcheck="false"
                           list="emailSuggestions">
                    <datalist id="emailSuggestions"></datalist>
                </div>
            </div>
            <div class="login-field">
                <label for="password" class="form-label">Password</label>
                <div class="input-group" id="passwordGroup">
                    <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                    <input type="password" name="password" class="form-control" id="password" 
                           placeholder="Enter your password" 
                           required
                           autocomplete="current-password"
                           autocapitalize="none"
                           autocorrect="off"
                           spellcheck="false">
                    <button type="button" class="password-toggle" id="togglePasswordButton"
                            aria-label="Show password" aria-pressed="false">
                        <i class="bi bi-eye" id="toggleIcon" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="login-options">
                 <!--<div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="rememberMe" value="1" checked style="border-color: #cbd5e0;">
                    <label class="remember-label" for="rememberMe">Remember me</label>
                </div>-->
            </div>

            <div class="login-actions">
                <button type="submit" class="btn btn-primary btn-login" id="submitBtn">
                    <span id="btnText">Sign In</span>
                    <span id="btnSpinner" class="spinner-border d-none" role="status" aria-hidden="true"></span>
                </button>
            </div>
        </form>

        <?php if (! empty($googleEnabled)): ?>
            <div class="login-divider"><span>or</span></div>
            <div class="google-signin-container">
                <div id="googleSigninButton"></div>
            </div>
            <div id="googleSigninError" class="alert alert-danger d-none mt-3" role="alert"></div>
            <noscript>
                <p class="help-text">Enable JavaScript to sign in with Google.</p>
            </noscript>
        <?php endif; ?>

        <div class="login-support">
            <p class="login-support-lead">Have trouble logging in?</p>

            <?php if ($primaryContactChannel !== null): ?>
                <a class="login-support-action" href="<?= esc($primaryContactChannel['href']) ?>"
                   <?php if ($primaryContactChannel['external']): ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>
                   aria-label="Contact the administrator<?= $primaryContactChannel['external'] ? ', opens in a new tab' : '' ?>">
                    Contact admin
                </a>
            <?php elseif ($contactChannelCount > 1): ?>
                <button type="button" class="login-support-action"
                        data-bs-toggle="modal" data-bs-target="#adminContactModal"
                        aria-haspopup="dialog" aria-controls="adminContactModal"
                        aria-label="Open administrator contact options">
                    Contact admin
                </button>
            <?php else: ?>
                <span class="login-support-action is-muted">Contact your administrator</span>
            <?php endif; ?>
        </div>
        <div class="text-center mt-3">
            <button type="button" class="pwa-install-inline" data-pwa-install hidden>
                <i class="bi bi-download" aria-hidden="true"></i>
                Install app
            </button>
        </div>
        <div class="login-legal">
            <a href="<?= base_url('privacy') ?>">Privacy Policy</a>
            <span aria-hidden="true">&middot;</span>
            <a href="<?= base_url('terms') ?>">Terms of Use</a>
            <span aria-hidden="true">&middot;</span>
            <button type="button" data-cookie-settings>Cookie settings</button>
        </div>
    </div>
</div>

<?php if ($primaryContactChannel === null && $contactChannelCount > 1): ?>
    <div class="modal fade" id="adminContactModal" tabindex="-1"
         aria-labelledby="adminContactModalLabel" aria-describedby="adminContactModalIntro" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content contact-modal">
                <div class="modal-header">
                    <div>
                        <p class="contact-modal-eyebrow">Traffic System</p>
                        <h2 class="modal-title" id="adminContactModalLabel">Contact administrator</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="contact-modal-intro" id="adminContactModalIntro">
                        Choose how you would like to reach the administrator for account setup,
                        sign-in, or password help.
                    </p>
                    <div class="contact-channel-list">
                        <?php foreach ($contactChannels as $channel): ?>
                            <a class="contact-channel" href="<?= esc($channel['href']) ?>"
                               <?php if ($channel['external']): ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>>
                                <span class="contact-channel-icon">
                                    <i class="bi <?= esc($channel['icon'], 'attr') ?>" aria-hidden="true"></i>
                                </span>
                                <span class="contact-channel-copy">
                                    <span class="contact-channel-label"><?= esc($channel['label']) ?></span>
                                    <span class="contact-channel-value"><?= esc($channel['detail']) ?></span>
                                </span>
                                <i class="bi <?= $channel['external'] ? 'bi-box-arrow-up-right' : 'bi-arrow-right' ?> contact-channel-arrow" aria-hidden="true"></i>
                                <?php if ($channel['external']): ?>
                                    <span class="visually-hidden"> (opens in a new tab)</span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="<?= base_url('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script>
    const brandLogo = document.getElementById('brandLogo');
    const brandFallback = document.getElementById('brandFallback');

    function showBrandFallback() {
        brandLogo.hidden = true;
        brandFallback.hidden = false;
    }

    brandLogo.addEventListener('error', showBrandFallback);
    if (brandLogo.complete && brandLogo.naturalWidth === 0) {
        showBrandFallback();
    }

    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('toggleIcon');
        const toggleButton = document.getElementById('togglePasswordButton');
        const showPassword = passwordInput.type === 'password';

        if (showPassword) {
            passwordInput.type = 'text';
            toggleIcon.classList.remove('bi-eye');
            toggleIcon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            toggleIcon.classList.remove('bi-eye-slash');
            toggleIcon.classList.add('bi-eye');
        }

        toggleButton.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
        toggleButton.setAttribute('aria-pressed', String(showPassword));
    }

    document.getElementById('togglePasswordButton').addEventListener('click', togglePassword);

    function resetLoginBtn() {
        const btn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const spinner = document.getElementById('btnSpinner');
        if (btn && btnText && spinner) {
            btn.disabled = false;
            btnText.textContent = 'Sign In';
            spinner.classList.add('d-none');
        }
    }

    window.addEventListener('pageshow', resetLoginBtn);

    document.getElementById('loginForm').addEventListener('submit', function(e) {
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value.trim();

        if (!email || !password) {
            resetLoginBtn();
            return;
        }

        if (email) {
            saveEmail(email);
        }

        const btn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const spinner = document.getElementById('btnSpinner');
        
        btn.disabled = true;
        btnText.textContent = 'Signing in...';
        spinner.classList.remove('d-none');
    });

    // Handle Recently Used Accounts
    function saveEmail(email) {
        let savedEmails = JSON.parse(localStorage.getItem('traffic_saved_emails') || '[]');
        if (!savedEmails.includes(email)) {
            savedEmails.push(email);
            // Keep only last 5 accounts
            if (savedEmails.length > 5) savedEmails.shift();
            localStorage.setItem('traffic_saved_emails', JSON.stringify(savedEmails));
        }
    }

    function loadSavedEmails() {
        const savedEmails = JSON.parse(localStorage.getItem('traffic_saved_emails') || '[]');
        const datalist = document.getElementById('emailSuggestions');
        
        if (savedEmails.length > 0) {
            datalist.innerHTML = savedEmails.map(email => `<option value="${email}">`).join('');
            
            // Also show a small hint if it's the first visit back
            if (!document.getElementById('email').value && savedEmails.length > 0) {
                // Optional: you could auto-fill the last one or just let the datalist handle it
            }
        }
    }

    // Initialize on load
    document.addEventListener('DOMContentLoaded', loadSavedEmails);
</script>

<?php if (! empty($googleEnabled)): ?>
<script>
(function () {
    const googleConfig = <?= json_encode([
        'clientId'      => $googleClientId,
        'nonce'         => $googleNonce,
        'credentialUrl' => site_url('auth/google/credential'),
        'csrfName'      => csrf_token(),
        'csrfHash'      => csrf_hash(),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function showGoogleError(message) {
        const box = document.getElementById('googleSigninError');
        if (!box) {
            return;
        }
        box.textContent = message;
        box.classList.remove('d-none');
    }

    function setGoogleLoading(loading) {
        const container = document.getElementById('googleSigninButton');
        if (!container) {
            return;
        }
        container.style.opacity = loading ? '0.6' : '1';
        container.style.pointerEvents = loading ? 'none' : 'auto';
    }

    window.handleGoogleCredential = function (response) {
        if (!response || !response.credential) {
            showGoogleError('Google did not return a sign-in credential. Please try again.');
            return;
        }

        setGoogleLoading(true);

        const body = new URLSearchParams();
        body.set('credential', response.credential);
        body.set(googleConfig.csrfName, googleConfig.csrfHash);

        fetch(googleConfig.credentialUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body.toString()
        }).then(async function (response) {
            let data = {};
            try {
                data = await response.json();
            } catch (error) {
                // The server may have returned an HTML error page.
            }

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Google authentication failed. Please try again.');
            }

            window.location.assign(data.redirect);
        }).catch(function (error) {
            showGoogleError(error.message || 'Google authentication failed. Please try again.');
            setGoogleLoading(false);
        });
    };

    window.initGoogleSignIn = function () {
        if (!window.google || !google.accounts || !google.accounts.id) {
            showGoogleError('Google sign-in could not load. Check your connection and try again.');
            return;
        }

        const container = document.getElementById('googleSigninButton');
        if (!container) {
            return;
        }

        try {
            const available = container.parentElement
                ? container.parentElement.clientWidth
                : 400;
            const width = Math.max(200, Math.min(400, available || 400));

            google.accounts.id.initialize({
                client_id: googleConfig.clientId,
                callback: window.handleGoogleCredential,
                nonce: googleConfig.nonce,
                ux_mode: 'popup',
                auto_select: false,
                cancel_on_tap_outside: true
            });

            google.accounts.id.renderButton(container, {
                type: 'standard',
                theme: 'outline',
                size: 'large',
                text: 'continue_with',
                shape: 'rectangular',
                logo_alignment: 'left',
                width: width
            });
        } catch (error) {
            showGoogleError('Google sign-in could not start. Refresh the page and try again.');
        }
    };

    window.addEventListener('load', function () {
        window.setTimeout(function () {
            if (!window.google || !google.accounts || !google.accounts.id) {
                showGoogleError('Google sign-in could not load. Check your connection or ad blocker and refresh the page.');
            }
        }, 4000);
    });
})();
</script>
<script src="https://accounts.google.com/gsi/client" async defer onload="initGoogleSignIn()"></script>
<?php endif; ?>

<?= view('theme/posthog') ?>
<?= view('theme/pwa_scripts') ?>
<?= view('theme/cookie_consent') ?>
</body>
</html>
