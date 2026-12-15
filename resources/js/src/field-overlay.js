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
// only closes itself for `hideOnScroll` — see below.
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

import { coordsFor, parsePlacement, pickConnectedPosition, viewport } from './position.js';

/**
 * @param {object}   config
 * @param {string}   config.anchor        selector of the panel's sibling it anchors to
 * @param {string[]} config.positions     placements in preference order, e.g. 'bottom-end'
 * @param {number}   [config.gap=4]       px between the anchor and the panel
 * @param {boolean}  [config.push=false]  horizontal-only push back into the viewport
 * @param {boolean}  [config.hideOnScroll=false]
 * @param {string}   [config.closeEvent]  dispatched on a `hideOnScroll` close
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

            if (cfg.closeEvent) {
                panel.dispatchEvent(new CustomEvent(cfg.closeEvent, {
                    bubbles: true,
                    detail: { reason: reason },
                }));
            }
        },
    };
}
