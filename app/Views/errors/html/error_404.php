<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0f172a">
    <title>Page not found - Traffic System</title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('pwa-icons/favicon-32.png') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico') ?>">
    <style>
        :root {
            color-scheme: dark;
            --bg: #0f172a;
            --bg-2: #1e293b;
            --ink: #f8fafc;
            --muted: #cbd5e1;
            --brand: #10b981;
            --brand-dark: #047857;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 1.25rem;
            background: linear-gradient(135deg, var(--bg) 0%, var(--bg-2) 100%);
            color: var(--ink);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            line-height: 1.55;
        }
        .not-found {
            width: 100%;
            max-width: 560px;
            padding: 2.25rem 1.75rem 2rem;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 22px;
            background: rgba(15, 23, 42, 0.72);
            box-shadow: 0 24px 70px rgba(2, 6, 23, 0.5);
            text-align: center;
            backdrop-filter: blur(10px);
        }
        .seal {
            width: 76px;
            height: 76px;
            margin: 0 auto 1rem;
            display: grid;
            place-items: center;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            padding: 8px;
        }
        .seal img { width: 100%; height: 100%; object-fit: contain; }
        .code {
            margin: 0;
            color: var(--brand);
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }
        h1 {
            margin: 0.35rem 0 0.5rem;
            font-size: clamp(1.7rem, 5vw, 2.35rem);
            line-height: 1.15;
        }
        p { margin: 0 auto 0.75rem; color: var(--muted); max-width: 42ch; }
        .detail {
            margin-top: 1rem;
            padding: 0.75rem 0.9rem;
            border-radius: 10px;
            border: 1px solid rgba(248, 250, 252, 0.14);
            background: rgba(2, 6, 23, 0.35);
            color: #e2e8f0;
            font-size: 0.82rem;
            text-align: left;
            overflow-wrap: anywhere;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.6rem;
            margin-top: 1.5rem;
        }
        .actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0.6rem 1.1rem;
            border-radius: 11px;
            font-weight: 700;
            text-decoration: none;
        }
        .btn-primary { background: var(--brand); color: #052e2b; }
        .btn-primary:hover { background: #34d399; }
        .btn-ghost { border: 1px solid rgba(248, 250, 252, 0.35); color: var(--ink); }
        .btn-ghost:hover { background: rgba(248, 250, 252, 0.1); }
        .foot {
            margin-top: 1.4rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(248, 250, 252, 0.12);
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.4rem 0.7rem;
            color: var(--muted);
            font-size: 0.8rem;
        }
        .foot a { color: #e2e8f0; font-weight: 600; text-decoration: none; }
        .foot a:hover { color: #fff; text-decoration: underline; }
        :focus-visible { outline: 3px solid #34d399; outline-offset: 2px; }
    </style>
</head>
<body>
    <main class="not-found">
        <div class="seal">
            <img src="<?= base_url('img/pic-1.png') ?>" alt="Traffic System Logo" width="76" height="76">
        </div>
        <p class="code">Error 404</p>
        <h1>Page not found</h1>
        <p>The page you followed may have moved, or the address may be incomplete. Check the link and try again.</p>

        <?php if (ENVIRONMENT !== 'production' && ! empty($message)) : ?>
            <p class="detail"><?= nl2br(esc($message)) ?></p>
        <?php endif; ?>

        <div class="actions">
            <a class="btn-primary" href="<?= base_url('login') ?>">Back to sign in</a>
            <a class="btn-ghost" href="<?= base_url('lookup') ?>">Public citation lookup</a>
        </div>

        <div class="foot">
            <a href="<?= base_url('privacy') ?>">Privacy Policy</a>
            <span aria-hidden="true">&middot;</span>
            <a href="<?= base_url('terms') ?>">Terms of Use</a>
        </div>
    </main>
</body>
</html>
