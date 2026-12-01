(function () {
    'use strict';

    // One delegated, rAF-throttled pointer tracker for the KPI deck. The
    // highlight itself is pure CSS; this only feeds it the current pointer
    // position. There is no idle sheen, so touch pointers get no shine.
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
    var fine = window.matchMedia('(hover: hover) and (pointer: fine)');
    var card = null;
    var point = null;
    var frame = 0;

    var paint = function () {
        frame = 0;
        if (!card || !point) return;

        var rect = card.getBoundingClientRect();
        card.style.setProperty('--kpi-pointer-x', (point.x - rect.left) + 'px');
        card.style.setProperty('--kpi-pointer-y', (point.y - rect.top) + 'px');
        card = null;
        point = null;
    };

    var queue = function (event) {
        if (event.pointerType === 'touch' || !event.target || !event.target.closest) return;

        var target = event.target.closest('.kpi-card');
        if (!target) return;

        card = target;
        point = { x: event.clientX, y: event.clientY };
        if (!frame) frame = window.requestAnimationFrame(paint);
    };

    function detach() {
        document.removeEventListener('pointermove', queue);
        document.removeEventListener('pointerdown', queue);
        if (frame && window.cancelAnimationFrame) window.cancelAnimationFrame(frame);
        frame = 0;
        card = null;
        point = null;
    }

    function init() {
        // The engine removes every page-scoped listener when a screen is
        // swapped out, so a one-time guard would leave the dashboard without
        // its pointer shine after the first in-place visit. Detach first, then
        // attach again: safe on hard load, every dashboard swap, and repeated
        // calls from the page's own initializer.
        detach();
        if (reduce.matches || !fine.matches) return;

        document.addEventListener('pointermove', queue, { passive: true });
        // A press keeps the highlight pinned to the drag point for the click.
        document.addEventListener('pointerdown', queue, { passive: true });
    }

    window.AppKpiCards = window.AppKpiCards || {};
    window.AppKpiCards.init = init;
    init();
})();
