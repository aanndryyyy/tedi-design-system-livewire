/**
 * `tediMapComparison`: port of `Comparison` in
 * react/src/community/components/map-components/comparison/comparison.tsx
 * (CONVENTIONS.md §13).
 *
 * - **Slider.** `percent` (0–100, default 50) is where the divider sits. A
 *   mousedown anywhere on the root sets it from the pointer, a mousemove with
 *   the primary button held follows it, and touchstart / touchmove do the
 *   same, as upstream's handlers on its wrapper do. There is no keyboard
 *   handling and no ARIA role: upstream has neither.
 * - **Axis.** Below the `md` breakpoint (`isBreakpointBelow(…, 'md')`, i.e.
 *   `(width < 48rem)`) the divider runs horizontally and the pointer's y
 *   sets it; from `md` up it is vertical and x sets it. One `matchMedia`
 *   query off `breakpoint.js`'s BREAKPOINTS.
 * - **State** is written imperatively by `_apply()`: the left layer's
 *   `clip-path` and the drag indicator's `left` / `top`. A Livewire morph of
 *   an ancestor rewrites them to the server's 50%, so `morphed` re-applies.
 *
 * Events are dispatched from the root and bubble: `tedi:close` (onClose).
 */
import { BREAKPOINTS } from './breakpoint.js';

export function mapComparison() {
    // Private state, kept off the Alpine object (consumer content sits in
    // this scope's merged data proxy).
    const s = {};

    return {
        percent: 50,
        mobile: false,

        init() {
            s.root = this.$el;
            s.query = window.matchMedia(`(min-width: ${BREAKPOINTS.md}rem)`);
            s.onQuery = () => {
                this.mobile = !s.query.matches;
                this._apply();
            };
            s.query.addEventListener('change', s.onQuery);
            s.onQuery();

            const livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                const off = livewire.hook('morphed', ({ el }) => {
                    if (el && s.root && el.contains(s.root)) this._apply();
                });
                s.offMorph = () => typeof off === 'function' && off();
            }
        },

        destroy() {
            s.query?.removeEventListener('change', s.onQuery);
            s.offMorph?.();
            s.root = null;
        },

        /** Upstream's handleMouseDown. */
        mousedown(event) {
            this._fromPoint(event.clientX, event.clientY);
        },

        /** Upstream's handleMouseMove: only while the primary button is held. */
        mousemove(event) {
            if (event.buttons !== 1) return;
            this._fromPoint(event.clientX, event.clientY);
        },

        /** Upstream's handleTouchStart / handleTouchMove. */
        touch(event) {
            const touch = event.touches[0];
            if (!touch) return;
            this._fromPoint(touch.clientX, touch.clientY);
        },

        close() {
            s.root?.dispatchEvent(new CustomEvent('tedi:close', { bubbles: true }));
        },

        _fromPoint(x, y) {
            if (!s.root) return;
            const rect = s.root.getBoundingClientRect();
            const next = this.mobile
                ? ((y - rect.top) / rect.height) * 100
                : ((x - rect.left) / rect.width) * 100;
            this.percent = Math.max(0, Math.min(next, 100));
            this._apply();
        },

        _apply() {
            if (!s.root) return;
            const clip = this.mobile
                ? `inset(0 0 ${100 - this.percent}% 0)`
                : `inset(0 ${100 - this.percent}% 0 0)`;
            const left = s.root.querySelector(':scope > [data-tedi-map-comparison="left"]');
            const indicator = s.root.querySelector(':scope > .tedi-comparison__drag-indicator');
            if (left) {
                left.style.clipPath = clip;
                left.style.webkitClipPath = clip;
            }
            if (indicator) {
                indicator.style.left = this.mobile ? '' : `${this.percent}%`;
                indicator.style.top = this.mobile ? `${this.percent}%` : '';
            }
        },
    };
}
