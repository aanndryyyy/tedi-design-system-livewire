/**
 * `tediMapAccordion` and `tediMapAccordionContent`: port of `MapAccordion`
 * and `MapAccordionItemContent` in
 * react/src/community/components/map-components/map-accordion/
 * (CONVENTIONS.md §13).
 *
 * tediMapAccordion is the accordion root's scope, upstream's
 * MapAccordionContext:
 *   openItems    the open item ids (upstream's innerOpenItem). The root has
 *                `x-modelable="openItems"`, so a consumer can bind it with
 *                `x-model`, upstream's controlled `openItem`.
 *   isOpen(id), toggle(id)
 *                as upstream. `toggle` dispatches `tedi:toggle-item`
 *                (detail `{ id }`, bubbling) from the root: upstream's
 *                onToggleItem, which fires in both modes here.
 *   collapsed    the expander mode's collapsed state (upstream's
 *                isCollapsed); `toggleCollapsed()` flips it.
 *   itemCount()  the item children, upstream's count of AccordionItem
 *                children for "<expanderTitle> (<n>)". Items removed from
 *                the DOM (the right panel's dismissed ones) do not count.
 *
 * tediMapAccordionContent is react-animate-height on the content wrapper
 * (duration 300, easing `ease`): closed is `height: 0; overflow: hidden`
 * with the inner wrapper `display: none`, open is `height: auto; overflow:
 * visible`. A change animates the pixel height between the two, as the
 * library does. Upstream sets `aria-hidden` on the wrapper; so does this.
 */

export function mapAccordion(config) {
    const cfg = Object.assign({ open: [] }, config || {});
    // Private state, kept off the Alpine object (see dock-panel.js).
    const s = {};

    return {
        init() {
            s.root = this.$el;
        },

        openItems: Array.isArray(cfg.open) ? cfg.open.slice() : [],
        collapsed: false,

        isOpen(id) {
            return this.openItems.includes(id);
        },

        toggle(id) {
            this.openItems = this.isOpen(id)
                ? this.openItems.filter((item) => item !== id)
                : this.openItems.concat([id]);
            s.root.dispatchEvent(new CustomEvent('tedi:toggle-item', { detail: { id }, bubbles: true }));
        },

        toggleCollapsed() {
            this.collapsed = !this.collapsed;
        },

        itemCount() {
            return s.root.querySelectorAll(':scope > [data-name="map-accordion-item"]').length;
        },
    };
}

export function mapAccordionContent(id) {
    const s = {};
    const DURATION = 300;

    return {
        init() {
            s.wrapper = this.$el;
            s.inner = this.$el.firstElementChild;
            s.first = true;
            this.$watch(() => this.isOpen(id), (open) => this._animate(open));
        },

        destroy() {
            clearTimeout(s.timer);
        },

        _animate(open) {
            const wrapper = s.wrapper;
            const inner = s.inner;
            if (!wrapper || !inner) return;

            clearTimeout(s.timer);
            wrapper.setAttribute('aria-hidden', open ? 'false' : 'true');

            const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const from = wrapper.getBoundingClientRect().height;

            if (open) inner.style.display = '';
            const to = open ? inner.scrollHeight : 0;

            const finish = () => {
                wrapper.style.transition = '';
                wrapper.style.height = open ? 'auto' : '0px';
                wrapper.style.overflow = open ? 'visible' : 'hidden';
                if (!open) inner.style.display = 'none';
            };

            if (reduced) {
                finish();
                return;
            }

            wrapper.style.overflow = 'hidden';
            wrapper.style.height = from + 'px';
            // Commit the start height before transitioning to the end one.
            void wrapper.offsetHeight;
            wrapper.style.transition = 'height ' + DURATION + 'ms ease';
            wrapper.style.height = to + 'px';
            s.timer = setTimeout(finish, DURATION);
        },
    };
}
