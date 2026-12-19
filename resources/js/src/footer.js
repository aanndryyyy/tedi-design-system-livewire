// The footer's client-side layout: `tediFooter`, `tediFooterBottom` and
// `tediFooterList`.
//
// `tediFooter` is upstream's `isMobile` signal and the breakpoint service the
// footer parts read through `injectFooter()` (`footer-context.ts`). Angular
// computes `isBelowBreakpoint(mobileBreakpoint)` from a CDK BreakpointObserver;
// here one `matchMedia` query per breakpoint of `breakpoint.js`'s BREAKPOINTS
// keeps `tediFooterBreakpoint` (the index of the largest matching breakpoint,
// the service's `currentBreakpoint`) and `tediFooterMobile` up to date. The
// parts inside the footer bind their `--mobile` classes, a section's accordion
// and its icon visibility to those two names through `$data`, so a part
// rendered outside a footer (no scope) evaluates them as `undefined` and keeps
// the server's desktop markup instead of throwing.
//
// Both values are computed when the scope is created, not in `init()`, so the
// children's first binding pass already sees the real viewport.
//
// `tediFooterBottom` is `footer-bottom.component.ts`'s `syncDots()` /
// `positionDots()`: with `separator`, a `span.tedi-footer-bottom__dot` goes
// after every direct child of the inner strip but the last, and is shown, at
// the midpoint between the two items, only when both sit on the same row. A
// MutationObserver re-syncs when the children change (which also covers a
// Livewire morph removing the dots the server HTML lacks); a ResizeObserver
// re-positions.
//
// `tediFooterList` is `footer-list.component.ts`'s `updateSeparators()`: with
// `separator`, `tedi-footer-list__item--followed` goes on every item whose next
// item has the same vertical centre (the CSS dot after it is then visible).
import { BREAKPOINTS } from './breakpoint.js';

const NAMES = Object.keys(BREAKPOINTS);

// A morph of an ancestor puts the server's class lists back on the parts this
// file decorates; re-apply after it.
function onMorphed(root, callback) {
    const livewire = window.Livewire;
    if (! livewire || typeof livewire.hook !== 'function') return () => {};

    const off = livewire.hook('morphed', ({ el }) => {
        if (el && root && el.contains(root)) callback();
    });

    return () => typeof off === 'function' && off();
}

function currentIndex(queries) {
    let index = 0;
    queries.forEach((query, i) => {
        if (query.matches) index = i;
    });
    return index;
}

/**
 * @param {object} config
 * @param {string} config.mobileBreakpoint  below it the footer stacks
 */
export function footer({ mobileBreakpoint = 'sm' } = {}) {
    const queries = NAMES.map((name) => window.matchMedia(`(min-width: ${BREAKPOINTS[name]}rem)`));
    const target = NAMES.indexOf(mobileBreakpoint);
    const mobileAt = (index) => target !== -1 && index < target;
    const index = currentIndex(queries);
    let onChange = null;

    return {
        tediFooterBreakpoint: index,
        tediFooterMobile: mobileAt(index),

        init() {
            onChange = () => {
                const now = currentIndex(queries);
                this.tediFooterBreakpoint = now;
                this.tediFooterMobile = mobileAt(now);
            };
            queries.forEach((query) => query.addEventListener('change', onChange));
        },

        destroy() {
            queries.forEach((query) => query.removeEventListener('change', onChange));
        },
    };
}

const DOT_CLASS = 'tedi-footer-bottom__dot';
const VISIBLE_DOT_CLASS = 'tedi-footer-bottom__dot--visible';

export function footerBottom() {
    let inner = null;
    let mutationObserver = null;
    let resizeObserver = null;
    let offMorph = null;

    function positionDots(items, dots) {
        const bounds = inner.getBoundingClientRect();
        const rects = items.map((item) => item.getBoundingClientRect());

        dots.forEach((dot, index) => {
            const before = rects[index];
            const after = rects[index + 1];
            const centerY = before.top + before.height / 2;

            // Flex items on the same row share their vertical center.
            if (! before.height || ! after.height || Math.abs(centerY - after.top - after.height / 2) >= 1) {
                dot.classList.remove(VISIBLE_DOT_CLASS);
                return;
            }

            const [left, right] = before.left < after.left ? [before, after] : [after, before];
            const centerX = (left.right + right.left) / 2;

            dot.style.left = `${centerX - bounds.left}px`;
            dot.style.top = `${centerY - bounds.top}px`;
            dot.classList.add(VISIBLE_DOT_CLASS);
        });
    }

    function syncDots() {
        mutationObserver?.disconnect();
        resizeObserver?.disconnect();

        inner.querySelectorAll(`:scope > .${DOT_CLASS}`).forEach((dot) => dot.remove());

        const items = Array.from(inner.children);
        const dots = items.slice(0, -1).map((item) => {
            const dot = document.createElement('span');
            dot.classList.add(DOT_CLASS);
            dot.setAttribute('aria-hidden', 'true');
            inner.insertBefore(dot, item.nextSibling);

            return dot;
        });

        if (dots.length) {
            const update = () => positionDots(items, dots);
            update();

            if (typeof ResizeObserver !== 'undefined') {
                resizeObserver = new ResizeObserver(update);
                resizeObserver.observe(inner);
                items.forEach((item) => resizeObserver.observe(item));
            }
        }

        mutationObserver ??= new MutationObserver(syncDots);
        mutationObserver.observe(inner, { childList: true });
    }

    return {
        init() {
            inner = this.$el;
            syncDots();
            offMorph = onMorphed(inner, syncDots);
        },

        destroy() {
            mutationObserver?.disconnect();
            resizeObserver?.disconnect();
            offMorph?.();
        },
    };
}

const FOLLOWED_CLASS = 'tedi-footer-list__item--followed';

export function footerList() {
    let list = null;
    let resizeObserver = null;
    let mutationObserver = null;
    let offMorph = null;

    function update() {
        const items = Array.from(list.children);
        const centers = items.map((item) => {
            const rect = item.getBoundingClientRect();
            return rect.top + rect.height / 2;
        });

        items.forEach((item, index) => {
            const followed = index < items.length - 1 && Math.abs(centers[index] - centers[index + 1]) < 1;
            item.classList.toggle(FOLLOWED_CLASS, followed);
        });
    }

    function observe() {
        resizeObserver?.disconnect();
        update();

        if (typeof ResizeObserver !== 'undefined') {
            resizeObserver = new ResizeObserver(update);
            resizeObserver.observe(list);
            Array.from(list.children).forEach((item) => resizeObserver.observe(item));
        }
    }

    return {
        init() {
            list = this.$el;
            observe();

            // Items added or replaced (a Livewire morph) are observed too.
            mutationObserver = new MutationObserver(observe);
            mutationObserver.observe(list, { childList: true });
            offMorph = onMorphed(list, update);
        },

        destroy() {
            resizeObserver?.disconnect();
            mutationObserver?.disconnect();
            offMorph?.();
        },
    };
}
