/**
 * tediTabsList — the tab list's overflow handling: the "More" dropdown
 * (`overflowMode: 'dropdown'`, the default) and the scroll fades
 * (`overflowMode: 'scroll'`).
 *
 * Port of angular/src/tedi/components/navigation/tabs/tabs-list/tabs-list.component.ts
 * and tabs-overflow-content.directive.ts. The scope sits on `.tedi-tabs-list`,
 * inside `<tedi:tabs>`'s scope, so `tediActiveTab` and `tediSelect` are read
 * through Alpine's data stack.
 *
 * Kept from upstream (labelled with the scope's names, upstream's in parentheses):
 *
 *   checkOverflow()   overflowing = the tablist's natural scrollWidth >
 *                     the host's clientWidth. While collapsed, every
 *                     unselected trigger is `display: none`, so the
 *                     `--overflow` class is taken off for one synchronous
 *                     read and put back before the browser paints. A zero
 *                     clientWidth (hidden list) is not measured.
 *   tediShowMore()    dropdown mode && overflowing && more than one trigger.
 *                     While it is on, the vendored SCSS hides every trigger
 *                     but the selected one, and the dropdown lists every
 *                     trigger but the selected one, disabled ones included
 *                     (as disabled items).
 *   tediMoreItems()   the triggers that are not the active tab, in DOM order.
 *   tediMoreSelect()  upstream's selectTab() → trigger.activate(): an anchor
 *                     follows its link through a real click. A button is also
 *                     clicked rather than selected directly, so a consumer's
 *                     `wire:click` on `<tedi:tabs.trigger>` (README: the
 *                     stand-in for `valueChange`) runs for a tab picked from
 *                     the menu too. Its click handler selects it.
 *   item content      the trigger's child nodes, cloned into the item when the
 *                     item is created (TabsOverflowContentDirective), and
 *                     rebuilt when the trigger's text changes. The item's
 *                     accessible name is the trigger's trimmed text.
 *   scroll mode       `--fade-start` / `--fade-end` on the host from the
 *                     tablist's scroll position, re-checked on scroll and
 *                     resize, and the active trigger is scrolled into view
 *                     whenever the active tab changes.
 *   ResizeObserver    on the host.
 *
 * Upstream re-measures when its `contentChildren(TabsTriggerComponent)`
 * changes. The DOM is the only registry here, so a MutationObserver on the
 * tablist (children, text, and the triggers' `disabled` / `aria-disabled`)
 * re-reads the triggers and re-measures. That also covers a Livewire morph:
 * morph patches the tablist in place, so the observer stays connected and sees
 * every trigger it adds, removes or relabels. The menu items are built by
 * `x-for` on the client, so the list renders them inside a `wire:ignore`d
 * `<tedi-dropdown-content>` and morph leaves them alone.
 *
 * The scope wraps the consumer's trigger content, so everything the template
 * reads is `tedi`-prefixed (as `<tedi:tabs>`'s are) and the helpers live in
 * the closure: a consumer's own Alpine names inside the list are not shadowed.
 */

const OVERFLOW_CLASS = 'tedi-tabs-list__items--overflow';
const TAB_SELECTOR = '[role="tab"]';

export function tabsList(config = {}) {
    const overflowMode = config.overflowMode === 'scroll' ? 'scroll' : 'dropdown';

    // Private state and helpers in a closure, not on the reactive Alpine
    // object: DOM nodes behind Alpine's proxy break native method calls, and
    // names on the object would shadow the consumer's (see above).
    let host = null;
    let list = null;
    let resize = null;
    let mutation = null;
    let onScroll = null;
    let state = null;

    const triggers = () => {
        if (!list) return [];

        return Array.from(list.querySelectorAll(TAB_SELECTOR))
            .filter((el) => el.closest('[role="tablist"]') === list);
    };

    const trigger = (id) => triggers().find((el) => el.id === id) || null;

    const readTabs = () => {
        state.tediTabs = triggers().map((el) => ({
            id: el.id,
            disabled: el.hasAttribute('disabled') || el.getAttribute('aria-disabled') === 'true',
            label: (el.textContent || '').trim(),
        }));
    };

    const checkOverflow = () => {
        if (!host || !list || list.clientWidth === 0) return;

        const wasCollapsed = list.classList.contains(OVERFLOW_CLASS);
        if (wasCollapsed) list.classList.remove(OVERFLOW_CLASS);
        const naturalWidth = list.scrollWidth;
        if (wasCollapsed) list.classList.add(OVERFLOW_CLASS);

        state.tediIsOverflowing = naturalWidth > host.clientWidth;
    };

    const updateScrollFade = () => {
        if (overflowMode !== 'scroll' || !list) return;

        state.tediCanScrollStart = list.scrollLeft > 0;
        state.tediCanScrollEnd = Math.ceil(list.scrollLeft + list.clientWidth) < list.scrollWidth;
    };

    const scrollActiveIntoView = () => {
        const el = trigger(state.tediActiveTab);
        if (!el) return;

        el.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        updateScrollFade();
    };

    const measure = () => {
        if (overflowMode === 'scroll') {
            updateScrollFade();
        } else {
            checkOverflow();
        }
    };

    return {
        tediOverflowMode: overflowMode,
        tediIsOverflowing: false,
        tediCanScrollStart: false,
        tediCanScrollEnd: false,
        /** [{ id, disabled, label }] for every trigger, in DOM order. */
        tediTabs: [],

        init() {
            state = this;
            host = this.$el;
            list = host.querySelector('[role="tablist"]');
            if (!list) return;

            readTabs();

            if (overflowMode === 'dropdown') {
                checkOverflow();
            } else {
                onScroll = () => updateScrollFade();
                list.addEventListener('scroll', onScroll, { passive: true });
                updateScrollFade();
                this.$watch('tediActiveTab', () => this.$nextTick(scrollActiveIntoView));
                scrollActiveIntoView();
            }

            if (typeof ResizeObserver !== 'undefined') {
                resize = new ResizeObserver(measure);
                resize.observe(host);
            }

            // Not upstream: a trigger measured before its font (an icon's
            // ligature, the text face) has loaded is wider than it will be,
            // and nothing resizes the host once it has. Re-measure when the
            // page's fonts are ready.
            document.fonts?.ready?.then(measure);

            if (typeof MutationObserver !== 'undefined') {
                mutation = new MutationObserver(() => {
                    readTabs();
                    measure();
                });
                mutation.observe(list, {
                    childList: true,
                    subtree: true,
                    characterData: true,
                    attributes: true,
                    attributeFilter: ['disabled', 'aria-disabled'],
                });
            }
        },

        destroy() {
            resize?.disconnect();
            mutation?.disconnect();
            if (list && onScroll) list.removeEventListener('scroll', onScroll);
            host = null;
            list = null;
        },

        tediShowMore() {
            return overflowMode === 'dropdown' && this.tediIsOverflowing && this.tediTabs.length > 1;
        },

        tediMoreItems() {
            const active = this.tediActiveTab;

            return this.tediTabs.filter((tab) => tab.id !== active);
        },

        /** The trigger's child nodes, cloned for a menu item. */
        tediOverflowContent(id) {
            const el = trigger(id);

            return el ? Array.from(el.childNodes).map((node) => node.cloneNode(true)) : [];
        },

        /**
         * A menu item was activated (click, or Enter / Space through the
         * dropdown's keyboard layer). `close` is the dropdown's hide.
         */
        tediMoreSelect(item, close) {
            if (item.disabled) return;

            const el = trigger(item.id);
            if (el) {
                el.click();
            } else {
                this.tediSelect(item.id);
            }

            close();
        },
    };
}
