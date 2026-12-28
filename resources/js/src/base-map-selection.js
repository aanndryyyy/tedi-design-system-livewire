/**
 * `tediBaseMapSelection`: port of `BaseMapSelection`'s state in
 * react/src/community/components/map-components/base-map-selection/base-map-selection.tsx
 * (CONVENTIONS.md §13). The popover itself is `tediOverlay`, nested inside.
 *
 * - **Trigger.** `mobile` is upstream's `isBreakpointBelow(useBreakpoint(),
 *   'md')`, i.e. `(width < 48rem)`: one `matchMedia` query off
 *   `breakpoint.js`'s BREAKPOINTS. The template shows the thumbnail trigger or
 *   the map-button trigger off it.
 * - **Transparency.** `transparency` (0–100) is the slider's and the number
 *   field's value, `x-modelable` on the root so `x-model` / `wire:model` make
 *   it controlled. `setTransparency()` clamps as upstream's
 *   `clampTransparency` does (NaN → 0), writes the value, and dispatches
 *   `tedi:transparency-change` (`detail.value`) from the root; an Alpine
 *   effect keeps both controls and the slider's progress custom properties in step.
 * - **Focus.** Opening moves focus to the first focusable element of the
 *   panel, as upstream's FloatingFocusManager does.
 */
import { BREAKPOINTS } from './breakpoint.js';

export const clampTransparency = (value) => {
    const next = Number(value);
    if (Number.isNaN(next)) return 0;
    return Math.min(100, Math.max(0, next));
};

export function baseMapSelection(config) {
    const cfg = config || {};
    const s = {};

    return {
        mobile: false,
        transparency: clampTransparency(cfg.transparency ?? 0),

        init() {
            s.root = this.$el;
            s.query = window.matchMedia(`(min-width: ${BREAKPOINTS.md}rem)`);
            s.onQuery = () => {
                this.mobile = !s.query.matches;
            };
            s.query.addEventListener('change', s.onQuery);
            s.onQuery();
            s.effect = window.Alpine.effect(() => this._sync(this.transparency));

            // A morph of an ancestor puts the slider track's progress back
            // to the server's value; re-apply the live one.
            const livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                const off = livewire.hook('morphed', ({ el }) => {
                    if (el && s.root && el.contains(s.root)) this._sync(this.transparency);
                });
                s.offMorph = () => typeof off === 'function' && off();
            }
        },

        destroy() {
            s.query?.removeEventListener('change', s.onQuery);
            if (s.effect) window.Alpine.release(s.effect);
            s.offMorph?.();
            s.root = null;
        },

        setTransparency(value) {
            const next = clampTransparency(value);
            this.transparency = next;
            this._sync(next);
            s.root?.dispatchEvent(new CustomEvent('tedi:transparency-change', { detail: { value: next }, bubbles: true }));
        },

        /** Focus the panel's first focusable element (FloatingFocusManager's initial focus). */
        focusFirst(panel) {
            const target = panel?.querySelector('button:not([disabled]), input:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])');
            (target || panel)?.focus({ preventScroll: true });
        },

        _sync(value) {
            if (!s.root) return;
            // A bound model can hold null or an out-of-range number.
            value = clampTransparency(value);
            const range = s.root.querySelector('[data-tedi-base-map-selection="range"]');
            const field = s.root.querySelector('[data-tedi-base-map-selection="field"]');
            if (range) {
                if (Number(range.value) !== value) range.value = String(value);
                const track = range.closest('.tedi-slider__track');
                if (track) {
                    const min = Number(range.min) || 0;
                    const max = Number(range.max) || 100;
                    const progress = max === min ? 0 : ((value - min) / (max - min)) * 100;
                    track.style.setProperty('--tedi-slider-progress', `${progress}%`);
                    track.style.setProperty('--tedi-slider-progress-ratio', String(progress / 100));
                }
            }
            if (field && field.value !== String(value)) {
                field.value = String(value);
            }
        },
    };
}
