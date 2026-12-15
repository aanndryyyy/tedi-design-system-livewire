/**
 * tediSlider — the slider's live value, interaction state and thumb tooltip.
 *
 * Port of the client half of
 * angular/src/tedi/components/form/slider/slider.component.ts:
 *
 *   - `handleInput()`: the value follows the native range input, so the
 *     progress fill (`--tedi-slider-progress` / `-ratio` on the track, which
 *     also places `.tedi-slider__thumb-anchor`), the `showCurrentValue` label
 *     and the thumb tooltip's text follow dragging and the keyboard. The input
 *     itself is native: arrow keys, Home / End and PageUp / PageDown are the
 *     browser's, and `wire:model` / `x-model` own the form value.
 *   - `isHovered` / `isFocused` / `isDragging` and `tooltipOpen()`: the thumb
 *     tooltip is open while the input is hovered, focused or dragged. Dragging
 *     starts on `pointerdown` and ends on a window `pointerup` /
 *     `pointercancel`, as upstream does.
 *   - `[trackPosition]="isDragging() || isFocused()"`: the tooltip follows the
 *     moving thumb only while it can move. The slider template hands both
 *     flags to the nested `tediOverlay` with an `x-effect`.
 *   - `tedi-slider--dragging`, bound in the template.
 *
 * `valueFormatter` is a PHP callable, which the browser cannot run. The
 * server therefore formats every value the slider can take (one per step) and
 * passes the list as `formats`; the client picks the entry for the current
 * step. With no formatter, or a range of more than 1000 steps (where the list
 * is not sent), the client shows the number as upstream's `${value}` does.
 *
 * State names are prefixed (`slider…`) for the reason `tediRating` gives: a
 * consumer's `x-model="value"` on the input is evaluated in this scope, and
 * the nested tooltip's `tediOverlay` scope sees these names too, so none of
 * them may shadow a consumer's or the overlay's (`open`, `trackPosition`).
 *
 * The value and the range (`min` / `max` / `step`) are NOT config: they are
 * read off the input. Livewire re-initialises an Alpine component whose
 * `x-data` expression changed in a morph, so a value in the config would
 * reset the hover / focus / drag state on every `wire:model.live` round trip.
 *
 * The input is the source of truth. It is re-read on `input` / `change`,
 * whenever script writes its `value` / `valueAsNumber` (`x-model`,
 * `wire:model`), after a native form reset, and after a Livewire morph of
 * anything inside the slider.
 *
 * Config keys:
 *   formats        — the formatted text per step, from `min` upwards, or null.
 *                    A render that changes the list changes the `x-data`
 *                    expression, which Livewire answers by re-initialising.
 *   disabled       — no dragging state and no tooltip while disabled.
 */
export function slider(config = {}) {
    const { formats = null, disabled = false } = config;

    return {
        sliderValue: 0,
        sliderMin: 0,
        sliderMax: 100,
        sliderStep: 1,
        sliderHovered: false,
        sliderFocused: false,
        sliderDragging: false,
        _sliderRoot: null,
        _sliderOffMorph: null,
        _sliderOnReset: null,
        _sliderForm: null,
        _sliderEndDrag: null,
        _sliderListeners: [],

        init() {
            this._sliderRoot = this.$el;
            this._sliderEndDrag = () => this.sliderEndDrag();

            // Listeners go on the input from here rather than as x-on
            // attributes in the template: the input carries the consumer's
            // $attributes, and a consumer's own `x-on:input` would be a
            // duplicate attribute, which the HTML parser drops.
            const input = this._sliderInput();
            if (input) {
                const on = (event, handler) => {
                    input.addEventListener(event, handler);
                    this._sliderListeners.push(() => input.removeEventListener(event, handler));
                };
                on('input', () => this.sliderSync());
                on('change', () => this.sliderSync());
                on('mouseenter', () => { this.sliderHovered = true; });
                on('mouseleave', () => { this.sliderHovered = false; });
                on('focus', () => { this.sliderFocused = true; });
                on('blur', () => { this.sliderFocused = false; });
                on('pointerdown', () => this.sliderPointerDown());
                this._sliderWatchValue(input);
            }

            // Now, so the first binding pass already has the server value;
            // again after a tick, because a consumer's x-model writes the
            // input after this scope inits.
            this.sliderSync();
            this.$nextTick(() => this.sliderSync());

            const livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                const off = livewire.hook('morph.updated', ({ el }) => {
                    if (el && this._sliderRoot.contains(el)) {
                        // wire:model writes a server-changed value from an
                        // Alpine effect that lands after the morph.
                        this.$nextTick(() => this.sliderSync());
                        setTimeout(() => this.sliderSync());
                    }
                });
                this._sliderOffMorph = typeof off === 'function' ? off : null;
            }

            // A native form reset restores the `value` attribute without
            // firing `input`.
            // Kept: destroy() runs after the element has left the DOM, where
            // closest() no longer finds the form.
            this._sliderForm = this._sliderRoot.closest('form');
            if (this._sliderForm) {
                this._sliderOnReset = () => setTimeout(() => this.sliderSync());
                this._sliderForm.addEventListener('reset', this._sliderOnReset);
            }
        },

        destroy() {
            this.sliderEndDrag();
            this._sliderListeners.forEach((off) => off());
            this._sliderListeners = [];
            this._sliderOffMorph?.();
            this._sliderOffMorph = null;

            if (this._sliderForm && this._sliderOnReset) this._sliderForm.removeEventListener('reset', this._sliderOnReset);
            this._sliderForm = null;
            this._sliderOnReset = null;
        },

        /**
         * A value written from script fires no `input` event: `x-model` and
         * `wire:model` do exactly that when their property changes (a paired
         * number field, a server-side update). Upstream's `value` model
         * re-renders on such a write, so the setters are wrapped on this one
         * input to re-sync after it. The instance properties are removed
         * again in destroy(), which restores the prototype's.
         */
        _sliderWatchValue(input) {
            ['value', 'valueAsNumber'].forEach((name) => {
                const native = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, name);
                if (!native || !native.set || Object.prototype.hasOwnProperty.call(input, name)) return;

                const self = this;
                Object.defineProperty(input, name, {
                    configurable: true,
                    enumerable: native.enumerable,
                    get() { return native.get.call(this); },
                    set(next) {
                        native.set.call(this, next);
                        self.sliderSync();
                    },
                });
                this._sliderListeners.push(() => { delete input[name]; });
            });
        },

        _sliderInput() {
            return this._sliderRoot?.querySelector('.tedi-slider__input') || null;
        },

        /**
         * handleInput(): read the value off the input — and the range, so a
         * morph that changes `min` / `max` / `step` is followed too.
         */
        sliderSync() {
            const input = this._sliderInput();
            if (!input) return;

            const number = (name, fallback) => {
                const raw = input.getAttribute(name);
                const parsed = raw === null || raw.trim() === '' ? NaN : Number(raw);
                return Number.isFinite(parsed) ? parsed : fallback;
            };
            this.sliderMin = number('min', this.sliderMin);
            this.sliderMax = number('max', this.sliderMax);
            this.sliderStep = number('step', this.sliderStep);

            const next = input.valueAsNumber;
            if (!Number.isNaN(next)) this.sliderValue = next;
        },

        /** clampedValue() */
        get sliderClamped() {
            return Math.min(this.sliderMax, Math.max(this.sliderMin, this.sliderValue));
        },

        /** progress() — guards max === min, as upstream does. */
        get sliderProgress() {
            const min = this.sliderMin;
            const max = this.sliderMax;
            return max === min ? 0 : ((this.sliderClamped - min) / (max - min)) * 100;
        },

        /** progressStyle(), for `x-bind:style` on the track. */
        get sliderProgressStyle() {
            return {
                '--tedi-slider-progress': this.sliderProgress + '%',
                '--tedi-slider-progress-ratio': String(this.sliderProgress / 100),
            };
        },

        /** formattedValue() */
        get sliderFormatted() {
            const value = this.sliderClamped;

            if (Array.isArray(formats) && this.sliderStep > 0) {
                const text = formats[Math.round((value - this.sliderMin) / this.sliderStep)];
                if (typeof text === 'string') return text;
            }

            return String(value);
        },

        /** tooltipOpen() — canShowTooltip() is decided on the server. */
        get sliderTooltipOpen() {
            return !disabled && (this.sliderHovered || this.sliderFocused || this.sliderDragging);
        },

        /** handlePointerDown() */
        sliderPointerDown() {
            if (disabled || this._sliderInput()?.disabled) return;

            this.sliderDragging = true;
            window.addEventListener('pointerup', this._sliderEndDrag);
            window.addEventListener('pointercancel', this._sliderEndDrag);
        },

        sliderEndDrag() {
            this.sliderDragging = false;
            if (!this._sliderEndDrag) return;
            window.removeEventListener('pointerup', this._sliderEndDrag);
            window.removeEventListener('pointercancel', this._sliderEndDrag);
        },
    };
}
