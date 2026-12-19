// =========================================================================
// Field overlay — placement for a form field's server-rendered panel
// =========================================================================
//
// `tediFieldOverlay` anchors the picker panel of `tedi:date-field` (the
// calendar) and `tedi:time-field` (the popover list) to its field.
//
// These two differ from tooltip / popover / dropdown (`tediOverlay`) in who
// owns the open state. Their panel is rendered by the server under an explicit
// `open` prop (CONVENTIONS.md §5), so "open" here simply means "the panel is in
// the DOM": the scope lives on the panel itself, positions it once Alpine
// boots, and keeps it placed while it stays. Nothing here opens it, and it
// only closes itself for `hideOnScroll`, Escape and an outside press — see
// below.
//
// Placement is CDK's, not `overlay-position.util.ts`'s. Upstream mounts both
// panels through `cdkConnectedOverlay` with an explicit position list:
//
//   date-field  overlayPositions(): the opener's alignment below, then above,
//               then the opposite alignment below, then above, offsetY 4
//               (FIELD_OVERLAY_GAP); the origin is the `tedi-date-input`
//   time-field  `tedi-popover` with `bottom-start|end` and `preventOverflow`,
//               so `toConnectedPositions()`: the preferred position, the
//               other alignment on the same side, then the opposite side with
//               the preferred alignment and with the other one, offsetY 8 (the
//               popover's `offset`, no arrow); then the popover's horizontal
//               push back into the viewport
//
// and CDK keeps the first position that fits the viewport, or the one showing
// the most of the panel (`pickConnectedPosition()` in position.js). Its
// default scroll strategy is `reposition`, so the choice is re-made on every
// scroll and resize, which this does too.
//
// The panel is positioned `fixed` in viewport coordinates, as `tediOverlay`'s
// are: CDK moves the pane into a `.cdk-overlay-container` on `<body>`, which
// escapes the clipping of an `overflow` ancestor; `fixed` does too, except
// inside a `transform`ed ancestor, whose origin is subtracted (CONVENTIONS.md
// §11). The server renders the panel `absolute`ly at the first position as the
// no-JS fallback; the scope overwrites those inline styles, and re-applies
// them when a Livewire morph puts the server's back.
//
// `hideOnScroll` (date-field only): upstream closes the popover when the page
// or a scrollable ancestor scrolls, not when the calendar itself — or its
// month/year dropdown — does. That is a close the server did not ask for, so
// the panel hides itself (`fieldOverlayHidden`, which the template `x-show`s
// off) and dispatches the bubbling `closeEvent` with `detail.reason: 'scroll'`
// for the owner to set `open` to false. The dropdown panels render inside this
// panel here, so "inside" is plain containment.
//
// Escape and an outside press close it the same way, as upstream's do
// (date-field's `handleOverlayKeydown()` / `handleOverlayOutsideClick()`,
// the time field's `tedi-popover`): hidden on the client, `closeEvent` with
// `reason: 'escape'` / `'outside'`. "Outside" is outside the field's root
// (`config.host`, the panel's closest match), so the field's own icon — which
// toggles through picker-events.js — is not an outside press. While a
// dropdown inside the panel is open (a trigger there has
// `aria-expanded="true"`), Escape is the dropdown's. Otherwise the panel
// takes it in the same tick and calls `preventDefault()`, so an enclosing
// `tedi:modal` stays open.
// Escape returns focus to `config.returnFocus` in the host, as upstream's
// `focusIconButton()` does; and when the owner closes the panel while focus
// is inside it (a day was picked), focus goes there too instead of to
// `<body>`. On open, focus moves to `config.initialFocus` in the panel
// (upstream's `focusActiveCell()`), but only when the user opened it from
// the field — a panel that is open on page load leaves focus alone.

import { coordsFor, parsePlacement, pickConnectedPosition, viewport } from './position.js';

/**
 * @param {object}   config
 * @param {string}   config.anchor        selector of the panel's sibling it anchors to
 * @param {string[]} config.positions     placements in preference order, e.g. 'bottom-end'
 * @param {number}   [config.gap=4]       px between the anchor and the panel
 * @param {boolean}  [config.push=false]  horizontal-only push back into the viewport
 * @param {boolean}  [config.hideOnScroll=false]
 * @param {string}   [config.closeEvent]  dispatched when the panel closes itself
 * @param {string}   [config.host]        selector of the field root (the panel's closest match)
 * @param {string}   [config.returnFocus] selector in the host focused after Escape or a server close
 * @param {string}   [config.escapeFocus] selector focused after Escape instead, when it differs
 * @param {string}   [config.initialFocus] selector(s) in the panel focused on open, first match wins
 * @param {boolean}  [config.maxHeight=false] bound the panel's height by the room on the roomier
 *                                        side of the host (upstream's `overlayMaxHeight()`, 8px viewport margin)
 */
export function fieldOverlay(config) {
    var cfg = config || {};
    var candidates = (cfg.positions || ['bottom-start']).map(parsePlacement);
    var gap = cfg.gap == null ? 4 : cfg.gap;

    // Kept in a closure, not on the Alpine object: this scope nests inside
    // the field's own (`tediDateField` / `tediTimeField`), and Alpine writes
    // an undeclared property to the nearest enclosing scope (CONVENTIONS.md §8).
    var panel = null;
    var frame = null;
    var applied = null;
    var host = null;
    var hadFocus = false;
    var cleanups = [];

    function listen(target, event, handler, options) {
        target.addEventListener(event, handler, options);
        cleanups.push(function () { target.removeEventListener(event, handler, options); });
    }

    function anchorElement() {
        var parent = panel && panel.parentElement;

        return parent ? parent.querySelector(':scope > ' + cfg.anchor) : null;
    }

    return {
        /** Resolved side, mirrored to `data-placement`. */
        fieldOverlaySide: candidates[0].side,
        /** True once `hideOnScroll` has closed the panel on the client. */
        fieldOverlayHidden: false,

        init: function () {
            var self = this;
            panel = this.$el;
            host = (cfg.host && panel.closest(cfg.host)) || panel.parentElement;

            var shown = function () {
                return !self.fieldOverlayHidden && panel.getClientRects().length > 0;
            };

            listen(document, 'keydown', function (event) {
                if (event.key !== 'Escape' || event.defaultPrevented || !shown()) return;
                // Focus in the field, or nowhere (a browser that does not
                // focus a clicked button): CDK gives Escape to the topmost
                // overlay wherever focus is.
                if (!host.contains(event.target) && event.target !== document.body) return;
                // A nested dropdown that is open takes this Escape itself.
                if (panel.querySelector('[aria-expanded="true"]')) return;
                // Handled here, so an enclosing tedi:modal does not close too.
                event.preventDefault();
                self.fieldOverlayHide('escape');
                self.fieldOverlayReturnFocus(cfg.escapeFocus);
            });

            // mousedown, as tediOverlay: a press that starts inside and ends
            // outside does not dismiss.
            listen(document, 'mousedown', function (event) {
                if (shown() && !host.contains(event.target) && !panel.contains(event.target)) {
                    self.fieldOverlayHide('outside');
                }
            });

            listen(panel, 'focusin', function () { hadFocus = true; });
            // A focusout to nowhere (the focused day being removed, or a press
            // on something unfocusable) keeps the flag: destroy() checks
            // where focus actually is.
            listen(panel, 'focusout', function (event) {
                if (event.relatedTarget && !panel.contains(event.relatedTarget)) hadFocus = false;
            });

            if (cfg.initialFocus && host.contains(document.activeElement) && !panel.contains(document.activeElement)) {
                this.$nextTick(function () {
                    var target = cfg.initialFocus.split('|').map(function (selector) {
                        return panel.querySelector(selector);
                    }).filter(Boolean)[0];
                    if (target && shown()) target.focus({ preventScroll: true });
                });
            }

            var schedule = function () {
                if (frame) cancelAnimationFrame(frame);
                frame = requestAnimationFrame(function () {
                    frame = null;
                    self.fieldOverlayPosition();
                });
            };

            listen(window, 'resize', schedule);
            listen(document, 'scroll', function (event) {
                // Only while the popover shows: not while a breakpoint `modal`
                // has it hidden (upstream listens from `overlayAttached`).
                if (cfg.hideOnScroll && !self.fieldOverlayHidden && panel.getClientRects().length
                    && !panel.contains(event.target)) {
                    self.fieldOverlayHide('scroll');
                    return;
                }

                schedule();
            }, { capture: true, passive: true });

            if (window.ResizeObserver) {
                // The panel too: it changes size when its content re-renders,
                // and goes from 0 to its size when an `x-show` reveals it.
                var resizeObserver = new ResizeObserver(schedule);
                var anchor = anchorElement();
                if (anchor) resizeObserver.observe(anchor);
                resizeObserver.observe(panel);
                cleanups.push(function () { resizeObserver.disconnect(); });
            }

            // A Livewire morph writes the server's fallback `style` back.
            var mutationObserver = new MutationObserver(function () {
                if (panel.getAttribute('style') !== applied) schedule();
            });
            mutationObserver.observe(panel, { attributes: true, attributeFilter: ['style'] });
            cleanups.push(function () { mutationObserver.disconnect(); });

            this.$nextTick(function () { self.fieldOverlayPosition(); });
        },

        destroy: function () {
            if (frame) cancelAnimationFrame(frame);
            frame = null;
            cleanups.forEach(function (off) { off(); });
            cleanups = [];

            // The owner closed the panel with focus inside it (a pick):
            // removing it would drop focus to <body>.
            if (hadFocus && host && host.isConnected
                && (document.activeElement === document.body || !document.activeElement)) {
                this.fieldOverlayReturnFocus();
            }
        },

        fieldOverlayReturnFocus: function (selector) {
            selector = selector || cfg.returnFocus;
            var target = selector && host && host.querySelector(selector);
            if (target) target.focus({ preventScroll: true });
        },

        fieldOverlayPosition: function () {
            var anchor = anchorElement();

            // Hidden by an `x-show` (the breakpoint modal is active, or
            // `hideOnScroll` closed it): nothing to measure.
            if (!anchor || !panel.getClientRects().length) return;

            // Measure unshifted, from the fixed origin.
            panel.style.position = 'fixed';
            panel.style.left = '0px';
            panel.style.top = '0px';
            panel.style.right = 'auto';
            panel.style.bottom = 'auto';

            // overlay.util.ts `overlayMaxHeight(origin)`: a panel taller than
            // the room around the field scrolls instead of spilling past the
            // viewport, where the page can't scroll to it (Angular 11, #522).
            if (cfg.maxHeight) {
                var hostRect = (host || anchor).getBoundingClientRect();
                panel.style.maxHeight = Math.max(window.innerHeight - hostRect.bottom - 8, hostRect.top - 8) + 'px';
            }

            var triggerRect = anchor.getBoundingClientRect();
            var panelRect = panel.getBoundingClientRect();
            var panelStyle = window.getComputedStyle(panel);
            // Where `left: 0; top: 0` actually lands: not the viewport origin
            // inside a `transform`ed ancestor (overlay.js `position()`).
            var origin = {
                x: panelRect.left - (parseFloat(panelStyle.marginLeft) || 0),
                y: panelRect.top - (parseFloat(panelStyle.marginTop) || 0),
            };
            var size = { width: panelRect.width, height: panelRect.height };
            var view = viewport();

            var picked = pickConnectedPosition(candidates, triggerRect, size, gap, view)
                || { side: candidates[0].side, align: candidates[0].align };
            var coords = picked.x == null
                ? coordsFor(picked.side, picked.align, triggerRect, size, gap)
                : picked;
            var x = coords.x;

            // overlay-position.util.ts `applyHorizontalPush()`: no padding.
            if (cfg.push) {
                if (x + size.width > view.width) x = view.width - size.width;
                if (x < 0) x = 0;
            }

            panel.style.left = Math.round(x - origin.x) + 'px';
            panel.style.top = Math.round(coords.y - origin.y) + 'px';
            applied = panel.getAttribute('style');

            this.fieldOverlaySide = picked.side;
        },

        fieldOverlayHide: function (reason) {
            this.fieldOverlayHidden = true;
            hadFocus = false;

            if (cfg.closeEvent) {
                panel.dispatchEvent(new CustomEvent(cfg.closeEvent, {
                    bubbles: true,
                    detail: { reason: reason },
                }));
            }
        },
    };
}
