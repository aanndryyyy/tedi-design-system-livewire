/**
 * tediScrollSpy — which page section is being read, for the `activeId` of a
 * table of contents or any other in-page navigation.
 *
 * Port of Angular's `scrollSpy()` (src/tedi/utils/scroll-spy.util.ts, 10.1.0)
 * and React's `useScrollSpy` (src/tedi/helpers/hooks/use-scroll-spy.ts). Both
 * TOCs are CONTROLLED, so neither ships a spy inside the component; the helper
 * is opt-in and the consumer wires it. Here it is an Alpine scope the consumer
 * puts around the TOC (and usually the sections):
 *
 *   <div x-data="tediScrollSpy({ ids: ['intro', 'methods'] })">
 *       <tedi:table-of-contents active-id="intro" x-model.parent="activeId">
 *           <tedi:table-of-contents-item item-id="intro">
 *               <tedi:link href="#intro" x-on:click.prevent="scrollToSection('intro')">…</tedi:link>
 *           </tedi:table-of-contents-item>
 *           …
 *       </tedi:table-of-contents>
 *       <section id="intro">…</section>
 *       …
 *   </div>
 *
 * `x-model.parent`, not `x-model`: the TOC root is an Alpine scope with its own
 * `activeId` (it is `x-modelable="activeId"`), and plain `x-model` evaluates
 * its expression on that element, so `activeId` would name the TOC's own
 * property. `.parent` evaluates it one element up, in the spy's scope. Inside
 * the TOC, `scrollToSection` resolves to the spy — the TOC scope has no
 * property of that name.
 *
 * Config keys, all optional but `ids`:
 *   ids             — the observed sections' ids, in document order. Sections
 *                     are looked up by `document.getElementById`.
 *   scrollContainer — CSS selector for the element whose scroll drives the
 *                     active id. Omitted or '' follows the window. A selector
 *                     that matches nothing observes nothing and makes
 *                     `scrollToSection` a no-op — upstream's `null`, "not
 *                     mounted yet" — until a later reconnect finds it.
 *   offset          — height in px of anything covering the top of the scroll
 *                     container, such as a sticky header. Default 0; a
 *                     negative or non-numeric value counts as 0.
 *
 * Public state and methods:
 *   activeId            — the section being read; `ids[0]` until another is
 *                         picked, and whenever the picked id leaves `ids`.
 *   ids                 — reactive. Assign a new list to re-observe, e.g. once
 *                         sections that render later are in the DOM (upstream:
 *                         "pass a signal that updates once sections that render
 *                         later are in the DOM").
 *   scrollToSection(id) — make the section active and scroll it to the top of
 *                         the scroll container, `offset` px below the edge.
 *                         Smooth, or instant when the user prefers reduced
 *                         motion. `scrollTo` on the container rather than
 *                         `scrollIntoView`, which would also scroll every
 *                         ancestor (the Storybook docs page around the iframe).
 *
 * The rules, verbatim from upstream:
 *   - One IntersectionObserver per connection, rootMargin
 *     `-${offset}px 0px -55% 0px`: a section counts while it overlaps the top
 *     45% of the container below the offset. The FIRST visible id in `ids`
 *     order wins, not the most visible one.
 *   - At the bottom of the scroll area (2px tolerance) the LAST id wins, so a
 *     short final section can still become active. `scrollTop > 0` is
 *     required: an area too short to scroll is at its top, not its bottom. The
 *     window's height is `documentElement.clientHeight`, not `innerHeight`,
 *     which includes a horizontal scrollbar.
 *   - `scrollToSection` sets the id at once and HOLDS it while the scroll runs,
 *     so the active item doesn't pass through the sections in between. Every
 *     scroll event during the hold restarts a 100ms idle timer; when it fires
 *     the hold ends, and if the scroll was interrupted short of its target
 *     (2px tolerance, target clamped to the scrollable range) the active id is
 *     re-picked from what is actually in view.
 *   - A hold belongs to the container whose scroll it waits for: reconnecting
 *     to a different container element drops it.
 *   - No IntersectionObserver (or no `ids`): nothing is observed and `activeId`
 *     stays on the first id; `scrollToSection` still scrolls.
 *
 * Livewire. The sections are looked up by id when the spy connects, so a
 * morph that replaces them would leave the observer watching detached nodes.
 * After every Livewire `morphed` the spy reconnects — re-resolves
 * `scrollContainer`, re-observes `ids` — once per microtask. The Alpine scope
 * itself survives a morph, so `activeId` and a running hold are kept. A changed
 * server-side list does NOT reach `ids` through the `x-data` expression (Alpine
 * does not re-evaluate it on a morph); assign it, e.g.
 * `x-effect="ids = $wire.sectionIds"`.
 *
 * Both of this package's TOC stories keep the desktop and mobile layouts in the
 * DOM at once (`tedi:show-at` / `tedi:hide-at` toggle `display`), with one spy
 * per layout: the hidden layout's sections never intersect, so its spy idles.
 */

/** How long scrolling must pause before a `scrollToSection` scroll counts as finished. */
const SCROLL_IDLE_MS = 100;
/** Sub-pixel rounding tolerance (px) when comparing scroll positions. */
const SCROLL_TOLERANCE = 2;

// A negative or NaN offset would build an invalid `rootMargin`.
const toOffset = (offset) => Math.max(0, Number(offset) || 0);

/** The container element, `undefined` for the window, or `null` when the selector matches nothing. */
function resolveContainer(selector) {
    if (!selector) return undefined;
    try {
        return document.querySelector(selector);
    } catch (e) {
        // An invalid selector observes nothing rather than aborting init.
        return null;
    }
}

function isAtBottom(container) {
    if (container) {
        return container.scrollTop > 0
            && container.scrollTop + container.clientHeight >= container.scrollHeight - SCROLL_TOLERANCE;
    }
    const root = document.documentElement;
    return window.scrollY > 0
        && root.clientHeight + window.scrollY >= root.scrollHeight - SCROLL_TOLERANCE;
}

function reachedTop(container, top) {
    const root = document.documentElement;
    const current = container ? container.scrollTop : window.scrollY;
    const max = container
        ? container.scrollHeight - container.clientHeight
        : root.scrollHeight - root.clientHeight;
    const target = Math.min(Math.max(0, top), Math.max(0, max));
    return Math.abs(current - target) <= SCROLL_TOLERANCE;
}

export function scrollSpy(config = {}) {
    const selector = config.scrollContainer || '';
    const offset = toOffset(config.offset);
    const initialIds = Array.isArray(config.ids) ? config.ids.slice() : [];

    // Private state lives in this closure, never on the Alpine object: the
    // TOC and the consumer's markup sit inside this scope (CONVENTIONS.md §8).
    const s = {
        picked: undefined,
        locked: false,
        unlockTimer: undefined,
        heldContainer: undefined,
        heldTop: 0,
        pickActiveNow: undefined,
        disconnect: undefined,
        offMorph: undefined,
        reconnectQueued: false,
        // The spy's own scope. `scrollToSection` is called from inside the TOC,
        // where `this` is the TOC's merged scope (which has its own `activeId`),
        // so state is always read and written here, never through `this`.
        self: undefined,
    };

    return {
        activeId: initialIds[0],
        ids: initialIds,

        init() {
            s.self = this;
            this.$watch('ids', () => {
                this._sync();
                this._connect();
            });

            this._connect();

            const livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                const off = livewire.hook('morphed', () => {
                    if (s.reconnectQueued) return;
                    s.reconnectQueued = true;
                    queueMicrotask(() => {
                        s.reconnectQueued = false;
                        this._connect();
                    });
                });
                s.offMorph = typeof off === 'function' ? off : undefined;
            }
        },

        destroy() {
            if (s.disconnect) s.disconnect();
            if (s.offMorph) s.offMorph();
            clearTimeout(s.unlockTimer);
        },

        scrollToSection(id) {
            const section = document.getElementById(id);
            const container = resolveContainer(selector);
            // A `null` container is not ready yet; falling through would scroll the window instead.
            if (!section || container === null) return;

            const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const behavior = reduced ? 'instant' : 'smooth';
            const sectionTop = section.getBoundingClientRect().top;
            const top = container
                ? container.scrollTop + sectionTop - container.getBoundingClientRect().top - offset
                : window.scrollY + sectionTop - offset;

            const self = s.self || this;
            s.picked = id;
            self._sync();
            s.heldContainer = container;
            s.heldTop = top;
            self._holdUntilScrollSettles();

            (container || window).scrollTo({ top, behavior });
        },

        /** Upstream's computed `activeId`: the picked id while it is in `ids`, else the first. */
        _sync() {
            const self = s.self || this;
            const ids = self.ids || [];
            const next = s.picked !== undefined && ids.includes(s.picked) ? s.picked : ids[0];
            if (self.activeId !== next) self.activeId = next;
        },

        _pick(id) {
            s.picked = id;
            this._sync();
        },

        _holdUntilScrollSettles() {
            s.locked = true;
            clearTimeout(s.unlockTimer);
            s.unlockTimer = setTimeout(() => {
                s.locked = false;
                // An interrupted scroll stopped somewhere else, so the clicked section may not be in view.
                if (!reachedTop(s.heldContainer, s.heldTop) && s.pickActiveNow) s.pickActiveNow();
            }, SCROLL_IDLE_MS);
        },

        /** Upstream's `afterRenderEffect` body: (re)observe `ids` inside the current container. */
        _connect() {
            if (s.disconnect) s.disconnect();
            s.disconnect = undefined;

            const ids = (this.ids || []).slice();
            const container = resolveContainer(selector);

            // A hold belongs to the container whose scroll it waits for.
            if (s.locked && container !== s.heldContainer) {
                s.locked = false;
                clearTimeout(s.unlockTimer);
            }

            if (container === null || typeof IntersectionObserver === 'undefined') return;

            const visibility = new Map();

            const pickActive = () => {
                if (s.locked) return;
                if (isAtBottom(container)) {
                    this._pick(ids[ids.length - 1]);
                    return;
                }
                const visible = ids.find((id) => visibility.get(id));
                if (visible) this._pick(visible);
            };

            s.pickActiveNow = pickActive;

            const onScroll = () => {
                if (s.locked) {
                    this._holdUntilScrollSettles();
                    return;
                }
                pickActive();
            };

            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => visibility.set(entry.target.id, entry.isIntersecting));
                    pickActive();
                },
                { root: container || null, rootMargin: `-${offset}px 0px -55% 0px` },
            );

            ids.forEach((id) => {
                const section = document.getElementById(id);
                if (section) observer.observe(section);
            });

            const scroller = container || window;
            scroller.addEventListener('scroll', onScroll, { passive: true });

            s.disconnect = () => {
                observer.disconnect();
                scroller.removeEventListener('scroll', onScroll);
                s.pickActiveNow = undefined;
            };
        },
    };
}
