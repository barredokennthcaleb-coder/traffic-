<?php
/**
 * Cookie notice shared by the public pages and the admin shell.
 *
 * Essential cookies (session + CSRF) keep the app working. The only optional
 * tracking is PostHog session replay, which starts only after "Accept all".
 * The choice is written to localStorage plus a cookie so posthog.js and the
 * server can both see it on the next request.
 */
?>
<style>
    #traffic-cookie-banner[hidden] { display: none !important; }
    #traffic-cookie-banner {
        position: fixed;
        left: 1rem;
        right: 1rem;
        bottom: 1rem;
        z-index: 2000;
        max-width: 680px;
        margin: 0 auto;
        padding: 1rem 1.1rem;
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 16px;
        background: #0f172a;
        color: #f8fafc;
        box-shadow: 0 18px 50px rgba(2, 6, 23, 0.45);
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
        font-size: 0.88rem;
        line-height: 1.5;
    }
    #traffic-cookie-banner p { margin: 0 0 0.7rem; }
    #traffic-cookie-banner a { color: #a7f3d0; font-weight: 600; }
    #traffic-cookie-banner .cookie-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        justify-content: flex-end;
    }
    #traffic-cookie-banner button {
        min-height: 40px;
        padding: 0.5rem 0.9rem;
        border-radius: 9px;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
    }
    #traffic-cookie-banner .cookie-secondary {
        border: 1px solid rgba(248, 250, 252, 0.4);
        background: transparent;
        color: #f8fafc;
    }
    #traffic-cookie-banner .cookie-primary {
        border: 1px solid #10b981;
        background: #10b981;
        color: #052e2b;
    }
    #traffic-cookie-banner button:hover { filter: brightness(1.08); }
    #traffic-cookie-banner button:focus-visible {
        outline: 3px solid #34d399;
        outline-offset: 2px;
    }
    @media (max-width: 520px) {
        #traffic-cookie-banner { left: 0.6rem; right: 0.6rem; bottom: 0.6rem; padding: 0.9rem; }
        #traffic-cookie-banner .cookie-actions { justify-content: stretch; }
        #traffic-cookie-banner button { flex: 1 1 140px; }
    }
    @media print { #traffic-cookie-banner { display: none !important; } }
</style>
<div id="traffic-cookie-banner" role="dialog" aria-label="Cookie notice" hidden>
    <p>
        We use essential cookies to keep you signed in and protect forms. Optional
        session-replay analytics runs only if you allow it. Read the
        <a href="<?= base_url('privacy') ?>">Privacy Policy</a>.
    </p>
    <div class="cookie-actions">
        <button type="button" class="cookie-secondary" data-cookie-choice="denied">Essential only</button>
        <button type="button" class="cookie-primary" data-cookie-choice="granted">Accept all</button>
    </div>
</div>
<script>
    (function () {
        var banner = document.getElementById('traffic-cookie-banner');
        if (!banner) return;

        var KEY = 'cookie_consent';

        function readChoice() {
            try {
                var stored = window.localStorage.getItem(KEY)
                    || window.localStorage.getItem('posthog_consent');
                if (stored === 'granted' || stored === 'denied') return stored;
            } catch (error) {
                // Private mode: fall through to the cookie.
            }

            var match = document.cookie.match(/(?:^|;\s*)(?:cookie_consent|analytics_consent)=(granted|denied)\b/);
            return match ? match[1] : null;
        }

        function writeChoice(choice) {
            try {
                window.localStorage.setItem(KEY, choice);
                window.localStorage.setItem('posthog_consent', choice);
            } catch (error) {
                // Without storage the choice lasts for this page load only.
            }

            var cookie = KEY + '=' + choice + '; path=/; max-age=15552000; SameSite=Lax';
            if (window.location.protocol === 'https:') cookie += '; Secure';
            document.cookie = cookie;

            window.dispatchEvent(new CustomEvent('traffic:consent', { detail: { choice: choice } }));
        }

        function show() {
            banner.hidden = false;
        }

        function hide() {
            banner.hidden = true;
        }

        if (readChoice() === null) show();

        banner.addEventListener('click', function (event) {
            var button = event.target.closest('[data-cookie-choice]');
            if (!button) return;
            writeChoice(button.getAttribute('data-cookie-choice'));
            hide();
        });

        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('[data-cookie-settings]');
            if (!trigger) return;
            event.preventDefault();
            show();
        });

        window.TrafficConsent = { open: show, close: hide };
    })();
</script>
