// =========================================================================
// Table of contents — the active trail, and the collapsible bottom sheet
// =========================================================================
//
// Port of `src/tedi/components/navigation/table-of-contents/`. Upstream's TOC
// is CONTROLLED: the consumer owns `activeId` (scroll-spy, routing, clicks)
// and the component only renders it. So this module has no scroll spy of its
// own: the consumer wires one, as upstream's StickyInLayout story does with
// its opt-in `scrollSpy()` helper — here `tediScrollSpy` (scroll-spy.js),
// bound with `x-model.parent="activeId"`. What it does own:
//
//   tableOfContents(config)
//     - `activeId` as reactive state, so a consumer can drive it from Alpine
//       (`x-model` / `wire:model` reach it through `x-modelable` on the root)
//       and the items' selected class and `aria-current` follow without a
//       server round-trip. The server renders the same state up front.
//     - `isOpen(group)` — upstream's `isOpen()`: a nested group shows always
//       when `defaultOpen`, otherwise only along the active trail. Angular
//       walks `contentChildren()`; here the trail is read from the DOM
//       through each item's `data-toc-item-id`.
//     - `scrollActiveIntoView` — upstream's `revealActiveItem()` +
//       `findScrollParent()`, verbatim: after `activeId` changes (and once on
//       init, as `afterRenderEffect` does), scroll the TOC's own scroll region
//       just enough to reveal the active row, 8px margin, smooth unless the
//       user prefers reduced motion; for the first row it scrolls back to the
//       top. Since Angular 10.0.0-rc.29 the scroll region is the whole sticky
//       card, heading included, not the `nav`.
//
//   tableOfContentsCollapsible(config)
//     - everything above. The sheet itself is a `tedi:sheet` (Angular 11,
//       #977) nested in this scope, which owns open / close, Escape, the
//       backdrop, focus and the drag; this adds closing it when a link or
//       button in the list is activated (`onListClick`).
//     - the swipe up from the bar that opens the sheet, and the panel
//       geometry that makes it grow out of the bar: on every status change
//       of the panel (and on a press inside it while open) the bar's insets
//       and the list's travel are written to the panel as custom properties,
//       which the vendored stylesheet animates; a swipe moves the pointer
//       capture from the bar to the panel once it has opened, and stays open
//       only when it ends more than DRAG_EXPAND_THRESHOLD up — upstream's
//       `onSwipeStart` / `onSwipeMove` / `onSwipeEnd`, line for line. The
//       panel's status is watched with a MutationObserver, so the geometry is
//       measured after the overlay is shown and before it turns `open`, as
//       upstream's effect runs before its `afterNextRender`.
//     - `hideOnScroll`: hide the bar on scroll down, reveal it on scroll up or
//       within 8px of the top, ignoring deltas under 4px, one update per
//       animation frame — upstream's `handleScroll()` verbatim. The scroll
//       target is the window, or the element `scrollContainer` selects.
import { DRAG_EXPAND_THRESHOLD, dragStartThreshold } from './sheet.js';

function revealActiveItem(host) {
    var activeItem = host.querySelector('[aria-current="location"]');
    if (!activeItem) return;

    var target = activeItem.querySelector(':scope > .tedi-table-of-contents__row') || activeItem;
    var scroller = findScrollParent(host, target);
    if (!scroller) return;

    var scrollerRect = scroller.getBoundingClientRect();
    var targetRect = target.getBoundingClientRect();
    var margin = 8;
    var behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

    // The first item scrolls back to the top, so the heading shows too (Angular 10.0.0-rc.29).
    if (target === host.querySelector('.tedi-table-of-contents__row')) {
        scroller.scrollTo({ top: 0, behavior: behavior });
    } else if (targetRect.top < scrollerRect.top + margin) {
        scroller.scrollBy({ top: targetRect.top - scrollerRect.top - margin, behavior: behavior });
    } else if (targetRect.bottom > scrollerRect.bottom - margin) {
        scroller.scrollBy({ top: targetRect.bottom - scrollerRect.bottom + margin, behavior: behavior });
    }
}

function findScrollParent(host, el) {
    var node = el.parentElement;

    while (node && host.contains(node)) {
        var overflowY = getComputedStyle(node).overflowY;

        if ((overflowY === 'auto' || overflowY === 'scroll') && node.scrollHeight > node.clientHeight) {
            return node;
        }

        node = node.parentElement;
    }

    return null;
}

export function tableOfContents(config) {
    var settings = config || {};

    return {
        activeId: settings.activeId || '',
        defaultOpen: settings.defaultOpen !== false,
        scrollActiveIntoView: settings.scrollActiveIntoView === true,

        init: function () {
            var self = this;

            if (!this.scrollActiveIntoView) return;

            var reveal = function () {
                if (self.activeId) self.$nextTick(function () { revealActiveItem(self.$root); });
            };

            reveal();
            this.$watch('activeId', reveal);
        },

        /** The group's item is open when the active item is it or below it. */
        isOpen: function (group) {
            if (this.defaultOpen) return true;
            if (!this.activeId) return false;

            var item = group.parentElement;
            if (item.getAttribute('data-toc-item-id') === this.activeId) return true;

            return Array.prototype.some.call(
                item.querySelectorAll('[data-toc-item-id]'),
                function (el) { return el.getAttribute('data-toc-item-id') === this.activeId; },
                this
            );
        },
    };
}

export function tableOfContentsCollapsible(config) {
    var settings = config || {};
    var base = tableOfContents(config);
    // Private state, kept off the Alpine object.
    var p = { bar: null, sheet: null, panel: null, nav: null, observer: null, onPanelPress: null, swipe: null };

    function sheetScope() {
        return p.sheet && window.Alpine ? window.Alpine.$data(p.sheet) : null;
    }

    function isOpen() {
        var scope = sheetScope();
        return !!scope && scope.open;
    }

    function setOpen(value) {
        var scope = sheetScope();
        if (scope) scope.open = value;
    }

    /** Upstream's `updatePanelGeometry()`: the bar's insets and the list's travel. */
    function measure() {
        var overlay = p.panel.parentElement;
        var bar = p.bar.getBoundingClientRect();
        var bounds = overlay.getBoundingClientRect();
        var bottom = bounds.bottom - bar.bottom;
        var travel = Math.max(0, p.nav.getBoundingClientRect().height - bottom);

        p.panel.style.setProperty('--tedi-table-of-contents-bar-left', bar.left - bounds.left + 'px');
        p.panel.style.setProperty('--tedi-table-of-contents-bar-right', bounds.right - bar.right + 'px');
        p.panel.style.setProperty('--tedi-table-of-contents-bar-bottom', bottom + 'px');
        p.panel.style.setProperty('--tedi-table-of-contents-travel', travel + 'px');

        return travel;
    }

    function updateSwipe() {
        var swipe = p.swipe;
        if (!swipe || !swipe.panel) return;

        // A high inline bar may already be above the expanded header. Open on release.
        var progress = swipe.travel > 0 ? Math.min(1, swipe.distance / swipe.travel) : 0;

        swipe.panel.style.setProperty('--tedi-table-of-contents-row', progress + 'fr');
        swipe.panel.style.setProperty('--tedi-table-of-contents-remaining', String(1 - progress));
        swipe.panel.setAttribute('data-swiping', '');
    }

    function resetSwipe() {
        var swipe = p.swipe;
        if (!swipe) return;

        p.swipe = null;
        swipe.listeners.abort();

        if (swipe.panel) {
            swipe.panel.style.removeProperty('--tedi-table-of-contents-row');
            swipe.panel.style.removeProperty('--tedi-table-of-contents-remaining');
            swipe.panel.removeAttribute('data-swiping');
        }

        var target = swipe.panel || p.bar;
        if (target.hasPointerCapture(swipe.pointerId)) target.releasePointerCapture(swipe.pointerId);
    }

    function onSwipeMove(event) {
        var swipe = p.swipe;
        if (!swipe || swipe.pointerId !== event.pointerId) return;

        var up = swipe.startY - event.clientY;

        if (!isOpen()) {
            var sideways = Math.abs(event.clientX - swipe.startX);
            if (Math.max(Math.abs(up), sideways) < dragStartThreshold(event)) return;
            if (up <= sideways) {
                resetSwipe();
                return;
            }
            setOpen(true);
        }

        swipe.distance = Math.max(0, up);
        updateSwipe();
    }

    function onSwipeEnd(event) {
        var swipe = p.swipe;
        if (!swipe || swipe.pointerId !== event.pointerId) return;

        // The bar loses the capture when it moves to the panel.
        if (event.type === 'lostpointercapture' && swipe.panel && event.currentTarget !== swipe.panel) return;

        var up = swipe.startY - event.clientY;
        resetSwipe();

        if (event.type !== 'pointerup' || up <= DRAG_EXPAND_THRESHOLD || up <= Math.abs(event.clientX - swipe.startX)) {
            setOpen(false);
        }
    }

    function captureSwipe(target) {
        var swipe = p.swipe;
        if (!swipe) return;

        var options = { signal: swipe.listeners.signal };
        target.setPointerCapture(swipe.pointerId);
        target.addEventListener('pointermove', onSwipeMove, options);
        target.addEventListener('pointerup', onSwipeEnd, options);
        target.addEventListener('pointercancel', onSwipeEnd, options);
        target.addEventListener('lostpointercapture', onSwipeEnd, options);
    }

    /** Upstream's open / attach effect, run on every status change of the panel. */
    function onStatus() {
        var status = p.panel.getAttribute('data-status');
        var open = isOpen();
        if (!open) resetSwipe();
        if (status === 'closed') return;

        // The inline bar can move between opening and closing.
        var travel = measure();
        if (!open) return;

        var swipe = p.swipe;
        if (!swipe || swipe.panel) return;

        swipe.travel = travel;
        swipe.panel = p.panel;
        updateSwipe();

        // The release click must land inside the overlay to avoid outside dismissal.
        if (p.bar.hasPointerCapture(swipe.pointerId)) captureSwipe(p.panel);
    }

    return Object.assign(base, {
        barHidden: false,
        hideOnScroll: settings.hideOnScroll === true,
        scrollContainer: settings.scrollContainer || null,
        _lastScrollY: 0,
        _ticking: false,
        _scrollTarget: null,
        _onScroll: null,

        init: function () {
            var self = this;
            var root = this.$el;
            var container = null;
            if (this.scrollContainer) {
                // An invalid selector throws; fall back to the window rather than
                // aborting init and leaving the bar dead.
                try {
                    container = document.querySelector(this.scrollContainer);
                } catch (e) {
                    container = null;
                }
            }

            this._scrollTarget = container || window;
            this._lastScrollY = this._currentScrollY();
            this._onScroll = function () { self._handleScroll(); };
            this._scrollTarget.addEventListener('scroll', this._onScroll, { passive: true });

            p.bar = root.querySelector('.tedi-table-of-contents__bar');
            p.sheet = root.querySelector('.tedi-sheet');
            p.panel = root.querySelector('.tedi-table-of-contents__panel');
            p.nav = p.panel ? p.panel.querySelector('.tedi-table-of-contents__sheet') : null;
            if (!p.bar || !p.sheet || !p.panel || !p.nav) return;

            p.observer = new MutationObserver(onStatus);
            p.observer.observe(p.panel, { attributes: true, attributeFilter: ['data-status'] });

            // Refresh the clamp on a press too, in case the viewport or list resized while open.
            p.onPanelPress = function () {
                if (isOpen()) measure();
            };
            p.panel.addEventListener('pointerdown', p.onPanelPress);
        },

        destroy: function () {
            resetSwipe();
            if (this._scrollTarget) this._scrollTarget.removeEventListener('scroll', this._onScroll);
            if (p.observer) p.observer.disconnect();
            if (p.panel && p.onPanelPress) p.panel.removeEventListener('pointerdown', p.onPanelPress);
        },

        /** A press on the bar, outside its button, may become a swipe that opens the sheet. */
        onSwipeStart: function (event) {
            if (
                p.swipe ||
                !p.bar ||
                !event.isPrimary ||
                event.button !== 0 ||
                event.ctrlKey ||
                (event.target instanceof Element && event.target.closest('button'))
            ) {
                return;
            }

            p.swipe = {
                pointerId: event.pointerId,
                startX: event.clientX,
                startY: event.clientY,
                listeners: new AbortController(),
                distance: 0,
                travel: 0,
                panel: null,
            };
            captureSwipe(p.bar);
        },

        /** A link or button in the list closes the sheet. */
        onListClick: function (event) {
            if (event.target.closest('a, button')) setOpen(false);
        },

        _currentScrollY: function () {
            return this._scrollTarget && this._scrollTarget !== window
                ? this._scrollTarget.scrollTop
                : window.scrollY;
        },

        _handleScroll: function () {
            var self = this;

            if (this._ticking) return;
            this._ticking = true;

            requestAnimationFrame(function () {
                self._ticking = false;
                var currentY = self._currentScrollY();

                if (!self.hideOnScroll) {
                    self.barHidden = false;
                    self._lastScrollY = currentY;
                    return;
                }

                var delta = currentY - self._lastScrollY;
                if (Math.abs(delta) < 4) return;

                self.barHidden = currentY > 8 && delta > 0;
                self._lastScrollY = currentY;
            });
        },
    });
}
