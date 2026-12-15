import { overlay } from './overlay.js';
import { BASE_GAP } from './position.js';

// =========================================================================
// Map dropdown — the community map components' option list
// =========================================================================
//
// A port of the interactive half of React's
// `community/components/map-components/map-dropdown/map-dropdown.tsx`: a
// floating-ui `useFloating` panel with `useClick`, `useListNavigation`,
// `useRole({ role: 'listbox' })` and `useDismiss`. It composes `overlay()`
// for the anchoring and outside-press dismissal (CONVENTIONS.md §11), and adds
// floating-ui's list navigation, which is neither `dropdown()`'s ARIA menu nor
// `multiselect()`'s `aria-activedescendant` listbox: DOM focus moves onto the
// `role="option"` buttons, with a roving tabindex.
//
// What upstream's hooks do, and so what this does:
//   - useClick: the trigger's click toggles the panel.
//   - useListNavigation (`loop`, `selectedIndex` = the first `isActive`
//     item): ArrowDown / ArrowUp on the trigger open the panel and focus the
//     active item (else the first / last enabled one); inside the panel they
//     move focus, wrapping, skipping disabled items. Hovering an item focuses
//     it (on mousemove, not mouseenter). Opening by pointer focuses the active item, or the panel itself
//     when none is active (`FloatingFocusManager initialFocus={-1}`).
//   - useDismiss (`escapeKey: false`, `referencePress: false`): an outside
//     press closes; Escape does NOT. Tab inside the panel closes it.
//   - An item's click runs the consumer's handler, and closes the panel when
//     `closeOnItemClick` (upstream's `closeMenuOnClick`), returning focus to
//     the trigger (FloatingFocusManager's `returnFocus`).
//   - offset(5), flip() and shift(): a 5px gap, flipped to the opposite side
//     when the preferred one does not fit, pushed back into the viewport.
//   - `sameWidth`: the panel's width is the trigger's.
//
// Divergences, documented in map-dropdown.blade.php: upstream's
// `onOpenChange` does not fire when an item click closes the panel, which
// leaves a MapButton showing its open-state styling; here `open` is the one
// source of truth and `tedi:open-change` fires on every change. And upstream's
// Enter on an item runs its handler twice through two paths and leaves the
// panel open; here Enter and Space activate the button natively, once.
//
// The panel is teleported to `<body>` (`x-teleport`, upstream's
// FloatingPortal), so it never becomes a sibling that breaks the trigger's
// `:first-child` / `:last-child` styling in a map button group. Its x-refs
// still resolve: Alpine follows a teleported element back to its scope.
//
// Markup contract, on top of tediOverlay's refs:
//   x-ref="trigger"   the trigger element, carrying the combobox ARIA
//   x-ref="panel"     the role="listbox" panel
//   items are         [data-tedi-map-dropdown-item] buttons in the panel, in order

/**
 * `tediMapDropdown` — `tediOverlay` plus the map dropdown's list navigation.
 *
 * Config:
 *   placement         floating-ui placement, default 'bottom-start'
 *   closeOnItemClick  default true
 *   sameWidth         default false
 *   open              initial state, default false
 */
export function mapDropdown(config) {
    var cfg = config || {};
    var base = overlay({
        placement: cfg.placement || 'bottom-start',
        // offset(5) replaces the engine's 8px base gap.
        offset: 5 - BASE_GAP,
        preventOverflow: true,
        dismissible: true,
        closeOnEscape: false,
        openWith: 'click',
        open: !!cfg.open,
    });
    var baseInit = base.init;
    var baseOnOpen = base._onOpen;
    var basePosition = base.position;
    // The x-data element. Kept in the closure (CONVENTIONS.md §8, "Private
    // state is declared"): events are dispatched from it even when the
    // method runs from a teleported item, whose own `$dispatch` would start
    // under <body> and never reach the trigger's listeners.
    var root = null;

    function emit(name, detail) {
        if (root) root.dispatchEvent(new CustomEvent(name, { detail: detail, bubbles: true }));
    }

    return Object.defineProperties(base, Object.getOwnPropertyDescriptors({
        /** Index of the item that takes focus next, or -1. */
        _focusIntent: null,

        init: function () {
            root = this.$el;
            baseInit.call(this);

            this.$watch('open', function (value) {
                emit('tedi:open-change', { open: value });
            });
        },

        // -- trigger ----------------------------------------------------

        /** The trigger's click (useClick). */
        triggerClick: function () {
            if (this.open) {
                this.hide(false);
            } else {
                this._focusIntent = 'pointer';
                this.show();
            }
        },

        /** ArrowDown / ArrowUp on the trigger open the list (openOnArrowKeyDown). */
        triggerKeydown: function (event) {
            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;

            event.preventDefault();

            if (this.open) {
                this._focusItem(this._initialIndex(event.key === 'ArrowUp' ? 'last' : 'first'));

                return;
            }

            this._focusIntent = event.key === 'ArrowUp' ? 'last' : 'first';
            this.show();
        },

        // -- panel ------------------------------------------------------

        panelKeydown: function (event) {
            if (event.key === 'Tab') {
                // Upstream's floating onKeyDown: Tab closes, and the focus
                // manager hands focus back to the trigger first, so the
                // browser's Tab moves on from there rather than from the
                // teleported panel at the end of <body>.
                this.hide(true);

                return;
            }

            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;

            event.preventDefault();

            var items = this._enabledItems();
            if (!items.length) return;

            var current = items.indexOf(document.activeElement);
            var next;

            if (current === -1) {
                next = event.key === 'ArrowDown' ? 0 : items.length - 1;
            } else {
                next = (current + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
            }

            this._focus(items[next]);
        },

        /** focusItemOnHover: on mousemove, as floating-ui, so a list that opens under a still pointer does not take focus from the active item. */
        itemHover: function (item) {
            if (!item.disabled) this._focus(item);
        },

        /** An item's click, after the consumer's own handlers on the item. */
        itemClick: function (index, event) {
            var item = this._items()[index];
            if (!item || item.disabled) return;

            emit('tedi:item-click', { index: index });

            if (cfg.closeOnItemClick !== false) {
                this.hide(true);
            }
        },

        // -- overlay hooks ----------------------------------------------

        position: function () {
            if (cfg.sameWidth && this.$refs.trigger && this.$refs.panel) {
                this.$refs.panel.style.width = Math.round(this.$refs.trigger.getBoundingClientRect().width) + 'px';
            }

            basePosition.call(this);
        },

        _onOpen: function () {
            var self = this;
            var intent = this._focusIntent;

            this._focusIntent = null;
            baseOnOpen.call(this);

            // Rendered open (`open`): no user opened it, so focus stays put.
            if (!intent) return;

            this.$nextTick(function () {
                var index = self._initialIndex(intent);

                if (index === -1) {
                    if (self.$refs.panel) self.$refs.panel.focus({ preventScroll: true });
                } else {
                    self._focusItem(index);
                }
            });
        },

        // -- helpers ----------------------------------------------------

        _items: function () {
            var panel = this.$refs.panel;

            return panel ? Array.prototype.slice.call(panel.querySelectorAll('[data-tedi-map-dropdown-item]')) : [];
        },

        _enabledItems: function () {
            return this._items().filter(function (item) { return !item.disabled; });
        },

        /**
         * The item focused on open: the active one (`selectedIndex`), else
         * for a keyboard open the first / last enabled one, else none.
         */
        _initialIndex: function (intent) {
            var items = this._items();
            var active = items.findIndex(function (item) {
                return !item.disabled && item.hasAttribute('data-active');
            });

            if (active !== -1) return active;
            if (intent === 'pointer') return -1;

            var enabled = this._enabledItems();
            if (!enabled.length) return -1;

            return items.indexOf(intent === 'last' ? enabled[enabled.length - 1] : enabled[0]);
        },

        _focusItem: function (index) {
            var item = this._items()[index];
            if (item) this._focus(item);
        },

        /** Roving tabindex: the focused item alone is in the tab order. */
        _focus: function (item) {
            this._items().forEach(function (other) {
                other.setAttribute('tabindex', other === item ? '0' : '-1');
            });
            item.focus({ preventScroll: true });
        },
    }));
}
