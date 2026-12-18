/* ============================================================================
   Traffic Citation & Enforcement System — in-place navigation
   ----------------------------------------------------------------------------
   Keeps the application shell (sidebar, top bar, theme, collapse state) mounted
   and replaces only the content block when the user moves between sections.
   No cross-fade, no entrance animation and no hold before the click: the new
   screen is inserted as one settled block, exactly as a hard reload would show
   it, but without re-parsing the vendor bundles or re-running shell code.

   Design rules:
     • plain same-origin GET links only; anything unusual falls back to the
       browser's own navigation (logout, print, downloads, modified clicks…);
     • every listener/interval a page script registers is recorded and removed
       when that page is swapped out, so no stale handler survives a move;
     • zero automatic document reloads: change-driven refreshes re-fetch in place,
       so the shell (logo, rail, top bar) is never torn down or scattered;
     • no HTML is cached on disk — prefetch lives in memory only and is always
       requested with the X-App-Navigation header, so flash messages survive
       for the next real page view.
   ========================================================================== */
(function () {
    'use strict';

    if (window.AppNavigation) return;

    var NAV_HEADER = 'X-App-Navigation';
    var MAX_AUTO_RELOADS = 0; // zero full reloads; keep the budget configurable
    // Visited screens stay in memory for this long, so a sidebar round-trip is
    // delivered from RAM instead of another full server render. Live data is
    // refreshed independently by each page's own partial/poll endpoint.
    var MAX_PREFETCH = 12;
    var MAX_PREFETCH_CONCURRENCY = 2;
    var PREFETCH_TTL = 45000;
    // Only an explicit pointer-down on a link warms a destination. Hover,
    // focus and idle warm-up are off: on a single-threaded server they queue
    // requests behind the click and read as a delayed reload.
    var NAV_TIMEOUT = 15000;

    /* ── Delivery timing ─────────────────────────────────────────────────
       The new screen is complete server-rendered markup, so it is inserted
       and shown as soon as it arrives. There is no minimum hold, no hidden
       waiting state and no entrance fade: on a single-worker dev server any
       artificial beat reads as the very reload delay this engine removes.
       The hairline is the only loading cue. The one bounded wait is real
       stylesheet work: page CSS is warmed before the swap so the incoming
       screen cannot paint as raw numbers while its styles are still in
       flight. Inline styles need no wait and cached CSS settles at once. */
    var NAV_MIN_MS       = 0;    // no hold: cached replies paint immediately
    var NAV_ENTER_MS     = 0;    // no block fade: content is interactive at once
    var SOURCE_MS        = 240;  // pressed feedback on the clicked control
    var STYLE_WAIT_MS    = 900;  // bounded style warm-up; never a blank screen

    // Native references are captured before the tracking wrappers are
    // installed. The engine's own listeners/timeouts must never be recorded
    // as page-script listeners (and therefore never be removed on a swap).
    var nativeDocAdd    = document.addEventListener.bind(document);
    var nativeWinAdd    = window.addEventListener.bind(window);
    var nativeSetTime   = window.setTimeout.bind(window);
    var nativeClearTime = window.clearTimeout.bind(window);
    var nativeSetInt    = window.setInterval.bind(window);
    var nativeClearInt  = window.clearInterval.bind(window);
    var nativeScroll    = window.scrollTo.bind(window);
    var nativeRaf       = window.requestAnimationFrame
        ? window.requestAnimationFrame.bind(window)
        : function (fn) { return nativeSetTime(fn, 0); };

    var scope         = null;
    var autoReloads   = 0;
    var inFlight      = null;
    var pendingUrl    = null;
    var navGeneration = 0;
    var currentUrl    = window.location.href;
    var prefetchCache = new Map();
    var prefetchQueue = [];
    var prefetchJobs  = new Map();
    var prefetchRunning = 0;

    /* ── Page-scope bookkeeping ──────────────────────────────────────────── */

    function createScope() {
        scope = { listeners: [], timers: [] };
    }

    function disposeScope() {
        if (!scope) return;
        scope.listeners.forEach(function (entry) {
            try { entry.target.removeEventListener(entry.type, entry.fn, entry.options); }
            catch (e) { /* a listener from a removed element: nothing to do */ }
        });
        scope.timers.forEach(function (entry) {
            try {
                if (entry.kind === 'interval') nativeClearInt(entry.id);
                else nativeClearTime(entry.id);
            } catch (e) { /* already fired */ }
        });
        scope = null;
    }

    function recordListener(target, type, fn, options) {
        if (scope && typeof fn === 'function' && type !== 'DOMContentLoaded') {
            scope.listeners.push({ target: target, type: type, fn: fn, options: options });
        }
    }

    function forgetListener(target, type, fn) {
        if (!scope) return;
        scope.listeners = scope.listeners.filter(function (entry) {
            return !(entry.target === target && entry.type === type && entry.fn === fn);
        });
    }

    // These wrappers stay installed: a page script may add a listener from an
    // async callback long after DOMContentLoaded, and it still has to be
    // cleaned up when the user leaves that screen.
    var nativeRemoveDoc = document.removeEventListener.bind(document);
    document.addEventListener = function (type, fn, options) {
        recordListener(document, type, fn, options);
        return nativeDocAdd(type, fn, options);
    };
    document.removeEventListener = function (type, fn, options) {
        forgetListener(document, type, fn);
        return nativeRemoveDoc(type, fn, options);
    };

    window.addEventListener = function (type, fn, options) {
        recordListener(window, type, fn, options);
        return nativeWinAdd(type, fn, options);
    };
    var nativeRemoveWin = window.removeEventListener.bind(window);
    window.removeEventListener = function (type, fn, options) {
        forgetListener(window, type, fn);
        return nativeRemoveWin(type, fn, options);
    };

    window.setTimeout = function (fn, delay) {
        var args = Array.prototype.slice.call(arguments, 2);
        var id = nativeSetTime(function () { fn.apply(window, args); }, delay);
        if (scope) scope.timers.push({ id: id, kind: 'timeout' });
        return id;
    };
    window.clearTimeout = function (id) {
        if (scope) scope.timers = scope.timers.filter(function (t) { return t.id !== id; });
        return nativeClearTime(id);
    };
    window.setInterval = function (fn, delay) {
        var args = Array.prototype.slice.call(arguments, 2);
        var id = nativeSetInt(function () { fn.apply(window, args); }, delay);
        if (scope) scope.timers.push({ id: id, kind: 'interval' });
        return id;
    };
    window.clearInterval = function (id) {
        if (scope) scope.timers = scope.timers.filter(function (t) { return t.id !== id; });
        return nativeClearInt(id);
    };

    /* ── Eligibility ─────────────────────────────────────────────────────── */

    function isEligibleUrl(url) {
        if (!url || url.origin !== window.location.origin) return false;
        if (url.protocol !== 'http:' && url.protocol !== 'https:') return false;

        var path = url.pathname.replace(/\/+$/, '') || '/';

        // Auth, offline and print screens have a different shell (or need a
        // genuine load event before they auto-print) — leave them native.
        // lookup is a public, shell-less screen — a full load is the only
        // correct way in, so don't spend a request discovering that.
        if (path === '/' || /(^|\/)(login|logout|register|forgot-password|offline|lookup)(\/|$)/i.test(path)) return false;
        if (/(^|\/)print(\/|$)/i.test(path) || url.searchParams.get('print') === '1') return false;
        if (path.indexOf('/api/') === 0) return false;
        if (/\.(csv|pdf|json|xml|webmanifest|png|jpe?g|gif|ico)$/i.test(path)) return false;

        // A hash on the current screen is the browser's business.
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return false;

        return true;
    }

    function isPlainAnchor(anchor) {
        if (!anchor || anchor.hasAttribute('download') || anchor.hasAttribute('data-no-nav')) return false;
        if (anchor.dataset && anchor.dataset.bsToggle) return false;

        var target = (anchor.getAttribute('target') || '').toLowerCase();
        if (target !== '' && target !== '_self') return false;

        var href = anchor.getAttribute('href') || '';
        if (href === '' || href.charAt(0) === '#') return false;
        if (anchor.closest('[data-no-nav], .modal')) return false;

        return true;
    }

    /* ── Marker helpers ──────────────────────────────────────────────────── */

    function findMarker(root, name) {
        if (!root) return null;
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_COMMENT);
        var full = 'app:' + name;
        while (walker.nextNode()) {
            var value = (walker.currentNode.nodeValue || '').trim();
            // Both "app:name:start" (via the prefix form) and the exact
            // "app:name:end" comment resolve with one lookup.
            if (value === full || value.indexOf(full + ':') === 0) return walker.currentNode;
        }
        return null;
    }

    function nodesBetween(start, end) {
        var nodes = [];
        if (!start || !end) return nodes;
        var node = start.nextSibling;
        while (node && node !== end) {
            nodes.push(node);
            node = node.nextSibling;
        }
        return nodes;
    }

    function clearBetween(start, end) {
        nodesBetween(start, end).forEach(function (node) { node.parentNode.removeChild(node); });
    }

    /* ── Stylesheet readiness ────────────────────────────────────────────── */

    var STYLE_PRELOAD_ATTR = 'data-app-nav-style-preload';

    function isStylesheetLink(node) {
        if (!node || node.nodeType !== 1 || node.tagName !== 'LINK') return false;
        var rel = (node.getAttribute('rel') || '').toLowerCase();
        return /(^|\s)stylesheet(\s|$)/.test(rel) && (node.getAttribute('href') || '').trim() !== '';
    }

    function resolvePageHref(node) {
        var href = (node.getAttribute('href') || '').trim();
        if (!href) return '';
        try { return new URL(href, document.baseURI).href; } catch (e) { return href; }
    }

    function styleAlreadyReady(href) {
        var links = document.querySelectorAll('link[rel~="stylesheet"][href]');
        for (var i = 0; i < links.length; i++) {
            var existing = links[i].href || resolvePageHref(links[i]);
            if (existing === href) return !!links[i].sheet;
        }
        return false;
    }

    /**
     * Every page-specific stylesheet is also present in the parsed next page.
     * Turn those links into preloads while the old screen is still mounted,
     * wait a bounded moment for them, then let applyPage insert the real link
     * nodes. The incoming content therefore has its styles ready on the first
     * paint instead of flashing raw layout while a newly inserted <link> is
     * still in flight. Inline <style> blocks resolve instantly.
     */
    function preloadPageStyles(doc) {
        if (!doc || !doc.head || !document.head) return Promise.resolve();

        // Warm-up hints from the previous page are no longer useful. The real
        // stylesheet nodes remain in the page-styles section.
        Array.prototype.forEach.call(document.querySelectorAll('link[' + STYLE_PRELOAD_ATTR + ']'), function (node) {
            if (node.parentNode) node.parentNode.removeChild(node);
        });

        var candidates = [];
        var seen = Object.create(null);

        function collect(root, name) {
            var start = findMarker(root, name);
            if (!start) return;
            var end = findMarker(root, name + ':end') || start;
            nodesBetween(start, end).forEach(function (node) {
                if (!isStylesheetLink(node)) return;
                var href = resolvePageHref(node);
                if (!href || seen[href] || styleAlreadyReady(href)) return;
                seen[href] = true;
                candidates.push({ node: node, href: href });
            });
        }

        collect(doc.head, 'page-styles');
        collect(doc.body, 'page-scripts');

        if (!candidates.length || navigator.onLine === false) return Promise.resolve();

        var waits = candidates.map(function (candidate) {
            return new Promise(function (resolve) {
                var preload = document.createElement('link');
                preload.rel = 'preload';
                preload.as = 'style';
                preload.href = candidate.href;
                preload.setAttribute(STYLE_PRELOAD_ATTR, '1');
                if (candidate.node.hasAttribute('crossorigin')) {
                    preload.setAttribute('crossorigin', candidate.node.getAttribute('crossorigin') || 'anonymous');
                }
                if (candidate.node.hasAttribute('integrity')) {
                    preload.setAttribute('integrity', candidate.node.getAttribute('integrity'));
                }

                var settled = false;
                var timer = nativeSetTime(finish, STYLE_WAIT_MS);

                function finish() {
                    if (settled) return;
                    settled = true;
                    nativeClearTime(timer);
                    resolve();
                }

                preload.onload = finish;
                preload.onerror = finish;

                try {
                    document.head.appendChild(preload);
                } catch (e) {
                    finish();
                }
            });
        });

        // The per-link timer is the ceiling. A missing preload event can never
        // hold navigation longer than STYLE_WAIT_MS.
        return Promise.all(waits);
    }

    /* ── Script execution ────────────────────────────────────────────────── */

    function copyAttributes(from, to) {
        Array.prototype.forEach.call(from.attributes || [], function (attr) {
            try { to.setAttribute(attr.name, attr.value); } catch (e) { /* ignore */ }
        });
    }

    function isExecutableScript(node) {
        if (!node || node.nodeType !== 1 || node.tagName !== 'SCRIPT') return false;
        var type = (node.getAttribute('type') || '').trim().toLowerCase();
        return type === ''
            || type === 'text/javascript'
            || type === 'application/javascript'
            || type === 'text/ecmascript'
            || type === 'application/ecmascript'
            || type === 'module';
    }

    /**
     * A script re-run in place shares the document's global lexical
     * environment with every page before it. Two screens that both declare
     * `const searchInput` would otherwise throw "Identifier has already been
     * declared" and leave the new screen's controls dead. A block scopes
     * top-level const/let/class per page generation, while sloppy-mode
     * function declarations still become globals (Annex B), so inline
     * handlers such as onclick="copyTicketId(...)" keep working.
     *
     * A top-level "use strict" directive is left alone: moving it inside a
     * block would silently drop strict mode.
     */
    function wrapInlineScript(text) {
        if (!text || !text.trim()) return text;
        if (/^\s*(['"])use strict\1\s*;?/.test(text)) return text;
        return '{\n' + text + '\n}';
    }

    function insertInlineScript(script, insertBefore) {
        var parent = insertBefore && insertBefore.parentNode ? insertBefore.parentNode : document.body;
        var before = insertBefore && insertBefore.parentNode ? insertBefore : null;
        parent.insertBefore(script, before);
    }

    /**
     * Page scripts are re-evaluated after a swap. Listeners for DOMContentLoaded
     * and load are called immediately: those events have already fired in this
     * document, so a normal addEventListener would leave the new screen dead.
     * The shims are installed only for the duration of this evaluation and do
     * not affect the shell's own (persistent) listeners.
     */
    function runPageScripts(nodes, insertBefore) {
        var ready = [];
        var loaded = [];
        var docAdd = document.addEventListener;
        var winAdd = window.addEventListener;

        document.addEventListener = function (type, fn, options) {
            if (type === 'DOMContentLoaded') { ready.push(fn); return; }
            return docAdd.call(document, type, fn, options);
        };
        window.addEventListener = function (type, fn, options) {
            if (type === 'load') { loaded.push(fn); return; }
            return winAdd.call(window, type, fn, options);
        };

        var chain = Promise.resolve();

        nodes.forEach(function (node) {
            if (!isExecutableScript(node)) return;

            var src = node.getAttribute('src');
            var isModule = (node.getAttribute('type') || '').trim().toLowerCase() === 'module';

            if (src || isModule) {
                // External files (Chart.js, the ticket helper) must finish
                // before the inline scripts that use them run. Inline modules
                // are deferred too, so they take the same path.
                chain = chain.then(function () {
                    return new Promise(function (resolve) {
                        // Pure libraries marked data-app-nav-once define a global
                        // that survives in-place swaps. Re-appending the same
                        // bundle on every visit only re-parses it and stacks
                        // duplicate <script> tags into <head>.
                        if (src && node.getAttribute('data-app-nav-once') !== null) {
                            var headScripts = document.head.querySelectorAll('script[src]');
                            for (var i = 0; i < headScripts.length; i++) {
                                if (headScripts[i].getAttribute('src') === src) {
                                    resolve();
                                    return;
                                }
                            }
                        }
                        var script = document.createElement('script');
                        copyAttributes(node, script);
                        script.async = false;
                        if (!src) script.textContent = node.textContent;
                        script.onload = resolve;
                        script.onerror = resolve;
                        document.head.appendChild(script);
                    });
                });
                return;
            }

            chain = chain.then(function () {
                var script = document.createElement('script');
                copyAttributes(node, script);
                script.textContent = wrapInlineScript(node.textContent);
                insertInlineScript(script, insertBefore);
            });
        });

        function flush() {
            document.addEventListener = docAdd;
            window.addEventListener = winAdd;
            ready.forEach(function (fn) {
                try { fn({ type: 'DOMContentLoaded', target: document }); }
                catch (err) { console.error('[app-nav] page init failed', err); }
            });
            loaded.forEach(function (fn) {
                try { fn({ type: 'load', target: window }); }
                catch (err) { console.error('[app-nav] page load handler failed', err); }
            });
        }

        return chain.then(flush, function (err) {
            console.error('[app-nav] page scripts failed', err);
            flush();
        });
    }

    /* ── Shell synchronisation ───────────────────────────────────────────── */

    function syncShell(next) {
        document.title = next.title;

        var label = next.querySelector('.mobile-topbar .page-title');
        var currentLabel = document.querySelector('.mobile-topbar .page-title');
        if (label && currentLabel) currentLabel.textContent = label.textContent;

        // The URL, title and focus all change without a document load. Give
        // assistive technology the same completion cue a real navigation has.
        var announcer = document.getElementById('appNavAnnouncer');
        if (announcer) {
            var announced = (label && label.textContent ? label.textContent : next.title || '')
                .replace(/\s+/g, ' ')
                .trim();
            if (announced) announcer.textContent = announced + ' loaded';
        }

        var crumb = next.querySelector('.desktop-header .dashboard-breadcrumb');
        var currentCrumb = document.querySelector('.desktop-header .dashboard-breadcrumb');
        if (crumb && currentCrumb) currentCrumb.innerHTML = crumb.innerHTML;

        var header = next.querySelector('.desktop-header');
        var currentHeader = document.querySelector('.desktop-header');
        if (header && currentHeader) currentHeader.className = header.className;

        document.body.className = next.body.className;

        // Active rail item and open submenu. Match on href / aria-controls so
        // both roles and both screen sizes keep the same highlighted section.
        var railLinks = document.querySelectorAll('.sidebar .nav-link');
        Array.prototype.forEach.call(railLinks, function (link) {
            var href = link.getAttribute('href');
            var twin = null;
            Array.prototype.some.call(next.querySelectorAll('.sidebar .nav-link'), function (candidate) {
                if (candidate.getAttribute('href') === href) { twin = candidate; return true; }
                return false;
            });
            if (!twin) return;
            link.classList.toggle('active', twin.classList.contains('active'));
            if (twin.hasAttribute('aria-expanded')) {
                link.setAttribute('aria-expanded', twin.getAttribute('aria-expanded'));
            }
        });

        ['paymentSubmenu', 'settingsSubmenu'].forEach(function (id) {
            var nextGroup = next.querySelector('[aria-controls="' + id + '"]');
            var target = document.getElementById(id);
            if (!nextGroup || !target) return;

            var show = nextGroup.getAttribute('aria-expanded') === 'true';

            function syncGroupState() {
                document.querySelectorAll('[aria-controls="' + id + '"]').forEach(function (trigger) {
                    trigger.classList.toggle('collapsed', !show);
                    trigger.setAttribute('aria-expanded', show ? 'true' : 'false');
                });
                target.classList.remove('collapsing');
                target.style.removeProperty('height');
                target.style.removeProperty('width');
                target.classList.toggle('show', show);
            }

            var instance = window.bootstrap && window.bootstrap.Collapse
                ? window.bootstrap.Collapse.getInstance(target)
                : null;

            if (instance && instance._isTransitioning) {
                // Bootstrap 5.3's _isShown is a method, not a boolean, so never
                // assign to it. If a collapse is mid-flight, let its callback
                // finish (disposing would null the element it still needs),
                // then apply the new page's state.
                var settle = function () {
                    target.removeEventListener('shown.bs.collapse', settle);
                    target.removeEventListener('hidden.bs.collapse', settle);
                    syncGroupState();
                };
                target.addEventListener('shown.bs.collapse', settle);
                target.addEventListener('hidden.bs.collapse', settle);
                return;
            }

            syncGroupState();
        });

    }

    function canSwap(doc) {
        if (!doc || !doc.body) return false;
        if (!doc.querySelector('#mainContent')) return false;
        if (!findMarker(doc.head, 'page-styles') || !findMarker(doc.body, 'page-scripts')) return false;

        var fromRole = (document.body.className.match(/role-([a-z]+)/) || [])[1];
        var toRole = (doc.body.className.match(/role-([a-z]+)/) || [])[1];
        if (fromRole !== toRole) return false; // session changed — let the server redirect

        return true;
    }

    /* ── Navigation ──────────────────────────────────────────────────────── */

    function reducedMotion() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    function duration(ms) {
        return reducedMotion() ? 0 : ms;
    }

    function setBusy(on) {
        var root = document.documentElement;
        if (root && root.classList) root.classList.toggle('app-nav-busy', !!on);
    }

    var sourceTimer   = null;
    var activeSource  = null;

    function clearSource() {
        if (sourceTimer) { nativeClearTime(sourceTimer); sourceTimer = null; }
        if (activeSource && activeSource.classList) activeSource.classList.remove('is-nav-source');
        activeSource = null;
    }

    // The rail reflects the destination as soon as the click is accepted, so
    // the tap feels acknowledged while the server renders the next screen.
    // syncShell() re-applies the server's own active state after the swap.
    function markActive(anchor) {
        var sidebar = anchor && anchor.closest && anchor.closest('.sidebar');
        if (!sidebar) return;

        var href = anchor.getAttribute('href');
        if (!href) return;

        Array.prototype.forEach.call(sidebar.querySelectorAll('.nav-link'), function (link) {
            var selected = link.getAttribute('href') === href;
            link.classList.toggle('active', selected);
            if (!selected) return;

            var subnav = link.closest('.sidebar-subnav');
            var group = subnav && subnav.closest('.collapse');
            if (group && group.previousElementSibling) {
                group.previousElementSibling.classList.add('active');
            }
        });
    }

    // The control that caused the move acknowledges the tap while the next
    // screen is on its way. Sidebar links and top-bar buttons stay mounted,
    // so the class must be removed explicitly instead of waiting for a swap.
    function markSource(el) {
        if (!el || !el.classList) return;
        clearSource();
        activeSource = el;
        el.classList.add('is-nav-source');
        sourceTimer = nativeSetTime(clearSource, duration(SOURCE_MS) || 60);
    }

    function showProgress() {
        var bar = document.getElementById('appNavProgress');
        if (!bar) return;
        bar.classList.remove('is-done');
        bar.classList.add('is-active');
    }

    function hideProgress() {
        var bar = document.getElementById('appNavProgress');
        if (!bar) return;
        // The screen is already painted when this runs. Keeping a "finishing"
        // hairline alive afterwards reads as the page still loading, so drop
        // both states in the same frame as the content.
        bar.classList.remove('is-active');
        bar.classList.remove('is-done');
    }

    function applyPage(doc, url, options, seq) {
        disposeScope();
        createScope();

        // From the first in-place swap on, entrance keyframes in the swapped
        // content start at their final frame (CSS does this with a negative
        // animation-delay). Infinite pulses still run. This is what keeps
        // headings, figures and the report seal from arriving in scattered
        // pieces on every visit.
        if (document.documentElement.classList) {
            document.documentElement.classList.add('app-nav-settled');
        }

        if (window.Swal && typeof window.Swal.close === 'function') {
            try { window.Swal.close(); } catch (e) { /* ignore */ }
        }

        // Modals are moved to <body> by the shell; they are not part of the
        // content swap, so clear the previous page's leftovers explicitly.
        Array.prototype.forEach.call(document.querySelectorAll('.modal, .modal-backdrop'), function (node) {
            if (node.parentNode) node.parentNode.removeChild(node);
        });
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('padding-right');

        var nextMain = doc.getElementById('mainContent');
        var main = document.getElementById('mainContent');

        // Some screens keep their behaviour inside the content block instead of
        // the layout's scripts section. innerHTML never executes <script>, so
        // pull executable ones out before inserting and run them below with
        // the page-scripts section, in document order.
        var contentScripts = [];
        Array.prototype.forEach.call(nextMain.querySelectorAll('script'), function (node) {
            if (!isExecutableScript(node)) return;
            contentScripts.push(node.cloneNode(true));
            node.parentNode.removeChild(node);
        });

        main.innerHTML = nextMain.innerHTML;
        main.className = nextMain.className;

        syncShell(doc);

        // A phone drawer opened before the tap survives this swap: it and its
        // fixed backdrop live outside #mainContent, so the new screen would sit
        // behind an overlay that swallows every button. The shell closes it on
        // the originating click; this fallback also covers programmatic moves
        // and back/forward steps. The menu button was just replaced, so resolve
        // it after the innerHTML swap.
        if (document.body.classList.contains('sidebar-open')) {
            document.body.classList.remove('sidebar-open');
            var openDrawer = document.querySelector('.sidebar.active');
            if (openDrawer) openDrawer.classList.remove('active');
            var swappedMenuBtn = document.getElementById('mobileMenuBtn');
            if (swappedMenuBtn) {
                swappedMenuBtn.setAttribute('aria-expanded', 'false');
                swappedMenuBtn.setAttribute('aria-label', 'Expand sidebar');
            }
        }

        if (window.AppShell && typeof window.AppShell.initPage === 'function') {
            window.AppShell.initPage(main);
        }

        // Page styles: replace the nodes between the layout's markers.
        var nextStyleStart = findMarker(doc.head, 'page-styles');
        var styleStart = findMarker(document.head, 'page-styles');
        if (nextStyleStart && styleStart) {
            var nextStyleEnd = findMarker(doc.head, 'page-styles:end') || nextStyleStart;
            var styleEnd = findMarker(document.head, 'page-styles:end') || styleStart;
            clearBetween(styleStart, styleEnd);
            nodesBetween(nextStyleStart, nextStyleEnd).forEach(function (node) {
                document.head.insertBefore(node.cloneNode(true), styleEnd);
            });
        }

        // Page scripts: remove the old ones, then evaluate the new ones. The
        // content scripts come first because that is their document order.
        var nextScriptStart = findMarker(doc.body, 'page-scripts');
        var scriptStart = findMarker(document.body, 'page-scripts');
        var scriptEnd = null;
        var scriptNodes = [];

        if (nextScriptStart && scriptStart) {
            var nextScriptEnd = findMarker(doc.body, 'page-scripts:end') || nextScriptStart;
            scriptEnd = findMarker(document.body, 'page-scripts:end');
            var nextPageNodes = nodesBetween(nextScriptStart, nextScriptEnd);
            scriptNodes = nextPageNodes
                .filter(isExecutableScript)
                .map(function (node) { return node.cloneNode(true); });

            // Some pages (the dashboard among them) keep their CSS in a
            // <style> inside this section. clearBetween() does not distinguish
            // styles from scripts, so those rules were silently dropped on
            // every in-place visit — e.g. the dashboard's scrollable legend
            // lost its max-height and showed all 18 rows. Clone every style
            // node (and page-owned stylesheet link) and put it back before the
            // end marker.
            var styleNodes = nextPageNodes.filter(function (node) {
                return node && node.nodeType === 1
                    && (node.tagName === 'STYLE' || isStylesheetLink(node));
            }).map(function (node) { return node.cloneNode(true); });

            clearBetween(scriptStart, scriptEnd || scriptStart);

            if (scriptEnd && scriptEnd.parentNode) {
                styleNodes.forEach(function (node) {
                    scriptEnd.parentNode.insertBefore(node, scriptEnd);
                });
            }
        }

        var allScripts = contentScripts.concat(scriptNodes);
        var scriptsDone = Promise.resolve();
        if (allScripts.length) {
            scriptsDone = runPageScripts(allScripts, scriptEnd).catch(function (err) {
                console.error('[app-nav] page init error', err);
            });
        }

        if (options.replace) window.history.replaceState({ appNav: true }, '', url.href);
        else window.history.pushState({ appNav: true }, '', url.href);

        currentUrl = url.href;
        autoReloads = 0;

        // 'instant' overrides the shell's scroll-behavior: smooth — a nav must
        // not animate the scroll while the new screen is already painted.
        nativeScroll({ top: 0, left: 0, behavior: 'instant' });
        main.setAttribute('tabindex', '-1');
        main.focus({ preventScroll: true });

        window.dispatchEvent(new CustomEvent('app:navigated', { detail: { url: url.href } }));

        // The new screen is already complete server-rendered markup. Show it
        // immediately and let page scripts finish in the background: no hidden
        // waiting state, no image-decode gate, no entrance fade. The hairline
        // may finish at its own pace; it never holds the content back.
        setBusy(false);

        var enterMs = duration(NAV_ENTER_MS);
        if (enterMs) {
            main.classList.add('app-nav-animate');
            nativeRaf(function () {
                nativeSetTime(function () {
                    main.classList.remove('app-nav-animate');
                }, enterMs);
            });
        }

        return scriptsDone;
    }

    function fetchNavigation(url, controller) {
        return fetch(url.href, {
            headers: { 'X-App-Navigation': '1', 'Accept': 'text/html' },
            credentials: 'same-origin',
            signal: controller.signal,
            priority: 'high'
        }).then(function (response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            var finalUrl = url.href;
            try { finalUrl = response.url || url.href; } catch (e) { /* keep requested URL */ }
            return response.text().then(function (html) {
                return { html: html, url: finalUrl };
            });
        });
    }

    function navigate(rawUrl, options) {
        options = options || {};
        var url = new URL(rawUrl, window.location.href);

        if (!isEligibleUrl(url)) {
            window.location.assign(url.href);
            return Promise.resolve(false);
        }

        // A double click must not abort the request that is already bringing
        // this exact screen in. Different destinations still supersede it.
        if (inFlight && pendingUrl === url.href) {
            if (!options.quiet) showProgress();
            return Promise.resolve(false);
        }

        var seq = navGeneration + 1;
        navGeneration = seq;
        if (inFlight) inFlight.abort();
        var controller = new AbortController();
        inFlight = controller;
        pendingUrl = url.href;

        // Leaving the current screen: in-place swaps never fire a real
        // pagehide, so page scripts keep their intervals and pending JSON
        // requests alive. On a one-request-at-a-time server those polls can be
        // processed ahead of this navigation and read as a slow reload. Let
        // the outgoing page tear itself down before we ask for the next one.
        try {
            window.dispatchEvent(new Event('pagehide'));
        } catch (e) { /* nothing registered a cleanup handler */ }

        // No background work for other destinations should compete with the
        // page being opened. The clicked link's own prefetch is kept and reused.
        cancelOtherPrefetches(url.href);

        // A post-mutation refresh must not be answered from a background copy
        // of the screen taken before the change.
        if (options.skipCache) forgetPrefetch(url);

        // A cached screen is kept in memory (see rememberPrefetch below), so
        // going back to a section is delivered from RAM with no server render.
        // Only explicit skipCache after a mutation throws the copy away.
        var cached = options.skipCache ? null : prefetchCache.get(url.href);
        var sharedJob = null;
        var request;

        if (cached && Date.now() - cached.at < PREFETCH_TTL) {
            request = Promise.resolve({ html: cached.html, url: cached.finalUrl || url.href });
        } else {
            if (cached) prefetchCache.delete(url.href); // expired entry
            if (!options.skipCache) sharedJob = takePrefetchJob(url);
            if (sharedJob) {
                request = sharedJob.promise.then(function (result) {
                    if (result && result.html) return result;
                    return fetchNavigation(url, controller);
                });
            } else {
                request = fetchNavigation(url, controller);
            }
        }

        if (!options.quiet) showProgress();
        setBusy(true);

        // Hold the incoming screen for one short beat so the control feedback,
        // the dim and the hairline can actually be perceived. A cached reply
        // used to repaint in the same frame and read as a glitch.
        var wait = duration(NAV_MIN_MS);
        var timedRequest = wait
            ? Promise.all([
                request,
                new Promise(function (resolve) { nativeSetTime(resolve, wait); })
            ]).then(function (values) { return values[0]; })
            : request;

        var timedOut = false;
        var timeoutId = nativeSetTime(function () {
            if (seq !== navGeneration) return;
            timedOut = true;
            controller.abort();
            if (sharedJob && sharedJob.controller) sharedJob.controller.abort();
        }, NAV_TIMEOUT);

        function finish(result) {
            nativeClearTime(timeoutId);
            if (seq === navGeneration) {
                if (!options.quiet) hideProgress();
                setBusy(false);
                clearSource();
                if (inFlight === controller) inFlight = null;
                if (pendingUrl === url.href) pendingUrl = null;
            }
            return result;
        }

        return timedRequest
            .then(function (result) {
                if (seq !== navGeneration) return false;
                // Keep the freshly fetched screen for the next visit. Screens
                // that mark themselves data-app-live are refused by
                // rememberPrefetch, so their figures are never replayed stale.
                if (result && result.html && !options.skipCache) {
                    rememberPrefetch(url, result);
                }
                var doc = new DOMParser().parseFromString(result.html, 'text/html');
                var targetUrl = url;

                // A server redirect (for example /officer -> /officer/violations)
                // must be reflected in history, or the highlighted section and
                // the Back button point at a screen that was never shown.
                try {
                    var finalUrl = new URL(result.url || url.href, window.location.href);
                    if (finalUrl.origin === window.location.origin) targetUrl = finalUrl;
                } catch (e) { /* keep requested URL */ }
                if (!targetUrl.hash && url.hash) targetUrl.hash = url.hash;

                if (!canSwap(doc)) {
                    window.location.assign(targetUrl.href);
                    return false;
                }

                // Warm the next page's real stylesheets while the old screen
                // is still mounted. A superseding navigation aborts the swap
                // after the bounded wait instead of painting stale content.
                return preloadPageStyles(doc).then(function () {
                    if (seq !== navGeneration) return false;
                    return applyPage(doc, targetUrl, options, seq).then(
                        function () { return true; },
                        function (err) { console.error('[app-nav] reveal failed', err); return true; }
                    );
                });
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') {
                    if (timedOut && seq === navGeneration) window.location.assign(url.href);
                    return false;
                }
                if (seq === navGeneration) window.location.assign(url.href);
                return false;
            })
            .then(finish, finish);
    }

    /* ── Public API ──────────────────────────────────────────────────────── */

    var api = {
        MAX_AUTO_RELOADS: MAX_AUTO_RELOADS,
        MAX_PREFETCH: MAX_PREFETCH,
        MAX_PREFETCH_CONCURRENCY: MAX_PREFETCH_CONCURRENCY,
        NAV_TIMEOUT: NAV_TIMEOUT,

        navigate: function (url, options) { return navigate(url, options); },

        /** Re-fetch the current screen in place, with no document reload. */
        reloadInPlace: function () {
            return navigate(window.location.href, { replace: true, skipCache: true });
        },

        /**
         * The "maximum reload" rule is zero: an action never causes a full
         * document reload. Every refresh is served in place, so the logo
         * and the rest of the shell stay mounted while the data updates.
         */
        refresh: function () {
            if (autoReloads >= MAX_AUTO_RELOADS) return api.reloadInPlace();
            autoReloads += 1;
            window.location.reload();
            return Promise.resolve(false);
        },

        get autoReloadsUsed() { return autoReloads; },
        get currentUrl() { return currentUrl; }
    };

    window.AppNavigation = api;

    // The first page's scripts run after this script in the layout, so open a
    // scope now: their listeners and timers must be disposable too.
    createScope();

    /* ── Events: clicks, back/forward, prefetch ──────────────────────────── */

    // Listen in the window's bubble phase, after the page's own document
    // handlers. A page script that owns a click can preventDefault() or
    // stopPropagation() first, and the engine will leave that action alone.
    nativeWinAdd.call(window, 'click', function (event) {
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        // Rows and cards can carry data-nav-href instead of an inline
        // window.location assignment. Links and buttons inside them still own
        // their own click, so a status pill or View button never opens twice.
        var row = event.target.closest && event.target.closest('[data-nav-href]');
        if (row && !(event.target.closest && event.target.closest('a[href], button, input, select, textarea, label'))) {
            var rowUrl = new URL(row.getAttribute('data-nav-href'), window.location.href);
            if (!isEligibleUrl(rowUrl)) return;
            event.preventDefault();
            markSource(row);
            navigate(rowUrl.href, { push: true });
            return;
        }

        var anchor = event.target.closest && event.target.closest('a[href]');
        if (!isPlainAnchor(anchor)) return;

        var url = new URL(anchor.href, window.location.href);
        if (!isEligibleUrl(url)) return;

        if (url.href === window.location.href) {
            event.preventDefault();
            nativeScroll({ top: 0, behavior: 'smooth' });
            return;
        }

        event.preventDefault();
        markSource(anchor);
        markActive(anchor);
        navigate(url.href, { push: true });
    });

    // Plain same-origin GET forms are navigation too. Report filters and
    // report-type pickers used to submit a whole new document: the shell was
    // reparsed, the reveal states restarted and the letterhead logo popped in
    // late. Send them through the same in-place swap as links. A page script
    // that has already handled the submit (preventDefault) still wins, and a
    // modal / excluded form keeps its native behaviour.
    nativeWinAdd.call(window, 'submit', function (event) {
        if (event.defaultPrevented) return;

        var form = event.target;
        if (!form || form.tagName !== 'FORM') return;
        if (form.hasAttribute('data-no-nav') || form.hasAttribute('download')) return;
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
        if ((form.getAttribute('enctype') || '').toLowerCase() === 'multipart/form-data') return;

        var target = (form.getAttribute('target') || '').toLowerCase();
        if (target !== '' && target !== '_self') return;
        if (form.closest && form.closest('[data-no-nav], .modal')) return;

        var url = new URL(form.action || window.location.href, window.location.href);
        var params = new URLSearchParams();
        var data = new FormData(form);
        if (typeof data.entries === 'function') {
            for (var entry of data.entries()) params.append(entry[0], entry[1]);
        }
        url.search = params.toString();

        if (!isEligibleUrl(url)) return;

        event.preventDefault();
        var submitControl = typeof form.querySelector === 'function'
            ? form.querySelector('button[type="submit"], input[type="submit"]')
            : null;
        markSource(submitControl || form);
        navigate(url.href, { push: true });
    });

    /* ── Prefetch: explicit intent only ────────────────────────────────────── */

    // Hover, focus and idle warm-up were speculative: they fired requests the
    // user never asked for, and on a single-threaded server those requests sat
    // in front of the next click. Only a pointer-down (a real click about to
    // happen) starts a prefetch, and navigate() reuses that very job.
    function canPrefetch() {
        if (navigator.onLine === false) return false;
        if (document.visibilityState === 'hidden') return false;
        if (inFlight) return false;

        var connection = navigator.connection;
        if (connection && (connection.saveData || /^(slow-)?2g$/i.test(connection.effectiveType || ''))) return false;
        return true;
    }

    // Screens that poll their own data must never be answered from RAM. A copy
    // captured before a payment would paint the old figures and read as a
    // glitch, so the page marks itself with data-app-live and skips the cache.
    function isLiveHtml(html) {
        return typeof html === 'string' && html.indexOf('data-app-live') !== -1;
    }

    function rememberPrefetch(url, result) {
        if (result && isLiveHtml(result.html)) return;
        if (prefetchCache.size >= MAX_PREFETCH) {
            prefetchCache.delete(prefetchCache.keys().next().value);
        }
        prefetchCache.set(url.href, {
            html: result.html,
            at: Date.now(),
            finalUrl: result.url
        });
    }

    function startPrefetch(url, urgent) {
        var existing = prefetchJobs.get(url.href);
        if (existing) return existing.promise;

        var cached = prefetchCache.get(url.href);
        if (cached && Date.now() - cached.at < PREFETCH_TTL) return Promise.resolve(cached);

        prefetchRunning += 1;
        var controller = new AbortController();
        var job = { controller: controller, promise: null, cancelled: false };
        var init = {
            headers: { 'X-App-Navigation': '1', 'Accept': 'text/html' },
            credentials: 'same-origin',
            signal: controller.signal,
            priority: urgent ? 'high' : 'low'
        };

        job.promise = fetch(url.href, init)
            .then(function (response) {
                if (!response.ok) return null;
                var finalUrl = url.href;
                try { finalUrl = response.url || url.href; } catch (e) { /* keep requested URL */ }
                return response.text().then(function (html) {
                    return { html: html, url: finalUrl };
                });
            })
            .then(function (result) {
                if (job.cancelled) return null;
                if (result) rememberPrefetch(url, result);
                return result;
            })
            .catch(function () { return null; })
            .then(function (result) {
                prefetchRunning -= 1;
                prefetchJobs.delete(url.href);
                drainPrefetchQueue();
                return result;
            });

        prefetchJobs.set(url.href, job);
        return job.promise;
    }

    function drainPrefetchQueue() {
        if (!canPrefetch()) return;
        while (prefetchRunning < MAX_PREFETCH_CONCURRENCY && prefetchQueue.length) {
            var href = prefetchQueue.shift();
            if (href === window.location.href) continue;
            startPrefetch(new URL(href, window.location.href), false);
        }
    }

    function queuePrefetch(url, urgent) {
        if (!canPrefetch()) return;
        if (prefetchJobs.has(url.href)) return;

        var cached = prefetchCache.get(url.href);
        if (cached) {
            if (Date.now() - cached.at < PREFETCH_TTL) return;
            prefetchCache.delete(url.href);
        }

        var index = prefetchQueue.indexOf(url.href);
        if (index !== -1) {
            if (urgent && index > 0) {
                prefetchQueue.splice(index, 1);
                prefetchQueue.unshift(url.href);
            }
            return;
        }

        if (urgent) prefetchQueue.unshift(url.href);
        else prefetchQueue.push(url.href);
        drainPrefetchQueue();
    }

    function forgetPrefetch(url) {
        prefetchCache.delete(url.href);

        var queued = prefetchQueue.indexOf(url.href);
        if (queued !== -1) prefetchQueue.splice(queued, 1);

        var job = prefetchJobs.get(url.href);
        if (job) {
            job.cancelled = true;
            if (job.controller) job.controller.abort();
            prefetchJobs.delete(url.href);
        }
    }

    /**
     * A click is the only request that should be competing for the server.
     * Drop queued/running prefetches for every other destination; the target
     * page's own job is kept so it can be reused instead of fetched twice.
     */
    function cancelOtherPrefetches(keepHref) {
        prefetchQueue = prefetchQueue.filter(function (href) { return href !== keepHref; });
        prefetchJobs.forEach(function (job, href) {
            if (href === keepHref) return;
            job.cancelled = true;
            if (job.controller) job.controller.abort();
            prefetchJobs.delete(href);
        });
    }

    function takePrefetchJob(url) {
        var job = prefetchJobs.get(url.href);
        if (job) return job;

        var index = prefetchQueue.indexOf(url.href);
        if (index !== -1) {
            prefetchQueue.splice(index, 1);
            startPrefetch(url, true);
            return prefetchJobs.get(url.href) || null;
        }

        return null;
    }

    var prefetch = function (anchor) {
        if (!isPlainAnchor(anchor)) return;
        var url = new URL(anchor.href, window.location.href);
        if (!isEligibleUrl(url) || url.href === window.location.href) return;
        queuePrefetch(url, true);
    };

    nativeDocAdd.call(document, 'pointerdown', function (event) {
        if (event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        var anchor = event.target.closest && event.target.closest('a[href]');
        if (anchor) prefetch(anchor);
    });

    nativeWinAdd.call(window, 'popstate', function () {
        var url = new URL(window.location.href);
        if (!isEligibleUrl(url)) {
            // Hash-only trail steps are same-document; the browser has already
            // restored the scroll position. Reloading here would punish every
            // in-page anchor and its Back step with a full document load.
            if (url.hash) return;
            window.location.reload();
            return;
        }
        // Back/Forward can reuse the in-memory copy of the screen. Forcing a
        // fresh fetch here made every history step feel like a slow reload.
        navigate(url.href, { replace: true });
    });

    nativeWinAdd.call(window, 'pageshow', function (event) {
        if (event.persisted) autoReloads = 0; // restored from the back/forward cache
    });
})();
