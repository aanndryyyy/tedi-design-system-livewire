/**
 * `tediMapTimeline`: port of `Timeline` in
 * react/src/community/components/map-components/timeline/timeline.tsx
 * (CONVENTIONS.md §13).
 *
 * The ticks and the needle's starting place are server-rendered as
 * percentages of the track (upstream measures the bar with a ResizeObserver
 * and writes pixels; a percentage of the same bar lands on the same pixel
 * and needs no measuring). This behaviour adds the needle's two
 * interactions, as upstream has them, and nothing else:
 *
 * - **Click** on the track bar moves the needle there. Vertical mode uses
 *   upstream's `rect.height - (clientY - rect.top)`, which mirrors the click
 *   about the bar's middle; that is upstream's behaviour and is kept.
 * - **Drag** of the needle head (mousedown, default prevented, propagation
 *   stopped) follows window mousemove until mouseup. Vertical mode subtracts
 *   upstream's 12px. The head's cursor is `grabbing` meanwhile.
 *
 * Both clamp to the bar. Upstream has no keyboard handling, no touch drag,
 * no play or step control, and does not move the clock to the needle's date;
 * neither does the port. `needle` (percent) is the state; `_apply()` writes it
 * to the needle's inline `left` / `top`, and re-applies it after a Livewire
 * morph of an ancestor.
 *
 * Upstream also adds `styles['no-select']` to `<body>` while dragging. The
 * module has no such rule, so that is `undefined` and the class React adds
 * is the literal string "undefined"; the port adds nothing.
 */
export function mapTimeline(config) {
    const cfg = config || {};
    const s = {};

    return {
        needle: cfg.needle || 0,

        init() {
            s.root = this.$el;
            s.onMove = (event) => this._drag(event);
            s.onUp = () => this._stopDrag();

            const livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                const off = livewire.hook('morphed', ({ el }) => {
                    if (el && s.root && el.contains(s.root)) this._apply();
                });
                s.offMorph = () => typeof off === 'function' && off();
            }

            if (window.ResizeObserver) {
                s.observer = new ResizeObserver(() => this._sizeCanvas());
                const bar = this._bar();
                if (bar) s.observer.observe(bar);
            }
        },

        destroy() {
            this._stopDrag();
            s.observer?.disconnect();
            s.offMorph?.();
            s.root = null;
        },

        /** Upstream's handleClick on the track bar. */
        click(event) {
            const bar = this._bar();
            if (!bar) return;
            const rect = bar.getBoundingClientRect();
            const position = cfg.vertical ? rect.height - (event.clientY - rect.top) : event.clientX - rect.left;
            this._set(position, rect);
        },

        /** Upstream's handleDragStart on the needle head. */
        dragStart(event) {
            event.preventDefault();
            event.stopPropagation();
            this._stopDrag();
            s.dragging = true;
            window.addEventListener('mousemove', s.onMove);
            window.addEventListener('mouseup', s.onUp);
            this._cursor();
        },

        _drag(event) {
            const bar = this._bar();
            if (!s.dragging || !bar) return;
            const rect = bar.getBoundingClientRect();
            const position = cfg.vertical ? event.clientY - rect.top - 12 : event.clientX - rect.left;
            this._set(position, rect);
        },

        _stopDrag() {
            window.removeEventListener('mousemove', s.onMove);
            window.removeEventListener('mouseup', s.onUp);
            s.dragging = false;
            this._cursor();
        },

        _set(position, rect) {
            const size = cfg.vertical ? rect.height : rect.width;
            if (size <= 0) return;
            const clamped = Math.max(0, Math.min(position, size));
            this.needle = (clamped / size) * 100;
            this._apply();
        },

        _bar() {
            return s.root ? s.root.querySelector('.tedi-timeline__track-bar') : null;
        },

        _cursor() {
            const head = s.root?.querySelector('.tedi-timeline__needle-head');
            if (head) head.style.cursor = s.dragging ? 'grabbing' : 'grab';
        },

        /** Upstream sizes the (empty) canvas to the bar on every resize. */
        _sizeCanvas() {
            const bar = this._bar();
            const canvas = s.root?.querySelector('.tedi-timeline__tracks');
            if (!bar || !canvas) return;
            const rect = bar.getBoundingClientRect();
            canvas.width = cfg.vertical ? 1 : Math.round(rect.width);
            canvas.height = cfg.vertical ? Math.round(rect.height) : 1;
        },

        _apply() {
            const needle = s.root?.querySelector('.tedi-timeline__needle');
            if (!needle) return;
            if (cfg.vertical) needle.style.top = `${this.needle}%`;
            else needle.style.left = `${this.needle}%`;
        },
    };
}
