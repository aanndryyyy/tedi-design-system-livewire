// Top nav — the client half of `tedi:top-nav`.
//
// Port of the desktop branch of angular/src/tedi/components/layout/top-nav/
// top-nav.component.ts (Angular 11.0.0). The scope sits on the
// `<tedi-top-nav>` root and owns one piece of state, `openKey`: the `key` of
// the item whose submenu is open, or null. Items toggle it, panels `x-show` on
// it, and everything else here is upstream's focus and dismissal handling:
//
//   - The selected item with a submenu starts open (upstream's `openState`
//     linked to `selectedSubmenuItem`). The server renders that state when
//     the nav's `open-key` names it; with no `open-key`, init() opens the
//     first toggle the server marked `data-top-nav-selected`.
//   - A press outside the nav (document `mousedown`, `composedPath()`) and
//     Escape close the open submenu. Escape is left alone when it was already
//     handled (`defaultPrevented`) or when focus is in another part of the
//     page; it returns focus to the open submenu's button first.
//   - A full-width submenu is rendered after the bar, so the DOM order is not
//     the order Tab should follow. `handleTab()` leads Tab from the open
//     submenu's button into the submenu and from its last link on to the next
//     item of the bar (and back with Shift+Tab); Tab from the end of the bar
//     leaves the navigation without walking into the submenu again.
//     `handleFocusIn()` sends Shift+Tab from what follows the nav to the end of
//     the bar instead of the submenu's last link. A focus a press brings is
//     left alone (`pointerFocus`).
//   - A content-width submenu lies over the page, so it closes when focus
//     leaves its item (`handleFocusOut()`), and it is kept inside the viewport:
//     no wider than it, and moved left by what would run past its right edge
//     (`fitInlineSubmenu()`, via `--_top-nav-submenu-shift`), on open and on
//     resize.
//   - A link of the bar closes an open submenu (`follow()`); a subitem closes
//     it and, when focus was inside the submenu, returns focus to the
//     submenu's button (`activateSubitem()`).
//
// NOT HERE: the mobile branch, which upstream renders as a `nav[tedi-sidenav]`
// below `mobileBreakpoint`. See the component's header comment.
//
// Config keys: openKey (the server's `open-key`, or null), submenuFit
// ('full' | 'content').

export function topNav(config = {}) {
    const { openKey = null, submenuFit = 'full' } = config;

    // Private state in a closure (CONVENTIONS.md §8): nested scopes must not
    // be able to write into it.
    let root = null;
    let pointerFocus = false;
    const listeners = [];

    const listen = (target, type, handler) => {
        target.addEventListener(type, handler);
        listeners.push([target, type, handler]);
    };

    const links = () => Array.from(root.querySelectorAll('.tedi-top-nav__link'));

    return {
        openKey,

        init() {
            root = this.$el;

            if (this.openKey === null) {
                const selected = root.querySelector('.tedi-top-nav__link[data-top-nav-selected][data-top-nav-key]');
                if (selected) this.openKey = selected.dataset.topNavKey;
            }

            listen(document, 'mousedown', (event) => {
                if (this.openKey !== null && !event.composedPath().includes(root)) this.closeSubmenu();
            });
            listen(document, 'keydown', (event) => this.handleEscape(event));

            if (submenuFit === 'content') {
                const fit = () => this.fitInlineSubmenu();
                listen(window, 'resize', fit);
                this.$watch('openKey', () => this.$nextTick(fit));
                this.$nextTick(fit);
            }
        },

        destroy() {
            listeners.splice(0).forEach(([target, type, handler]) => target.removeEventListener(type, handler));
        },

        isOpen(key) {
            return this.openKey === key;
        },

        toggleSubmenu(key) {
            this.openKey = this.openKey === key ? null : key;
        },

        closeSubmenu() {
            this.openKey = null;
        },

        /** A link of the bar leads away, so an open submenu closes with it. */
        follow() {
            if (this.openKey !== null) this.closeSubmenu();
        },

        /**
         * Closes the submenu. Focus goes back to the submenu's button, as the
         * subitem it was on is gone, unless a click handler has moved it
         * elsewhere (into a dialog).
         */
        activateSubitem() {
            const active = document.activeElement;
            const inPanel = !!active && root.contains(active) && !!active.closest('.tedi-top-nav__submenu');
            const button = root.querySelector('.tedi-top-nav__link[aria-expanded="true"]');

            this.closeSubmenu();

            if (inPanel) button?.focus();
        },

        handleEscape(event) {
            if (event.key !== 'Escape' || event.defaultPrevented || this.openKey === null) return;

            // Escape pressed while focus is in another part of the page (a
            // modal, a field) is not for the navigation. No focused element
            // counts as the navigation's: not every browser focuses a button
            // on click.
            const active = document.activeElement;
            if (active && active !== document.body && !root.contains(active)) return;

            root.querySelector('.tedi-top-nav__link[aria-expanded="true"]')?.focus();
            this.closeSubmenu();
        },

        /**
         * The open full-width submenu's parts in the order Tab should follow,
         * or null when there is no such submenu to lead Tab through.
         */
        _fullSubmenuOrder() {
            if (submenuFit !== 'full' || this.openKey === null) return null;

            const bar = links();
            const button = bar.find((link) => link.getAttribute('aria-expanded') === 'true');
            const panel = button ? document.getElementById(button.getAttribute('aria-controls') || '') : null;
            const subitems = panel ? Array.from(panel.querySelectorAll('.tedi-top-nav__subitem-link')) : [];

            if (!button || !subitems.length) return null;

            return {
                button,
                first: subitems[0],
                last: subitems[subitems.length - 1],
                next: bar[bar.indexOf(button) + 1],
                lastInBar: bar[bar.length - 1],
            };
        },

        handleTab(event) {
            const order = event.key === 'Tab' ? this._fullSubmenuOrder() : null;
            if (!order) return;

            const { button, first, last, next, lastInBar } = order;
            const from = event.target;

            if (!event.shiftKey && from === lastInBar && lastInBar !== button) {
                // Focus lands on the last link, the last element in the DOM, and
                // the default action moves on past the navigation.
                last.focus();
                return;
            }

            const forward = new Map([
                [button, first],
                [last, next],
            ]);
            const backward = new Map([
                [first, button],
                [next ?? null, next ? last : undefined],
            ]);
            const target = (event.shiftKey ? backward : forward).get(from);

            if (target) {
                event.preventDefault();
                target.focus();
            }
        },

        pointerDown() {
            pointerFocus = true;
        },

        pointerUp() {
            pointerFocus = false;
        },

        handleFocusIn(event) {
            const viaPointer = pointerFocus;
            pointerFocus = false;

            const order = viaPointer ? null : this._fullSubmenuOrder();
            const from = event.relatedTarget;

            if (order && event.target === order.last && order.lastInBar !== order.button && from instanceof Node && !root.contains(from)) {
                order.lastInBar.focus();
            }
        },

        handleFocusOut(event) {
            const next = event.relatedTarget;
            if (submenuFit !== 'content' || this.openKey === null || !(next instanceof Node)) return;

            const item = event.target.closest?.('.tedi-top-nav__item--has-inline-submenu');
            if (item && !item.contains(next)) this.closeSubmenu();
        },

        fitInlineSubmenu() {
            if (this.openKey === null) return;

            const panel = Array.from(root.querySelectorAll('.tedi-top-nav__submenu--inline')).find(
                (candidate) => candidate.dataset.topNavPanel === this.openKey,
            );
            if (!panel) return;

            const viewport = document.documentElement.clientWidth;

            panel.style.setProperty('--_top-nav-submenu-shift', '0px');
            panel.style.maxWidth = `${viewport}px`;

            const { left, right } = panel.getBoundingClientRect();
            const overflow = right - viewport;

            if (overflow > 0) panel.style.setProperty('--_top-nav-submenu-shift', `${Math.min(overflow, left)}px`);
        },
    };
}
