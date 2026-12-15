/**
 * `tediMapDirections`: port of `Directions` / `DirectionItem` in
 * react/src/community/components/map-components/directions/
 * (CONVENTIONS.md §13), without @dnd-kit.
 *
 * Upstream wraps the items in dnd-kit's `DndContext` + `SortableContext`
 * (`verticalListSortingStrategy`, `closestCenter`); each item's drag handle
 * carries `useSortable`'s attributes and listeners. What that does, and so
 * what this does:
 *
 * - **Pointer drag** (dnd-kit's PointerSensor, no activation constraint): a
 *   primary-button press on a handle picks its item up at once. The item
 *   (`.tedi-directions__item`, the sortable node; its wrapper and the route
 *   line stay put) follows the pointer vertically as
 *   `translate3d(0, dy, 0) scaleX(1) scaleY(1)` and gets
 *   `tedi-directions__item--dragging`; the handle gets `aria-pressed="true"`.
 *   The item whose start-of-drag rect has its centre closest to the dragged
 *   rect's centre is "over" (closestCenter); the items between the two shift
 *   by the dragged item's height plus the gap, with `transform 200ms` (the
 *   vertical list strategy), and the over item shows
 *   `tedi-directions__drop-indicator`: below its handle when the dragged item
 *   came from above, above its content when it came from below (upstream's
 *   `showBelowIndicator` / `showAboveIndicator`). Release drops: the item
 *   moves to the over item's index (`arrayMove`). Escape or a pointercancel
 *   cancels and nothing moves.
 * - **Keyboard sorting** (dnd-kit's KeyboardSensor with
 *   `sortableKeyboardCoordinates`): Space or Enter on a handle picks the item
 *   up, ArrowDown / ArrowUp move it over the next / previous item (clamped),
 *   Space or Enter drops it, Escape cancels; focus stays on the handle,
 *   which goes with its item. Upstream renders the handle focusable and
 *   describes these keys to screen readers, but registers only the
 *   PointerSensor, so its keys do nothing: the port makes the description
 *   true (README divergence). A blur of the handle mid-drag cancels.
 * - **Screen reader text** is dnd-kit's default, in English as upstream: the
 *   hidden instructions every handle's `aria-describedby` names, and the
 *   `role="status"` `aria-live="assertive"` region that announces pick-up,
 *   each change of the item it is over, the drop and a cancel.
 * - **Remove** (the item's closing button) takes the item out of the list;
 *   focus moves to the handle of the item that took its place, else the
 *   one before. **Swap** (shown while there are exactly two items) reverses
 *   them.
 *
 * Every change of the list dispatches `tedi:change` from the root (upstream's
 * `onChange`), detail `{ ids }`: the item ids in their new order. The DOM is
 * reordered client-side, so the list stays usable without a server round
 * trip; a Livewire consumer stores `ids` and re-renders in that order (with
 * `wire:key` on each item, so the morph moves the nodes rather than patching
 * them in place). Items added or removed by a morph or by other script are
 * picked up: the list is read from the DOM on every operation, and `count`
 * (which shows the swap button) follows a MutationObserver.
 *
 * Markup contract, inside the x-data root:
 *   .tedi-directions__items                 the list
 *   [data-tedi-map-directions-item="<id>"]  each item's wrapper, a child of the list
 *   .tedi-directions__item                  the sortable node in it
 *   .tedi-directions__content               where the drop indicator goes
 *   [data-tedi-map-directions-handle]       the drag handle
 *   [data-tedi-map-directions-remove]       the remove button
 *   [data-tedi-map-directions-live]         the live region
 *
 * The pointer, key and click listeners are delegated from the root, so an
 * item rendered later needs no wiring of its own.
 */

const ANNOUNCE = {
    start: (a) => `Picked up draggable item ${a}.`,
    over: (a, o) => (o != null ? `Draggable item ${a} was moved over droppable area ${o}.` : `Draggable item ${a} is no longer over a droppable area.`),
    end: (a, o) => (o != null ? `Draggable item ${a} was dropped over droppable area ${o}` : `Draggable item ${a} was dropped.`),
    cancel: (a) => `Dragging was cancelled. Draggable item ${a} was dropped.`,
};

export function mapDirections() {
    // Private state, kept off the Alpine object (CONVENTIONS.md §8): the
    // items' own content shares this scope's merged data proxy.
    const s = { root: null, observer: null, drag: null, offMorph: null, refocus: null };

    const list = () => s.root && s.root.querySelector('.tedi-directions__items');
    const wrappers = () => {
        const el = list();

        return el ? Array.prototype.filter.call(el.children, (child) => child.hasAttribute('data-tedi-map-directions-item')) : [];
    };
    const idOf = (wrapper) => wrapper.getAttribute('data-tedi-map-directions-item');
    const nodeOf = (wrapper) => wrapper.querySelector('.tedi-directions__item');
    const handleOf = (wrapper) => wrapper.querySelector('[data-tedi-map-directions-handle]');

    function announce(text) {
        const region = s.root && s.root.querySelector('[data-tedi-map-directions-live]');
        if (region) region.textContent = text;
    }

    function emit(name, detail) {
        if (s.root) s.root.dispatchEvent(new CustomEvent(name, { detail, bubbles: true }));
    }

    function emitChange() {
        emit('tedi:change', { ids: wrappers().map(idOf) });
    }

    /**
     * Focus the handle of item `id`, and do it again if the Livewire morph
     * that usually follows a `tedi:change` takes focus away: after a client
     * reorder, Livewire's morph re-inserts the moved item nodes, and a
     * re-inserted element loses focus.
     */
    function focusHandle(id) {
        const wrapper = wrappers().find((w) => idOf(w) === id);
        const handle = wrapper && handleOf(wrapper);
        if (!handle) return;

        handle.focus();
        s.refocus = { id, until: Date.now() + 5000 };
    }

    return {
        /** How many items the list holds; the swap button shows at exactly two. */
        count: 0,

        init() {
            s.root = this.$el;
            this.count = wrappers().length;

            const el = list();
            if (el && typeof MutationObserver === 'function') {
                s.observer = new MutationObserver(() => {
                    this.count = wrappers().length;
                });
                s.observer.observe(el, { childList: true });
            }

            const livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                const off = livewire.hook('morphed', ({ el: morphed }) => {
                    const pending = s.refocus;
                    if (!pending || !morphed || !s.root || !morphed.contains(s.root)) return;

                    s.refocus = null;
                    const lost = !document.activeElement || document.activeElement === document.body;
                    if (lost && Date.now() < pending.until) focusHandle(pending.id);
                    s.refocus = null;
                });
                s.offMorph = () => typeof off === 'function' && off();
            }
        },

        destroy() {
            this._finish(false);
            if (s.observer) s.observer.disconnect();
            if (s.offMorph) s.offMorph();
            s.observer = null;
            s.offMorph = null;
            s.root = null;
        },

        // -- delegated listeners (on the root) ----------------------------

        pointerdown(event) {
            const handle = event.target.closest && event.target.closest('[data-tedi-map-directions-handle]');
            if (!handle || !s.root.contains(handle) || s.drag) return;
            if (event.button !== 0 || event.isPrimary === false) return;

            const wrapper = handle.closest('[data-tedi-map-directions-item]');
            if (!wrapper) return;

            this._start(wrapper, 'pointer', event.clientY);
        },

        keydown(event) {
            const handle = event.target.closest && event.target.closest('[data-tedi-map-directions-handle]');
            if (!handle || !s.root.contains(handle)) return;

            const drag = s.drag;

            if (!drag) {
                if (event.key !== ' ' && event.key !== 'Enter') return;
                event.preventDefault();

                const wrapper = handle.closest('[data-tedi-map-directions-item]');
                if (wrapper) this._start(wrapper, 'keyboard', 0);

                return;
            }

            if (drag.mode !== 'keyboard') return;

            if (event.key === ' ' || event.key === 'Enter') {
                event.preventDefault();
                this._finish(true);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                this._finish(false);
            } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                const next = Math.max(0, Math.min(drag.rects.length - 1, drag.overIndex + (event.key === 'ArrowDown' ? 1 : -1)));
                const from = drag.rects[drag.index];
                const to = drag.rects[next];
                const dy = next > drag.index ? to.bottom - from.bottom : next < drag.index ? to.top - from.top : 0;

                this._move(dy, next);
            }
        },

        click(event) {
            const button = event.target.closest && event.target.closest('[data-tedi-map-directions-remove]');
            if (!button || !s.root.contains(button)) return;

            const wrapper = button.closest('[data-tedi-map-directions-item]');
            if (wrapper) this.remove(wrapper);
        },

        // -- actions ------------------------------------------------------

        /** Upstream's handleDelete. */
        remove(wrapper) {
            const all = wrappers();
            const index = all.indexOf(wrapper);
            if (index === -1) return;

            const focusTarget = all[index + 1] || all[index - 1] || null;
            const hadFocus = wrapper.contains(document.activeElement);

            wrapper.remove();
            this.count = wrappers().length;
            emitChange();

            if (hadFocus && focusTarget) focusHandle(idOf(focusTarget));
        },

        /** Upstream's handleSwap: only with exactly two items. */
        swap() {
            const all = wrappers();
            if (all.length !== 2) return;

            all[0].parentNode.insertBefore(all[1], all[0]);
            emitChange();
        },

        // -- drag ---------------------------------------------------------

        _start(wrapper, mode, clientY) {
            const all = wrappers();
            const index = all.indexOf(wrapper);
            if (index === -1) return;

            const nodes = all.map(nodeOf);
            const rects = nodes.map((node) => node.getBoundingClientRect());
            const handle = handleOf(wrapper);

            const drag = {
                mode,
                wrappers: all,
                nodes,
                rects,
                index,
                // The keyboard starts over the item itself, so the first arrow
                // key moves from there even within the first frame.
                overIndex: mode === 'keyboard' ? index : -1,
                startY: clientY,
                dy: 0,
                handle,
                indicator: null,
                listeners: [],
            };
            s.drag = drag;

            nodes[index].classList.add('tedi-directions__item--dragging');
            if (handle) handle.setAttribute('aria-pressed', 'true');
            announce(ANNOUNCE.start(idOf(wrapper)));

            const on = (target, type, fn, options) => {
                target.addEventListener(type, fn, options);
                drag.listeners.push(() => target.removeEventListener(type, fn, options));
            };

            if (mode === 'pointer') {
                on(document, 'pointermove', (event) => this._move(event.clientY - drag.startY, null));
                on(document, 'pointerup', () => this._finish(true));
                on(document, 'pointercancel', () => this._finish(false));
                on(document, 'keydown', (event) => {
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        this._finish(false);
                    }
                });
                // The press must not select text or start a native drag.
                on(document, 'selectstart', (event) => event.preventDefault());
                on(document, 'dragstart', (event) => event.preventDefault());
            } else if (handle) {
                on(handle, 'blur', () => this._finish(false));
            }

            // dnd-kit resolves the first "over" right after pick-up: the item itself.
            if (mode === 'keyboard') {
                requestAnimationFrame(() => {
                    if (s.drag === drag && drag.overIndex === index) announce(ANNOUNCE.over(idOf(wrapper), idOf(wrapper)));
                });
            } else {
                requestAnimationFrame(() => {
                    if (s.drag === drag && drag.overIndex === -1) this._move(drag.dy, null);
                });
            }
        },

        /** Move the dragged item by `dy` px; `overIndex` given (keyboard) or found by closestCenter. */
        _move(dy, overIndex) {
            const drag = s.drag;
            if (!drag) return;

            drag.dy = dy;

            if (overIndex === null) {
                const from = drag.rects[drag.index];
                const centre = from.top + from.height / 2 + dy;
                let best = -1;
                let bestDistance = Infinity;

                drag.rects.forEach((rect, i) => {
                    const distance = Math.abs(rect.top + rect.height / 2 - centre);
                    if (distance < bestDistance) {
                        bestDistance = distance;
                        best = i;
                    }
                });
                overIndex = best;
            }

            drag.nodes[drag.index].style.transform = `translate3d(0px, ${dy}px, 0px) scaleX(1) scaleY(1)`;

            if (overIndex === drag.overIndex) return;

            drag.overIndex = overIndex;
            this._layout();
            announce(ANNOUNCE.over(idOf(drag.wrappers[drag.index]), overIndex === -1 ? null : idOf(drag.wrappers[overIndex])));
        },

        /** The vertical list strategy's shifts and the drop indicator, for the current over index. */
        _layout() {
            const drag = s.drag;
            const { index: a, overIndex: o, rects } = drag;
            const active = rects[a];

            drag.nodes.forEach((node, i) => {
                if (i === a) return;

                let shift = 0;
                if (a < o && i > a && i <= o) {
                    // Moving down: the items in between move up by the
                    // dragged item's height plus the gap below it.
                    const next = rects[a + 1];
                    shift = -(active.height + (next ? next.top - active.bottom : 0));
                } else if (a > o && i >= o && i < a) {
                    const previous = rects[a - 1];
                    shift = active.height + (previous ? active.top - previous.bottom : 0);
                }

                node.style.transition = 'transform 200ms';
                node.style.transform = `translate3d(0px, ${shift}px, 0px) scaleX(1) scaleY(1)`;
            });

            if (drag.indicator) drag.indicator.remove();
            drag.indicator = null;

            if (o !== -1 && o !== a) {
                const content = drag.nodes[o].querySelector('.tedi-directions__content');
                if (content) {
                    const indicator = document.createElement('div');
                    indicator.className = 'tedi-directions__drop-indicator';
                    if (a > o) {
                        content.insertBefore(indicator, content.firstChild);
                    } else {
                        content.appendChild(indicator);
                    }
                    drag.indicator = indicator;
                }
            }
        },

        /** Drop (`commit`) or cancel the drag in progress. */
        _finish(commit) {
            const drag = s.drag;
            if (!drag) return;

            s.drag = null;
            drag.listeners.forEach((off) => off());

            if (drag.indicator) drag.indicator.remove();
            drag.nodes.forEach((node) => {
                node.style.transform = '';
                node.style.transition = '';
                if (!node.getAttribute('style')) node.removeAttribute('style');
            });
            drag.nodes[drag.index].classList.remove('tedi-directions__item--dragging');
            if (drag.handle) drag.handle.removeAttribute('aria-pressed');

            const activeId = idOf(drag.wrappers[drag.index]);

            if (!commit) {
                announce(ANNOUNCE.cancel(activeId));

                return;
            }

            const o = drag.overIndex;
            announce(ANNOUNCE.end(activeId, o === -1 ? null : idOf(drag.wrappers[o])));

            if (o === -1 || o === drag.index) return;

            // arrayMove(items, index, o).
            const wrapper = drag.wrappers[drag.index];
            const anchor = drag.wrappers[o];
            const hadFocus = wrapper.contains(document.activeElement);
            anchor.parentNode.insertBefore(wrapper, o > drag.index ? anchor.nextSibling : anchor);
            if (hadFocus) focusHandle(activeId);

            emitChange();
        },
    };
}
