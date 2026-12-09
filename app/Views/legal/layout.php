<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?> - Traffic System</title>
    <meta name="description" content="<?= esc($description) ?>">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= esc(base_url($active)) ?>">
    <?= view('theme/pwa_head', ['pwaThemeDark' => '#0f172a', 'pwaThemeLight' => '#0f172a']) ?>
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Traffic Citation &amp; Enforcement System">
    <meta property="og:title" content="<?= esc($title) ?> - Traffic System">
    <meta property="og:description" content="<?= esc($description) ?>">
    <meta property="og:url" content="<?= esc(base_url($active)) ?>">
    <meta property="og:image" content="<?= base_url('img/og-image.jpg') ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Traffic Citation and Enforcement System">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= esc($title) ?> - Traffic System">
    <meta name="twitter:description" content="<?= esc($description) ?>">
    <meta name="twitter:image" content="<?= base_url('img/og-image.jpg') ?>">
    <style>
        :root {
            color-scheme: dark;
            --page-bg: #0f172a;
            --page-bg-2: #1e293b;
            --card: #ffffff;
            --ink: #0f172a;
            --muted: #475569;
            --line: #e2e8f0;
            --brand: #047857;
            --brand-strong: #065f46;
            --on-dark: #f8fafc;
            --on-dark-muted: #cbd5e1;
            --on-dark-link: #a7f3d0;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--page-bg) 0%, var(--page-bg-2) 100%);
            color: var(--on-dark);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            line-height: 1.6;
        }
        a { color: var(--brand); }
        .legal-header {
            max-width: 960px;
            margin: 0 auto;
            padding: 1.25rem 1rem 0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem 1.25rem;
        }
        .legal-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--on-dark);
            text-decoration: none;
        }
        .legal-brand img {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            padding: 4px;
            object-fit: contain;
        }
        .legal-brand strong { display: block; font-size: 1rem; line-height: 1.2; }
        .legal-brand small { display: block; color: var(--on-dark-muted); font-size: 0.76rem; }
        .legal-nav { display: flex; flex-wrap: wrap; gap: 0.4rem 1rem; font-size: 0.86rem; }
        .legal-nav a { color: var(--on-dark-link); text-decoration: none; font-weight: 600; }
        .legal-nav a:hover { text-decoration: underline; }
        .legal-nav a[aria-current="page"] { color: #ffffff; text-decoration: underline; text-underline-offset: 3px; }
        .legal-wrap {
            max-width: 860px;
            margin: 1.25rem auto 0;
            padding: 1.5rem 1.75rem 2rem;
            background: var(--card);
            color: var(--ink);
            border-radius: 20px;
            box-shadow: 0 24px 60px rgba(2, 6, 23, 0.35);
        }
        .legal-updated { margin: 0 0 0.35rem; color: var(--muted); font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; }
        h1 { margin: 0 0 1rem; font-size: clamp(1.55rem, 3vw, 2rem); line-height: 1.2; }
        h2 { margin: 1.6rem 0 0.45rem; font-size: 1.06rem; line-height: 1.3; }
        p, ul, ol { margin: 0 0 0.85rem; }
        ul, ol { padding-left: 1.35rem; }
        li { margin-bottom: 0.3rem; }
        .legal-wrap a { color: var(--brand); font-weight: 600; }
        .legal-wrap a:hover { color: var(--brand-strong); }
        .legal-note { padding: 0.85rem 1rem; border-left: 4px solid #10b981; background: #ecfdf5; color: #064e3b; border-radius: 0 10px 10px 0; font-size: 0.92rem; }
        .legal-actions { display: flex; flex-wrap: wrap; gap: 0.65rem; margin-top: 1.75rem; padding-top: 1.25rem; border-top: 1px solid var(--line); }
        .legal-actions a { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 0.55rem 1rem; border-radius: 10px; text-decoration: none; font-weight: 700; }
        .legal-actions .btn-primary { background: var(--brand); color: #ffffff; }
        .legal-actions .btn-primary:hover { background: var(--brand-strong); }
        .legal-actions .btn-ghost { border: 1px solid #94a3b8; color: #1e293b; }
        .legal-actions .btn-ghost:hover { background: #f1f5f9; }
        .legal-footer {
            max-width: 860px;
            margin: 1rem auto 1.5rem;
            padding: 0 1rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.4rem 0.7rem;
            color: var(--on-dark-muted);
            font-size: 0.82rem;
            text-align: center;
        }
        .legal-footer a, .legal-footer button {
            color: #e2e8f0;
            background: none;
            border: 0;
            padding: 0;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .legal-footer a:hover, .legal-footer button:hover { color: #ffffff; text-decoration: underline; }
        :focus-visible { outline: 3px solid #34d399; outline-offset: 2px; }
        .legal-wrap :focus-visible { outline-color: #047857; }
        @media (max-width: 640px) {
            .legal-wrap { margin: 0.85rem 0.75rem 0; padding: 1.25rem 1.15rem 1.6rem; border-radius: 16px; }
        }
    </style>
</head>
<body>
    <header class="legal-header">
        <a class="legal-brand" href="<?= base_url() ?>">
            <img src="<?= base_url('img/pic-1.png') ?>" alt="Traffic System Logo" width="48" height="48">
            <span>
                <strong>Traffic System</strong>
                <small>Citation &amp; Enforcement</small>
            </span>
        </a>
        <nav class="legal-nav" aria-label="Legal pages">
            <a href="<?= base_url('lookup') ?>">Public lookup</a>
            <a href="<?= base_url('privacy') ?>"<?= $active === 'privacy' ? ' aria-current="page"' : '' ?>>Privacy</a>
            <a href="<?= base_url('terms') ?>"<?= $active === 'terms' ? ' aria-current="page"' : '' ?>>Terms</a>
            <a href="<?= base_url('login') ?>">Sign in</a>
        </nav>
    </header>

    <main class="legal-wrap">
        <p class="legal-updated">Last updated: December 9, 2026</p>
        <h1><?= esc($title) ?></h1>
        <?= $content ?>
        <div class="legal-actions">
            <a class="btn-primary" href="<?= base_url('login') ?>">Back to sign in</a>
            <a class="btn-ghost" href="<?= base_url('lookup') ?>">Public citation lookup</a>
        </div>
    </main>

    <footer class="legal-footer">
        <a href="<?= base_url('privacy') ?>">Privacy Policy</a>
        <span aria-hidden="true">&middot;</span>
        <a href="<?= base_url('terms') ?>">Terms of Use</a>
        <span aria-hidden="true">&middot;</span>
        <button type="button" data-cookie-settings>Cookie settings</button>
    </footer>

    <?= view('theme/cookie_consent') ?>
</body>
</html>
