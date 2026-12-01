/**
 * Contract tests for public/js/app-nav.js.
 *
 * A tiny fake window/document is enough to exercise the parts that must not
 * regress: plain links are intercepted with the navigation header, the
 * zero-reload budget never reloads the document on a refresh, and
 * ineligible links are left to the browser.
 *
 * Run:  node tests/js/app-nav.test.js
 */
'use strict';

const assert = require('assert');
const path = require('path');

const ENGINE = path.join(__dirname, '..', '..', 'public', 'js', 'app-nav.js');

function loadEngine(options) {
    options = options || {};
    const listeners = { document: {}, window: {} };
    const calls = { fetch: [], reload: 0, assign: [] };

    const location = {
        href: options.href || 'http://localhost/violators',
        origin: 'http://localhost',
        protocol: 'http:',
        pathname: '/violators',
        search: '',
        hash: '',
        assign(href) { calls.assign.push(href); },
        reload() { calls.reload += 1; }
    };

    const doc = {
        addEventListener(type, fn) {
            (listeners.document[type] = listeners.document[type] || []).push(fn);
        },
        removeEventListener(type, fn) {
            listeners.document[type] = (listeners.document[type] || []).filter((f) => f !== fn);
        },
        getElementById() { return null; },
        querySelectorAll() { return []; }
    };

    const win = {
        location,
        document: doc,
        addEventListener(type, fn) {
            (listeners.window[type] = listeners.window[type] || []).push(fn);
        },
        removeEventListener(type, fn) {
            listeners.window[type] = (listeners.window[type] || []).filter((f) => f !== fn);
        },
        setTimeout(fn, ms) { return setTimeout(fn, ms); },
        clearTimeout(id) { return clearTimeout(id); },
        setInterval(fn, ms) { return setInterval(fn, ms); },
        clearInterval(id) { return clearInterval(id); },
        scrollTo() {},
        dispatchEvent() {}
    };

    global.window = win;
    global.document = doc;
    Object.defineProperty(global, 'navigator', {
        value: { onLine: true },
        configurable: true,
        writable: true
    });
    global.fetch = function (url, init) {
        calls.fetch.push({ url, init });
        if (options.fetchResponse === 'abort') {
            return Promise.reject(Object.assign(new Error('aborted'), { name: 'AbortError' }));
        }
        return Promise.reject(new Error('offline'));
    };

    delete require.cache[require.resolve(ENGINE)];
    require(ENGINE);

    return { api: win.AppNavigation, listeners, calls, location, doc, win };
}

function plainAnchor(href) {
    return {
        href,
        hasAttribute() { return false; },
        getAttribute(name) { return name === 'href' ? href : ''; },
        dataset: {},
        closest() { return null; }
    };
}

function clickEvent(anchor) {
    return {
        defaultPrevented: false,
        button: 0,
        metaKey: false,
        ctrlKey: false,
        shiftKey: false,
        altKey: false,
        target: { closest() { return anchor; } },
        preventDefault() { this.defaultPrevented = true; }
    };
}

function rowClickEvent(row) {
    return {
        defaultPrevented: false,
        button: 0,
        metaKey: false,
        ctrlKey: false,
        shiftKey: false,
        altKey: false,
        target: {
            closest(selector) {
                if (selector === '[data-nav-href]') return row;
                return null;
            }
        },
        preventDefault() { this.defaultPrevented = true; }
    };
}

function fire(env, type, event) {
    (env.listeners.document[type] || []).forEach((fn) => fn(event));
    (env.listeners.window[type] || []).forEach((fn) => fn(event));
}

(async function run() {
    // 1. Public API and the zero-reload rule: every refresh is in place.
    {
        const env = loadEngine({ fetchResponse: 'abort' });
        assert.strictEqual(env.api.MAX_AUTO_RELOADS, 0, 'reload budget must be zero');
        await env.api.refresh('first');
        assert.strictEqual(env.calls.reload, 0, 'first refresh must not reload the document');
        assert.strictEqual(env.api.autoReloadsUsed, 0);
        await env.api.refresh('second');
        assert.strictEqual(env.calls.reload, 0, 'second refresh must not reload the document');
        assert.ok(env.calls.fetch.length >= 2, 'both refreshes re-fetch in place');
    }

    // 2. A plain internal link is intercepted and fetched with the header.
    {
        const env = loadEngine({ fetchResponse: 'abort' });
        const event = clickEvent(plainAnchor('http://localhost/violators?status=paid'));
        fire(env, 'click', event);
        await new Promise((resolve) => setImmediate(resolve));
        assert.strictEqual(event.defaultPrevented, true, 'plain link should not navigate natively');
        assert.strictEqual(env.calls.assign.length, 0, 'no fallback load for an aborted fetch');
        assert.strictEqual(env.calls.fetch.length, 1);
        assert.strictEqual(env.calls.fetch[0].init.headers['X-App-Navigation'], '1');
    }

    // 3. Links the engine cannot safely swap stay native.
    {
        const env = loadEngine();
        const external = clickEvent(plainAnchor('https://example.com/other'));
        fire(env, 'click', external);
        const print = clickEvent(plainAnchor('http://localhost/violators/report/3?print=1'));
        fire(env, 'click', print);
        assert.strictEqual(external.defaultPrevented, false, 'external links stay native');
        assert.strictEqual(print.defaultPrevented, false, 'print views stay native');
        assert.strictEqual(env.calls.fetch.length, 0);
    }

    // 4. Rows that carry data-nav-href use the same in-place engine.
    {
        const env = loadEngine({ fetchResponse: 'abort' });
        const row = {
            getAttribute(name) { return name === 'data-nav-href' ? 'http://localhost/violators/42' : ''; }
        };
        const event = rowClickEvent(row);
        fire(env, 'click', event);
        await new Promise((resolve) => setImmediate(resolve));
        assert.strictEqual(event.defaultPrevented, true, 'row click should not navigate natively');
        assert.strictEqual(env.calls.fetch.length, 1, 'row click should fetch in place');
        assert.strictEqual(env.calls.fetch[0].init.headers['X-App-Navigation'], '1');
    }

    // 5. The performance guardrails are exposed for the shell contract tests.
    {
        const env = loadEngine();
        assert.strictEqual(env.api.MAX_PREFETCH_CONCURRENCY, 2);
        assert.strictEqual(env.api.NAV_TIMEOUT, 15000);
    }

    // 6. A hash-only history step is the browser's job, not a full reload.
    {
        const env = loadEngine();
        env.location.href = 'http://localhost/violators#tickets';
        env.location.hash = '#tickets';
        fire(env, 'popstate', {});
        assert.strictEqual(env.calls.reload, 0, 'hash-only popstate must not reload');
        assert.strictEqual(env.calls.fetch.length, 0, 'hash-only popstate must not fetch');
    }

    // 7. A report filter GET form swaps in place instead of reloading the shell.
    {
        const env = loadEngine({ fetchResponse: 'abort' });
        const originalFormData = global.FormData;
        global.FormData = class {
            entries() {
                return [['period_type', 'monthly'], ['month', '11'], ['status', '']];
            }
        };
        const form = {
            tagName: 'FORM',
            hasAttribute() { return false; },
            getAttribute(name) {
                if (name === 'method') return 'GET';
                if (name === 'action') return 'http://localhost/reports/violations';
                return '';
            },
            closest() { return null; }
        };
        const event = {
            defaultPrevented: false,
            target: form,
            preventDefault() { this.defaultPrevented = true; }
        };
        fire(env, 'submit', event);
        await new Promise((resolve) => setImmediate(resolve));
        global.FormData = originalFormData;

        assert.strictEqual(event.defaultPrevented, true, 'filter form must not trigger a document reload');
        assert.strictEqual(env.calls.assign.length, 0, 'no fallback load for an aborted fetch');
        assert.strictEqual(env.calls.fetch.length, 1, 'filter form should fetch in place');
        assert.strictEqual(new URL(env.calls.fetch[0].url).searchParams.get('period_type'), 'monthly');
        assert.strictEqual(env.calls.fetch[0].init.headers['X-App-Navigation'], '1');
    }

    // 8. Navigation never hides the incoming block or waits for an artificial
    //    beat. The only bounded wait is real page CSS, so styled screens cannot
    //    paint as raw numbers while their stylesheet is still in flight.
    {
        const fs = require('fs');
        const src = fs.readFileSync(ENGINE, 'utf8');
        assert.ok(src.includes('NAV_MIN_MS       = 0'), 'no minimum navigation hold');
        assert.ok(src.includes('NAV_ENTER_MS     = 0'), 'no entrance fade wait');
        assert.ok(!src.includes("classList.add('app-nav-waiting')"), 'the new block is never hidden');
        assert.ok(src.includes('STYLE_WAIT_MS    = 900'), 'page styles have a bounded warm-up');
        assert.ok(src.includes('preloadPageStyles(doc)'), 'next-page styles are warmed before the swap');
        assert.ok(src.includes('styleAlreadyReady(href)'), 'already-loaded styles resolve without a second wait');
        assert.ok(src.includes('setBusy(false)'), 'busy state clears immediately');
        assert.ok(src.includes("classList.add('is-nav-source')"), 'the clicked control acknowledges the tap');
        assert.ok(src.includes("dispatchEvent(new Event('pagehide'))"), 'outgoing page tears down before navigation');
        assert.ok(src.includes('MAX_PREFETCH = 12'), 'visited screens stay in the in-memory cache');
        assert.ok(src.includes('rememberPrefetch(url, result)'), 'every fetched screen is cached for the next visit');
    }

    // 9. A swapped screen announces its title without firing a document load.
    {
        const fs = require('fs');
        const src = fs.readFileSync(ENGINE, 'utf8');
        const layout = fs.readFileSync(path.join(__dirname, '..', '..', 'app', 'Views', 'layouts', 'admin.php'), 'utf8');
        assert.ok(src.includes("getElementById('appNavAnnouncer')"), 'engine updates the live region');
        assert.ok(src.includes("announcer.textContent = announced + ' loaded'"), 'announcement names the destination');
        assert.ok(layout.includes('id="appNavAnnouncer"'), 'layout provides the live region');
        assert.ok(layout.includes('aria-live="polite"'), 'announcement is polite');
    }

    console.log('app-nav: 9 checks passed');
})().catch((err) => {
    console.error(err);
    process.exitCode = 1;
});
