/**
 * tediSidenav, tediSidenavItem, tediSidenavDropdownItem: the client-side half
 * of angular/src/tedi/services/sidenav/sidenav.service.ts (Angular 11.0.0)
 * and of the sidenav components that talk to it.
 *
 * Upstream's `SideNavService` is a root singleton: every item registers with
 * it, and the nav, the items, the dropdown items, the toggle and the overlay
 * all read its signals. Here the service state lives on the nav's Alpine
 * scope (`tediSidenav`). Items and dropdown items are DESCENDANTS of the nav,
 * so they read and call it through Alpine's merged data stack
 * (`this.tediSidenavIsItemOpen(id)` from an item resolves on the nav). The
 * toggle and the overlay are SIBLINGS of the nav, so they talk to it over
 * window events:
 *
 *   tedi-sidenav:toggle        { open, top? }   toggle → nav (and nav → toggle
 *                                               when the nav closes the drawer)
 *   tedi-sidenav:overlay-click                  overlay → nav
 *   tedi-sidenav:state         { drawerOpen, secondaryOpen,
 *                                showSecondaryOverlay, top, left }
 *                                               nav → overlay, on every change
 *
 * Every name a scope declares is prefixed (`tediSidenav…`, `sidenavItem…`,
 * `sidenavDd…`): the item's trigger sits inside a `tediOverlay` tooltip
 * scope, and a dropdown item inside an item, so an unprefixed `open` or
 * `toggle` would resolve on the wrong scope (CONVENTIONS.md §8).
 *
 * What the nav owns, as upstream's service does:
 *
 *   - `isCollapsed` (`tediSidenavCollapsed`), toggled by the collapse buttons
 *     (`toggleCollapse()`: back to the main menu, flip, reopen the current
 *     page's section on expand, focus whichever collapse button now shows).
 *   - `isMobileOpen` (`tediSidenavMobileOpen`). `isMobile()` is the server's
 *     `mobile` prop (CONVENTIONS.md §7 #1), fixed for the life of the page.
 *   - Which items have their dropdown open (`tediSidenavOpenItems`, ids), from
 *     which `isMobileItemOpen()`, `isCollapsedItemOpen()` and
 *     `tooltipEnabled()` derive.
 *   - `openDropdownItem` (`tediSidenavOpenDropdownItem`): the one dropdown
 *     item whose 3rd level is open as a mobile drill panel or a desktop
 *     secondary sidenav. A dropdown item expanded inline on the collapsed
 *     rail is tracked apart (`tediSidenavInlineOpen`), as upstream's inline
 *     toggle never reaches the service. Both close when the nav collapses or
 *     expands (upstream's effect on `isMobile()` / `isCollapsed()`).
 *   - The drawer effects: scroll lock, focus trap with `hideOutside()`,
 *     Escape, following a link closes the drawer; opening or closing it goes
 *     back to the main menu, and opening it drills down to the current page
 *     (`openSelectedLevel()`).
 *   - The secondary sidenav: its position (`secondaryPosition()`, measured
 *     beside the nav with the same probe), and closing it on Escape, an
 *     outside click (unless `showSecondaryOverlay` is off and the click is
 *     outside the nav), keyboard focus leaving the nav, or following a link
 *     in it.
 *   - The back buttons' focus restoration (`handleBackToMainMenu()`,
 *     `handleBackToParentMenu()`).
 *
 * Known gaps: a Livewire morph of an element made inert drops the attribute
 * (the server HTML lacks it), so a component re-rendering behind the open
 * drawer becomes reachable again until the drawer reopens. The drawer offset
 * is measured by the toggle on click and window resize, not with upstream's
 * ResizeObserver on the header.
 */
import { getFocusableElements } from './dropdown.js';

/** sidenav.component.ts `KEEP_ACTIVE_SELECTOR`, translated: the overlay, the toast container, the announcer regions. */
const KEEP_ACTIVE_SELECTOR =
    'tedi-sidenav-overlay, tedi-toast-container, [id^="tedi-toast-announcer-"]';

const TOGGLE_SELECTOR = 'button[tedi-sidenav-toggle]:not(.tedi-sidenav-toggle--hidden)';

/** Focusable and actually rendered: the port keeps alternative branches in the DOM behind x-show. */
function visibleFocusable(container) {
    return getFocusableElements(container).filter((el) => el.getClientRects().length > 0);
}

function firstVisible(container, selector) {
    return Array.from(container.querySelectorAll(selector)).find(
        (el) => el.getClientRects().length > 0 && el.tabIndex >= 0,
    );
}

/** sidenav.component.ts `hideOutside()`, verbatim. */
function hideOutside(keep) {
    const hidden = [];
    const isKept = (el) => keep.includes(el) || el.matches(KEEP_ACTIVE_SELECTOR);

    const walk = (parent) => {
        for (const child of Array.from(parent.children)) {
            if (isKept(child)) {
                continue;
            }

            if (keep.some((el) => child.contains(el))) {
                walk(child);
            } else if (!child.hasAttribute('inert')) {
                child.setAttribute('inert', '');
                hidden.push(child);
            }
        }
    };

    walk(keep[0].getRootNode());

    return () => hidden.forEach((el) => el.removeAttribute('inert'));
}

/**
 * The nav (`nav[tedi-sidenav]`).
 *
 * Config: collapsible, collapsed (the server's initial `isCollapsed()`,
 * already false while mobile), mobile, mobileOpen, showSecondaryOverlay.
 */
export function sidenav(config = {}) {
    const {
        collapsible = false,
        collapsed = false,
        mobile = false,
        mobileOpen = false,
        showSecondaryOverlay = true,
    } = config;

    // Registries: item / dropdown item id → { el, … }. Not reactive.
    const items = new Map();
    const dropdownItems = new Map();
    let cleanups = [];
    let trapRelease = null;
    let secondaryRelease = null;
    let previousOverflow = null;
    let wasDrawerOpen = !!mobile && !!mobileOpen;

    return {
        tediSidenavCollapsible: !!collapsible,
        tediSidenavMobile: !!mobile,
        tediSidenavCollapsed: !!collapsible && !!collapsed && !mobile,
        tediSidenavMobileOpen: !!mobileOpen,
        tediSidenavDrawerTop: null,
        tediSidenavShowSecondaryOverlay: !!showSecondaryOverlay,
        tediSidenavOpenItems: [],
        tediSidenavOpenDropdownItem: null,
        tediSidenavOpenDropdownItemOwner: null,
        tediSidenavInlineOpen: [],
        tediSidenavSecondaryPos: null,
        _tediSidenavRoot: null,

        init() {
            const nav = this.$el;
            this._tediSidenavRoot = nav;

            const on = (target, type, handler, options) => {
                target.addEventListener(type, handler, options);
                cleanups.push(() => target.removeEventListener(type, handler, options));
            };

            on(window, 'tedi-sidenav:toggle', (event) => {
                this.tediSidenavMobileOpen = !!event.detail?.open;
                this.tediSidenavDrawerTop = event.detail?.top ?? null;
            });

            on(window, 'tedi-sidenav:overlay-click', () => {
                if (this.tediSidenavSecondaryOpen) {
                    this.tediSidenavCloseSecondary();
                    return;
                }

                this.tediSidenavCloseDrawer();
            });

            on(document, 'keydown', (event) => this.tediSidenavOnKeydown(event));
            on(document, 'click', (event) => this.tediSidenavOnDocumentClick(event));
            on(nav, 'click', (event) => this.tediSidenavOnNavClick(event));

            // onFocusOut(): keyboard focus leaving the nav closes the secondary sidenav.
            on(nav, 'focusout', (event) => {
                const next = event.relatedTarget;

                if (next && this.tediSidenavSecondaryOpen && !nav.contains(next)) {
                    this.tediSidenavCloseSecondary();
                }
            });

            this.$watch('tediSidenavDrawerOpen', (open) => this.tediSidenavDrawerChanged(open));
            this.$watch('tediSidenavSecondaryOpen', (open) => this.tediSidenavMeasureSecondary(open));

            this.tediSidenavLockScroll(this.tediSidenavDrawerOpen);
            this.tediSidenavTrapFocus(this.tediSidenavDrawerOpen);
        },

        destroy() {
            cleanups.forEach((cleanup) => cleanup());
            cleanups = [];
            this.tediSidenavLockScroll(false);
            this.tediSidenavTrapFocus(false);
            this.tediSidenavMeasureSecondary(false);
        },

        // ---- Derived state (the service's computed signals) -------------

        get tediSidenavDrawerOpen() {
            return this.tediSidenavMobile && this.tediSidenavMobileOpen;
        },

        get tediSidenavAnyItemOpen() {
            return this.tediSidenavOpenItems.length > 0;
        },

        get tediSidenavMobileItemOpen() {
            return this.tediSidenavMobile && this.tediSidenavAnyItemOpen;
        },

        get tediSidenavMobileDropdownItemOpen() {
            return this.tediSidenavMobile && this.tediSidenavOpenDropdownItem !== null;
        },

        get tediSidenavDesktopDropdownItemOpen() {
            return !this.tediSidenavMobile && !this.tediSidenavCollapsed && this.tediSidenavOpenDropdownItem !== null;
        },

        get tediSidenavCollapsedItemOpen() {
            return !this.tediSidenavMobile && this.tediSidenavCollapsed && this.tediSidenavAnyItemOpen;
        },

        get tediSidenavSecondaryOpen() {
            return this.tediSidenavDesktopDropdownItemOpen || this.tediSidenavCollapsedItemOpen;
        },

        get tediSidenavTooltipEnabled() {
            return this.tediSidenavCollapsed && !this.tediSidenavAnyItemOpen;
        },

        /** `openItemText()`: the item owning the open 3rd level, else an open item. */
        get tediSidenavOpenItemText() {
            const id = this.tediSidenavOpenDropdownItemOwner ?? this.tediSidenavOpenItems[0];

            return (id && items.get(id)?.text) || '';
        },

        /** The overlay's state, broadcast with `tediSidenavBroadcast()`. */
        tediSidenavBroadcast() {
            const pos = this.tediSidenavSecondaryPos;
            const drawerTop = this.tediSidenavDrawerOpen ? this.tediSidenavDrawerTop ?? 0 : null;

            window.dispatchEvent(new CustomEvent('tedi-sidenav:state', {
                detail: {
                    drawerOpen: this.tediSidenavDrawerOpen,
                    secondaryOpen: this.tediSidenavSecondaryOpen,
                    showSecondaryOverlay: this.tediSidenavShowSecondaryOverlay,
                    top: drawerTop ?? pos?.top ?? null,
                    left: pos?.left ?? null,
                },
            }));
        },

        // ---- Registration ------------------------------------------------

        tediSidenavRegisterItem(id, entry) {
            items.set(id, entry);

            if (entry.open && !this.tediSidenavOpenItems.includes(id)) {
                this.tediSidenavOpenItems = [...this.tediSidenavOpenItems, id];
            }
        },

        tediSidenavUnregisterItem(id) {
            items.delete(id);
            this.tediSidenavSetItemOpen(id, false);
        },

        tediSidenavRegisterDropdownItem(id, entry) {
            dropdownItems.set(id, entry);

            if (entry.open) {
                if (this.tediSidenavCollapsed && !this.tediSidenavMobile) {
                    this.tediSidenavInlineOpen = [...this.tediSidenavInlineOpen, id];
                } else {
                    this.tediSidenavOpenDropdownItem = id;
                    this.tediSidenavOpenDropdownItemOwner = entry.owner ?? null;
                }
            }
        },

        tediSidenavUnregisterDropdownItem(id) {
            dropdownItems.delete(id);
            this.tediSidenavCloseDropdownItem(id);
        },

        // ---- Items --------------------------------------------------------

        tediSidenavIsItemOpen(id) {
            return this.tediSidenavOpenItems.includes(id);
        },

        tediSidenavSetItemOpen(id, open) {
            const isOpen = this.tediSidenavOpenItems.includes(id);

            if (open && !isOpen) {
                this.tediSidenavOpenItems = [...this.tediSidenavOpenItems, id];
            } else if (!open && isOpen) {
                this.tediSidenavOpenItems = this.tediSidenavOpenItems.filter((other) => other !== id);

                // Upstream's dropdown item effect: a secondary sidenav closes with its item's dropdown.
                if (this.tediSidenavOpenDropdownItemOwner === id) {
                    this.tediSidenavCloseOpenDropdownItem();
                }
            }
        },

        // ---- Dropdown items (3rd level) -----------------------------------

        tediSidenavIsDropdownItemOpen(id, inline) {
            return inline ? this.tediSidenavInlineOpen.includes(id) : this.tediSidenavOpenDropdownItem === id;
        },

        /** `toggle()` / `setOpenDropdownItem()` / `clearOpenDropdownItem()`. */
        tediSidenavSetDropdownItemOpen(id, open, inline, owner = null) {
            if (inline) {
                const isOpen = this.tediSidenavInlineOpen.includes(id);

                if (open && !isOpen) {
                    this.tediSidenavInlineOpen = [...this.tediSidenavInlineOpen, id];
                } else if (!open && isOpen) {
                    this.tediSidenavInlineOpen = this.tediSidenavInlineOpen.filter((other) => other !== id);
                }

                return;
            }

            if (open) {
                this.tediSidenavOpenDropdownItem = id;
                this.tediSidenavOpenDropdownItemOwner = owner;
            } else if (this.tediSidenavOpenDropdownItem === id) {
                this.tediSidenavOpenDropdownItem = null;
                this.tediSidenavOpenDropdownItemOwner = null;
            }
        },

        tediSidenavCloseDropdownItem(id) {
            this.tediSidenavSetDropdownItemOpen(id, false, true);
            this.tediSidenavSetDropdownItemOpen(id, false, false);
        },

        tediSidenavCloseOpenDropdownItem() {
            this.tediSidenavOpenDropdownItem = null;
            this.tediSidenavOpenDropdownItemOwner = null;
        },

        /** `handleGoToMainMenu()`. */
        tediSidenavGoToMainMenu() {
            this.tediSidenavCloseOpenDropdownItem();
            this.tediSidenavOpenItems = [];
        },

        /** `closeSecondary()`. */
        tediSidenavCloseSecondary() {
            if (this.tediSidenavCollapsedItemOpen) {
                this.tediSidenavGoToMainMenu();
            } else {
                this.tediSidenavCloseOpenDropdownItem();
            }
        },

        /** `keepsSecondaryOpenOnClick()`. */
        tediSidenavKeepsSecondaryOpenOnClick(target) {
            return !this.tediSidenavShowSecondaryOverlay && !this._tediSidenavRoot.contains(target);
        },

        // ---- Collapse ----------------------------------------------------

        /** `toggleCollapse()` → `handleCollapse()`, then focus the collapse button that shows. */
        tediSidenavToggleCollapse() {
            this.tediSidenavGoToMainMenu();
            this.tediSidenavInlineOpen = [];
            this.tediSidenavCollapsed = !this.tediSidenavCollapsed;

            if (!this.tediSidenavCollapsed) {
                // openSelectedSection()
                this.tediSidenavOpenItems = Array.from(items.entries())
                    .filter(([, entry]) => entry.reopen)
                    .map(([id]) => id);
            }

            const nav = this._tediSidenavRoot;
            this.$nextTick(() => {
                firstVisible(nav, '.tedi-sidenav__collapse, .tedi-sidenav-header__collapse')?.focus();
            });
        },

        // ---- Mobile drawer -----------------------------------------------

        tediSidenavDrawerChanged(open) {
            if (open !== wasDrawerOpen) {
                this.tediSidenavGoToMainMenu();

                // openSelectedLevel(): drill down to the current page.
                if (open) {
                    this.tediSidenavOpenItems = Array.from(items.entries())
                        .filter(([, entry]) => entry.selectedLevel)
                        .map(([id]) => id);

                    for (const [id, entry] of dropdownItems) {
                        if (entry.selectedLevel && this.tediSidenavOpenItems.includes(entry.owner)) {
                            this.tediSidenavOpenDropdownItem = id;
                            this.tediSidenavOpenDropdownItemOwner = entry.owner;
                        }
                    }
                }
            }

            wasDrawerOpen = open;
            this.tediSidenavLockScroll(open);
            this.tediSidenavTrapFocus(open);
        },

        tediSidenavLockScroll(lock) {
            if (lock && previousOverflow === null) {
                previousOverflow = document.body.style.overflow;
                document.body.style.overflow = 'hidden';
            } else if (!lock && previousOverflow !== null) {
                document.body.style.overflow = previousOverflow;
                previousOverflow = null;
            }
        },

        /** The drawer-open effect: focus in, Tab wraps, page inert. */
        tediSidenavTrapFocus(open) {
            if (open && !trapRelease) {
                const nav = this._tediSidenavRoot;
                const toggle = document.querySelector(TOGGLE_SELECTOR);
                const showOutside = hideOutside(toggle ? [nav, toggle] : [nav]);

                const onKeydown = (event) => {
                    if (event.key !== 'Tab' || !nav.contains(document.activeElement)) return;

                    const focusable = visibleFocusable(nav);
                    if (!focusable.length) return;

                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];

                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                };

                document.addEventListener('keydown', onKeydown);

                trapRelease = () => {
                    document.removeEventListener('keydown', onKeydown);
                    showOutside();

                    const active = document.activeElement;
                    if (toggle && (!active || active === document.body || nav.contains(active))) {
                        toggle.focus();
                    }
                };

                // focusInitialElementWhenReady(): after the drawer has rendered.
                this.$nextTick(() => {
                    if (!trapRelease || nav.contains(document.activeElement)) return;

                    const target = nav.querySelector('[cdkFocusInitial], [cdkfocusinitial]')
                        || visibleFocusable(nav)[0];
                    if (target) target.focus();
                });
            } else if (!open && trapRelease) {
                const release = trapRelease;
                trapRelease = null;
                release();
            }
        },

        /** `closeMobileDrawer()`; focus goes back to the toggle when the trap is released. */
        tediSidenavCloseDrawer() {
            this.tediSidenavMobileOpen = false;
            window.dispatchEvent(new CustomEvent('tedi-sidenav:toggle', { detail: { open: false } }));
        },

        // ---- Back buttons --------------------------------------------------

        /** `handleBackToMainMenu()`. */
        tediSidenavBackToMain() {
            const entry = items.get(this.tediSidenavOpenItems[0]);

            this.tediSidenavGoToMainMenu();
            this.$nextTick(() => entry && firstVisible(entry.el, '.tedi-sidenav-item__title')?.focus());
        },

        /** `handleBackToParentMenu()`. */
        tediSidenavBackToParent() {
            const entry = dropdownItems.get(this.tediSidenavOpenDropdownItem);

            this.tediSidenavCloseOpenDropdownItem();
            this.$nextTick(() => entry && firstVisible(
                entry.el,
                ':scope > .tedi-sidenav-dropdown-parent__toggle, :scope > .tedi-sidenav-dropdown-parent__row--trigger, :scope > .tedi-sidenav-dropdown-parent__row > .tedi-sidenav-dropdown-parent__toggle',
            )?.focus());
        },

        // ---- Listeners -----------------------------------------------------

        tediSidenavOnKeydown(event) {
            if (event.key !== 'Escape') return;

            // onEscape()
            if (this.tediSidenavDrawerOpen) {
                this.tediSidenavCloseDrawer();
                return;
            }

            // A desktop secondary sidenav: close(true).
            if (this.tediSidenavDesktopDropdownItemOpen) {
                const entry = dropdownItems.get(this.tediSidenavOpenDropdownItem);

                this.tediSidenavCloseOpenDropdownItem();
                this.$nextTick(() => entry && firstVisible(
                    entry.el,
                    '.tedi-sidenav-dropdown-parent__toggle, .tedi-sidenav-dropdown-parent__row--trigger',
                )?.focus());
                return;
            }

            // A collapsed item's secondary sidenav: close it and focus its trigger.
            if (this.tediSidenavCollapsedItemOpen) {
                const open = this.tediSidenavOpenItems.map((id) => items.get(id)).filter(Boolean);

                this.tediSidenavGoToMainMenu();
                setTimeout(() => open.forEach((entry) => firstVisible(entry.el, '.tedi-sidenav-item__title')?.focus()), 0);
            }
        },

        tediSidenavOnDocumentClick(event) {
            const target = event.target;

            if (!(target instanceof Node) || !target.isConnected) return;
            if (this.tediSidenavKeepsSecondaryOpenOnClick(target)) return;

            // The collapsed rail: a click outside an open item (its dropdown is inside it) closes it.
            if (this.tediSidenavCollapsedItemOpen) {
                for (const id of this.tediSidenavOpenItems) {
                    const entry = items.get(id);

                    if (entry && !entry.el.contains(target)) {
                        this.tediSidenavSetItemOpen(id, false);
                    }
                }
            }

            // The expanded nav: a click outside the open dropdown item closes its secondary sidenav.
            if (this.tediSidenavDesktopDropdownItemOpen) {
                const entry = dropdownItems.get(this.tediSidenavOpenDropdownItem);

                if (entry && !entry.el.contains(target)) {
                    this.tediSidenavCloseOpenDropdownItem();
                }
            }
        },

        tediSidenavOnNavClick(event) {
            const link = event.target instanceof Element ? event.target.closest('a[href]') : null;

            if (!link) return;

            // handlePanelClick(): following a link in a secondary sidenav closes it.
            if (this.tediSidenavSecondaryOpen && link.closest('.tedi-sidenav-dropdown-wrapper--open, .tedi-sidenav-dropdown-parent__panel--open')) {
                this.tediSidenavCloseSecondary();
            }

            // onClick(): following a link in the mobile drawer closes it.
            const keepsPage = event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
                || link.hasAttribute('download')
                || (!!link.getAttribute('target') && link.getAttribute('target') !== '_self');

            if (!keepsPage && this.tediSidenavDrawerOpen) {
                this.tediSidenavCloseDrawer();
            }
        },

        // ---- Secondary sidenav position ------------------------------------

        /** The service's `navRect` effect and `secondaryPosition()`. */
        tediSidenavMeasureSecondary(open) {
            if (secondaryRelease) {
                secondaryRelease();
                secondaryRelease = null;
            }

            if (!open) {
                this.tediSidenavSecondaryPos = null;
                return;
            }

            const nav = this._tediSidenavRoot;
            // As wide as a secondary sidenav, to measure the room it needs.
            const probe = nav.ownerDocument.createElement('div');
            probe.style.cssText =
                'position:fixed;top:0;left:0;width:var(--navigation-vertical-item-width-default);height:0;visibility:hidden;pointer-events:none';
            nav.appendChild(probe);

            const measure = () => {
                const { top: navTop, right, bottom } = nav.getBoundingClientRect();
                const origin = probe.getBoundingClientRect();
                const viewportHeight = nav.ownerDocument.documentElement.clientHeight;
                const viewportWidth = nav.ownerDocument.documentElement.clientWidth;
                const top = Math.max(0, navTop);
                const left = viewportWidth && origin.width
                    ? Math.max(0, Math.min(right, viewportWidth - origin.width))
                    : right;
                const next = {
                    top: top - origin.top,
                    left: left - origin.left,
                    height: Math.max(0, Math.min(bottom, viewportHeight) - top),
                };
                const prev = this.tediSidenavSecondaryPos;

                if (!prev || prev.top !== next.top || prev.left !== next.left || prev.height !== next.height) {
                    this.tediSidenavSecondaryPos = next;
                }
            };

            let frame = 0;
            const handleScroll = () => {
                frame ||= requestAnimationFrame(() => {
                    frame = 0;
                    measure();
                });
            };

            measure();
            window.addEventListener('resize', measure);
            window.addEventListener('scroll', handleScroll, { capture: true, passive: true });

            const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(measure);
            observer?.observe(nav);
            // The nav also moves when the page around it changes size, e.g. a banner above it.
            observer?.observe(nav.ownerDocument.body);

            secondaryRelease = () => {
                cancelAnimationFrame(frame);
                window.removeEventListener('resize', measure);
                window.removeEventListener('scroll', handleScroll, { capture: true });
                observer?.disconnect();
                probe.remove();
            };
        },

        /** Inline `top` / `left` / `height` for an open secondary panel. */
        tediSidenavPanelStyle(active) {
            const pos = active ? this.tediSidenavSecondaryPos : null;

            return {
                top: pos ? pos.top + 'px' : '',
                left: pos ? pos.left + 'px' : '',
                height: pos ? pos.height + 'px' : '',
            };
        },
    };
}

/**
 * An item (`li[tedi-sidenav-item]`) that may own a dropdown.
 *
 * Config: id (also the secondary panel's id), hasDropdown, open (the
 * server's initial `dropdown.open()`), reopen (upstream's
 * `openSelectedSection()` condition: `defaultOpen !== false && hasSelected`),
 * selectedLevel (a dropdown item under it is the current page:
 * `openSelectedLevel()`), text (`textContent()`).
 *
 * Outside a nav (no `tediSidenav…` on the data stack) the item keeps its open
 * state itself.
 */
export function sidenavItem(config = {}) {
    const { id, hasDropdown = false, open = false, reopen = false, selectedLevel = false, text = '' } = config;

    return {
        sidenavItemId: id,
        sidenavItemHasDropdown: !!hasDropdown,
        sidenavItemLocalOpen: !!open,
        _sidenavItemEl: null,

        init() {
            this._sidenavItemEl = this.$el;

            if (typeof this.tediSidenavRegisterItem === 'function') {
                this.tediSidenavRegisterItem(id, {
                    el: this._sidenavItemEl,
                    open: !!open && !!hasDropdown,
                    reopen: !!reopen && !!hasDropdown,
                    selectedLevel: !!selectedLevel && !!hasDropdown,
                    text,
                });
            }
        },

        destroy() {
            if (typeof this.tediSidenavUnregisterItem === 'function') {
                this.tediSidenavUnregisterItem(id);
            }
        },

        get sidenavItemInNav() {
            return typeof this.tediSidenavIsItemOpen === 'function';
        },

        get sidenavItemOpen() {
            if (!this.sidenavItemHasDropdown) return false;

            return this.sidenavItemInNav ? this.tediSidenavIsItemOpen(id) : this.sidenavItemLocalOpen;
        },

        /** `isCollapsedSecondary()`. */
        get sidenavItemCollapsedSecondary() {
            return !!this.tediSidenavCollapsed && !this.tediSidenavMobile;
        },

        get sidenavItemPanelStyle() {
            return this.sidenavItemInNav
                ? this.tediSidenavPanelStyle(this.sidenavItemCollapsedSecondary)
                : {};
        },

        /** `toggleDropdown()`. */
        sidenavItemToggle() {
            if (!this.sidenavItemHasDropdown) return;

            const wasOpen = this.sidenavItemOpen;
            const el = this._sidenavItemEl;

            if (this.sidenavItemInNav) {
                this.tediSidenavSetItemOpen(id, !wasOpen);
            } else {
                this.sidenavItemLocalOpen = !wasOpen;
            }

            if (this.tediSidenavCollapsed || this.tediSidenavMobile) {
                this.$nextTick(() => {
                    if (!wasOpen) {
                        const dropdown = el.querySelector('.tedi-sidenav-dropdown');

                        dropdown && firstVisible(
                            dropdown,
                            '.tedi-sidenav-dropdown-item__trigger, .tedi-sidenav-dropdown-parent__row',
                        )?.focus();
                    } else {
                        firstVisible(el, '.tedi-sidenav-item__title')?.focus();
                    }
                });
            }
        },
    };
}

/**
 * A dropdown item that is the parent of a 3rd level
 * (`li[tedi-sidenav-dropdown-item]` with a `ul[tedi-sidenav-dropdown-list]`).
 *
 * Config: id (also the secondary panel's id), open (the server's initial
 * state), selectedLevel (a nested item is the current page).
 */
export function sidenavDropdownItem(config = {}) {
    const { id, open = false, selectedLevel = false } = config;

    return {
        sidenavDdId: id,
        sidenavDdLocalOpen: !!open,
        _sidenavDdEl: null,

        init() {
            this._sidenavDdEl = this.$el;

            if (typeof this.tediSidenavRegisterDropdownItem === 'function') {
                this.tediSidenavRegisterDropdownItem(id, {
                    el: this.$el,
                    open: !!open,
                    selectedLevel: !!selectedLevel,
                    owner: this.sidenavItemId ?? null,
                });
            }
        },

        destroy() {
            if (typeof this.tediSidenavUnregisterDropdownItem === 'function') {
                this.tediSidenavUnregisterDropdownItem(id);
            }
        },

        get sidenavDdInNav() {
            return typeof this.tediSidenavIsDropdownItemOpen === 'function';
        },

        /** `isInlineToggle()`. */
        get sidenavDdInline() {
            return !this.tediSidenavMobile && !!this.tediSidenavCollapsed;
        },

        /** `hasSecondary()`. */
        get sidenavDdSecondary() {
            return !this.tediSidenavMobile && !this.tediSidenavCollapsed;
        },

        get sidenavDdOpen() {
            return this.sidenavDdInNav
                ? this.tediSidenavIsDropdownItemOpen(id, this.sidenavDdInline)
                : this.sidenavDdLocalOpen;
        },

        /** `isSecondaryOpen()`. */
        get sidenavDdSecondaryOpen() {
            return this.sidenavDdSecondary && this.sidenavDdOpen;
        },

        get sidenavDdPanelStyle() {
            return this.sidenavDdInNav ? this.tediSidenavPanelStyle(this.sidenavDdSecondaryOpen) : {};
        },

        /** `toggle()`: opens or closes the children. */
        sidenavDdToggle() {
            const next = !this.sidenavDdOpen;
            const inline = this.sidenavDdInline;

            if (!this.sidenavDdInNav) {
                this.sidenavDdLocalOpen = next;
                return;
            }

            this.tediSidenavSetDropdownItemOpen(id, next, inline, this.sidenavItemId ?? null);

            if (inline || !next) return;

            // focusFirstItem()
            const host = this._sidenavDdEl;
            this.$nextTick(() => {
                if (this.tediSidenavMobile && host.matches('.tedi-sidenav-dropdown-parent:not(.tedi-sidenav-dropdown-parent--plain)')) {
                    firstVisible(host, ':scope > .tedi-sidenav-dropdown-parent__row > a.tedi-sidenav-dropdown-item__trigger')?.focus();
                    return;
                }

                firstVisible(
                    host,
                    '.tedi-sidenav-dropdown-parent__panel :is(.tedi-sidenav-dropdown-item__trigger, .tedi-sidenav-dropdown-parent__row)',
                )?.focus();
            });
        },

        /** `close(focusTrigger)`. */
        sidenavDdClose(focusTrigger = false) {
            if (!this.sidenavDdOpen) return;

            if (this.sidenavDdInNav) {
                this.tediSidenavCloseDropdownItem(id);
            } else {
                this.sidenavDdLocalOpen = false;
            }

            if (focusTrigger) {
                const host = this._sidenavDdEl;
                this.$nextTick(() => firstVisible(
                    host,
                    '.tedi-sidenav-dropdown-parent__toggle, .tedi-sidenav-dropdown-parent__row--trigger',
                )?.focus());
            }
        },
    };
}
