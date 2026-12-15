/**
 * `tediMapSheet`: port of the community `Sheet` in
 * react/src/community/components/map-components/sheet/sheet.tsx
 * (CONVENTIONS.md §13). Deprecated upstream in favour of the TEDI-Ready sheet
 * (`tedi:sheet`).
 *
 * State, upstream's names:
 *   open            the controlled `open` prop. The root has
 *                   `x-modelable="open"`; `close()` sets it false and
 *                   dispatches `tedi:close` (upstream's onClose).
 *   isSheetOpen     the slid-in state (`is-visible`), set 10ms after `open`
 *                   turns true so the transform transitions, cleared at once
 *                   when it turns false.
 *   shouldRender    keeps the closing sheet in the DOM for its 300ms slide.
 *   isDragging      a peek-mode header drag is in progress.
 *   activeActions   upstream's `hasActiveActions`, here client state so the
 *                   `actions` slot can flip it (the WithActions story does).
 *
 * Peek mode (`peek`, upstream's `isVisible`): while `open` is false the
 * sheet stays rendered, showing its header. Clicking the header toggles
 * `isSheetOpen`; dragging it (mousedown / touchstart on the header, move and
 * up on window) grows the sheet from its height at the start, clamped to
 * 100px–90% of the viewport, and once it passes 30% of the viewport the sheet
 * snaps open (`isSheetOpen`) and the inline height is dropped. Releasing below
 * that drops the inline height, so the sheet falls back to its peek. While
 * dragging, `body` gets `user-select: none`.
 *
 * Divergence: upstream reads `clientY` from the touch events too, which
 * TouchEvents do not have, so a touch drag never moves the sheet. Here a
 * touch drag reads the first touch's `clientY`, as upstream's drag start
 * already does.
 */

export function mapSheet(config) {
    const cfg = Object.assign({ open: false, side: 'bottom', peek: false, activeActions: false }, config || {});
    // Private state, kept off the Alpine object (see dock-panel.js).
    const s = {};

    const clientY = (event) => (event.touches && event.touches.length ? event.touches[0].clientY : event.clientY);

    return {
        open: !!cfg.open,
        isSheetOpen: false,
        shouldRender: false,
        isDragging: false,
        activeActions: !!cfg.activeActions,

        init() {
            s.root = this.$el;
            s.onMove = (event) => this._dragMove(event);
            s.onEnd = () => this._dragEnd();

            if (cfg.peek) {
                window.addEventListener('mousemove', s.onMove);
                window.addEventListener('mouseup', s.onEnd);
                window.addEventListener('touchmove', s.onMove);
                window.addEventListener('touchend', s.onEnd);
            }

            this.$watch('open', (open) => this._sync(open));
            this._sync(this.open);
        },

        destroy() {
            clearTimeout(s.timer);
            window.removeEventListener('mousemove', s.onMove);
            window.removeEventListener('mouseup', s.onEnd);
            window.removeEventListener('touchmove', s.onMove);
            window.removeEventListener('touchend', s.onEnd);
            document.body.style.userSelect = '';
        },

        /** Peek mode while closed: upstream's `isVisible && !open`. */
        get peeking() {
            return cfg.peek && !this.open;
        },

        close() {
            this.open = false;
            s.root.dispatchEvent(new CustomEvent('tedi:close', { bubbles: true }));
        },

        overlayClick() {
            if (this.open) this.close();
        },

        headerClick() {
            if (!this.open && cfg.peek && !this.isDragging) {
                this.isSheetOpen = !this.isSheetOpen;
            }
        },

        dragStart(event) {
            if (!cfg.peek || this.open) return;
            this.isDragging = true;
            s.startY = clientY(event);
            s.panel = event.currentTarget.closest('.tedi-sheet');
            s.startHeight = s.panel ? s.panel.offsetHeight : 0;
            document.body.style.userSelect = 'none';
        },

        _dragMove(event) {
            if (!this.isDragging || !s.panel || this.open) return;

            const deltaY = s.startY - clientY(event);
            const newHeight = Math.min(
                window.innerHeight * 0.9,
                Math.max(100, s.startHeight + (cfg.side === 'bottom' ? deltaY : -deltaY))
            );

            s.panel.style.height = newHeight + 'px';

            if (newHeight > window.innerHeight * 0.3) {
                this.isSheetOpen = true;
                s.panel.style.height = '';
                this.isDragging = false;
                // Upstream's effect cleanup, which runs when isDragging changes.
                document.body.style.userSelect = '';
            }
        },

        _dragEnd() {
            if (!this.isDragging) return;
            this.isDragging = false;
            document.body.style.userSelect = '';
            if (!this.isSheetOpen && s.panel) s.panel.style.height = '';
        },

        _sync(open) {
            clearTimeout(s.timer);
            if (open) {
                this.shouldRender = true;
                s.timer = setTimeout(() => {
                    this.isSheetOpen = true;
                }, 10);
            } else {
                this.isSheetOpen = false;
                s.timer = setTimeout(() => {
                    this.shouldRender = false;
                }, 300);
            }
        },
    };
}
