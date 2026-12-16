import { BREAKPOINTS } from './breakpoint.js';

// =========================================================================
// Category search — React community `form/category-search`
// =========================================================================
//
// A port of `react/src/community/components/form/category-search/`
// (`category-search.tsx` + `use-category-search.ts`, React 22.0.0-rc.1 #1237):
// a search bar whose category dropdown switches between a live text search
// and category-specific filter forms, with a non-modal desktop panel and a
// full-screen mobile modal.
//
// WHAT REACT'S CALLBACKS BECOME. React takes render props and callbacks;
// a server-rendered component has neither, so:
//
//   renderFilters    the category's `filters` slot: real form fields inside a
//                    `<form>`. The fields own the draft; it is read with
//                    FormData when a search is submitted. React's `onChange`
//                    is any `input` / `change` event inside the fieldset.
//   initialFilters   the fields' server-rendered values. Clear is
//                    `form.reset()`, followed by `input` + `change` on every
//                    field so `wire:model` / `x-model` follow.
//   onSearch         a `tedi:search` DOM event, dispatched from the category
//                    element and bubbling. `detail` is
//                    `{ category, value, signal, respond(result, getResultCount?) }`.
//                    Call `respond()` synchronously from the listener with the
//                    result or a promise of it (`$wire.search(...)` is one).
//                    A synchronous result skips the loading state, as upstream;
//                    a rejected promise is the error state. Not calling
//                    `respond()` is a synchronous `undefined` result.
//   validateFilters  a `tedi:validate-filters` event with the same `detail`.
//                    `respond()` takes a falsy value (valid) or anything else
//                    (the validation result), or a promise of either. The
//                    result is exposed to the slot as `validation`.
//   validationMessage the category's `validation` slot. Whatever it renders —
//                    an element child that is not a `<template>`, `hidden`, or
//                    `display: none` — is the application's message. A
//                    MutationObserver keeps that live, so a Livewire morph or
//                    an Alpine `x-if` both work.
//   renderResults    the category's `results` slot, rendered by the
//                    application. Inside it, the category scope exposes
//                    `result`, `query` / `filters` (the submitted input) and
//                    `selectResult(text)`.
//   getResultCount   `respond()`'s second argument. Arrays are counted.
//   onOpenChange     `tedi:open-change` (`detail.open`) from the root.
//   onCategoryChange `tedi:category-change` (`detail.categoryId`) from the root.
//   open / categoryId the root's `data-open` / `data-category-id`. Present
//                    means controlled: requests go out as events and only a
//                    changed attribute applies them. A Livewire morph or an
//                    Alpine `x-bind:data-open` both change it.
//   minimizeCounter  `data-minimize-counter`, as `tedi:dock-panel`'s.
//
// POSITIONING. Upstream places the desktop panel with @floating-ui/react
// (`bottom-start`, `shift()` for text results, `size()` with an 8px padding)
// in the `absolute` strategy, whose offset parent is the root
// (`position: relative` in the vendored SCSS). `_placePanel()` below reproduces
// those three middlewares with the clipping maths `position.js` would use,
// relative to the root rather than the viewport, so the panel scrolls with
// the page as upstream's does. Like upstream it re-runs on scroll, resize
// and a size change of the reference or the panel.
//
// PRESENTATION. Desktop is what the server renders. The mobile presentation
// moves three nodes — the bar, the panel and the live region — into the
// modal's body, so filter values typed into the form survive a switch, as
// upstream's single React tree does. A Livewire morph puts them back first
// and moves them again after, `tediDockPanel`'s rule.
//
// Private state lives in the closure `s`, never on the Alpine object
// (CONVENTIONS.md §8): this scope is an ancestor of a dropdown, a modal and
// the consumer's fields.

const STATE_ATTRIBUTES = ['data-open', 'data-category-id', 'data-minimize-counter'];

function isThenable(value) {
    return (typeof value === 'object' || typeof value === 'function')
        && value !== null
        && typeof value.then === 'function';
}

/** use-category-search.ts `hasContent`: false, true, null, undefined and '' render nothing. */
export function hasContent(value) {
    return value !== undefined && value !== null && typeof value !== 'boolean' && value !== '';
}

/** A filter form's values as an object; repeated names (checkbox groups) become arrays. */
function formValues(form) {
    const values = {};
    if (!form || typeof FormData === 'undefined') return values;

    new FormData(form).forEach((value, name) => {
        if (Object.prototype.hasOwnProperty.call(values, name)) {
            values[name] = [].concat(values[name], value);
        } else {
            values[name] = value;
        }
    });

    return values;
}

/**
 * Run after Alpine has applied pending x-show changes: it toggles `display`
 * a frame after the reactive flush (requestAnimationFrame, or setTimeout in
 * a hidden tab), so a check must wait for the same.
 */
function afterShow(callback) {
    const frame = document.visibilityState === 'visible' ? requestAnimationFrame : setTimeout;
    setTimeout(() => frame(callback));
}

function visibleContent(container) {
    if (!container) return false;

    return Array.prototype.some.call(container.children, (child) => {
        if (child.tagName === 'TEMPLATE' || child.hidden) return false;
        return child.style.display !== 'none';
    });
}

/** The clipping rectangle: the viewport, cut by every ancestor that clips overflow, or the boundary. */
function clippingRect(element, boundary) {
    let rect = {
        left: 0,
        top: 0,
        right: document.documentElement.clientWidth,
        bottom: document.documentElement.clientHeight,
    };
    const intersect = (other) => {
        rect = {
            left: Math.max(rect.left, other.left),
            top: Math.max(rect.top, other.top),
            right: Math.min(rect.right, other.right),
            bottom: Math.min(rect.bottom, other.bottom),
        };
    };

    if (boundary) {
        intersect(boundary.getBoundingClientRect());
        return rect;
    }

    for (let node = element.parentElement; node && node !== document.body; node = node.parentElement) {
        const style = getComputedStyle(node);
        if (style.overflowX !== 'visible' || style.overflowY !== 'visible') {
            intersect(node.getBoundingClientRect());
        }
    }

    return rect;
}

export function categorySearch(config) {
    const cfg = config || {};
    const categories = cfg.categories || [];
    const labels = cfg.labels || {};
    const s = {
        root: null,
        requests: new Map(),
        validating: new Set(),
        countFns: {},
        searchedOnOpen: new Set(),
        openRequestedInside: false,
        filterFormSubmitted: false,
        previousPanelView: 'closed',
        previousOpen: false,
        attributes: {},
        query: null,
        onQuery: null,
        observers: [],
        offMorph: null,
        frame: null,
        positionCleanup: null,
        morphFocus: null,
        ready: false,
    };

    const meta = (id) => categories.find((category) => category.id === id) || categories[0];

    function createState(category) {
        return {
            draft: category.mode === 'search' ? (category.initialQuery || '') : null,
            revision: 0,
            completed: null,
            status: 'idle',
            validating: false,
            validation: undefined,
        };
    }

    const initialStates = {};
    const initialMessages = {};
    categories.forEach((category) => {
        initialStates[category.id] = createState(category);
        initialMessages[category.id] = false;
    });

    const firstId = categories.length ? categories[0].id : null;
    const startId = [cfg.categoryId, cfg.defaultCategoryId]
        .find((id) => id != null && categories.some((category) => category.id === id)) || firstId;

    return {
        activeId: startId,
        isOpen: cfg.open != null ? !!cfg.open : !!cfg.defaultOpen,
        isMobile: cfg.mobile === true,
        keepFiltersVisible: false,
        states: initialStates,
        /** Whether each category's `validation` slot currently renders something. */
        messages: initialMessages,

        init() {
            s.root = this.$el;
            s.previousOpen = this.isOpen;

            if (cfg.mobile == null && typeof window.matchMedia === 'function') {
                s.query = window.matchMedia(`(min-width: ${BREAKPOINTS.md}rem)`);
                this.isMobile = !s.query.matches;
                s.onQuery = () => {
                    this.isMobile = !s.query.matches;
                };
                s.query.addEventListener('change', s.onQuery);
            }

            this.$watch('isMobile', () => this._present());
            this.$watch('isOpen', () => this._afterOpenChange());

            // Bindings on the root (x-bind:data-open) apply after init(): read the
            // controlled attributes once they have.
            this.$nextTick(() => {
                STATE_ATTRIBUTES.forEach((name) => {
                    s.attributes[name] = s.root.getAttribute(name);
                });
                const controlledOpen = this._controlled('data-open');
                if (controlledOpen !== null) this.isOpen = controlledOpen === 'true';
                const controlledId = this._controlled('data-category-id');
                if (controlledId !== null && categories.some((c) => c.id === controlledId)) {
                    this.activeId = controlledId;
                }

                this._observe();
                this._present();
                s.ready = true;
                s.previousOpen = this.isOpen;
                this._afterOpenChange(true);
            });

            const livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                const offs = [
                    livewire.hook('morph', ({ el }) => {
                        if (el && s.root && el.contains(s.root)) this._restoreServerLayout();
                    }),
                    livewire.hook('morphed', ({ el }) => {
                        if (el && s.root && el.contains(s.root)) this._afterMorph();
                    }),
                ];
                s.offMorph = () => offs.forEach((off) => typeof off === 'function' && off());
            }
        },

        destroy() {
            s.requests.forEach((controller) => controller.abort());
            s.requests.clear();
            if (s.query && s.onQuery) s.query.removeEventListener('change', s.onQuery);
            s.observers.forEach((observer) => observer.disconnect());
            s.observers = [];
            if (s.offMorph) s.offMorph();
            this._stopPositioning();
        },

        // -- derived state (category-search.tsx render) -------------------------

        get category() {
            return meta(this.activeId);
        },

        get state() {
            return this.states[this.category.id];
        },

        get textMode() {
            return this.category.mode === 'search';
        },

        get loading() {
            return this.state.status === 'loading';
        },

        get hasError() {
            return this.state.status === 'error';
        },

        get hasSearch() {
            return !!(this.state.completed || this.loading || this.hasError);
        },

        get hasValidationMessage() {
            if (this.textMode) return false;
            return !!this.messages[this.category.id] || hasContent(this.state.validation);
        },

        get validatingFilters() {
            return !!this.state.validating;
        },

        get canShowResults() {
            return this.hasSearch && !this.hasValidationMessage && !this.validatingFilters;
        },

        get panelView() {
            if (!this.isOpen) return 'closed';
            if (this.textMode) return this.state.draft && this.hasSearch ? 'results' : 'closed';
            if (this.canShowResults && !this.keepFiltersVisible) return 'results';
            return 'filters';
        },

        get panelVisible() {
            return this.panelView !== 'closed';
        },

        get count() {
            return this.state.completed ? this.state.completed.count : undefined;
        },

        get showEmptyState() {
            return this.count === 0 && !this.loading && !this.hasError;
        },

        get showResults() {
            return !this.loading && !!this.state.completed;
        },

        get filtersChanged() {
            return !this.textMode && !!this.state.completed && this.state.revision !== this.state.completed.revision;
        },

        get toggleLabel() {
            if (this.panelView === 'results') return labels.showFilters;
            if (this.canShowResults) {
                return labels.showResults + (this.count !== undefined ? ` (${this.count})` : '');
            }
            return labels.filter;
        },

        get panelLabel() {
            return `${this.category.label}: ${this.panelView === 'results' ? labels.results : labels.filter}`;
        },

        get announcement() {
            if (!this.panelVisible) return '';
            if (this.validatingFilters) return labels.loading;
            if (!this.loading && !this.hasError && this.state.completed) {
                return `${this.category.label}: ${this.count !== undefined ? this.resultCountLabel(this.count) : labels.results}`;
            }
            return '';
        },

        get barShown() {
            return this.isMobile ? (this.textMode || this.hasSearch) : !cfg.hideSearchBar;
        },

        get fullWidthPanel() {
            return !this.textMode && !!cfg.fullWidthFilterPanel;
        },

        get categoryButtonLabel() {
            return `${labels.category}: ${this.category.label}`;
        },

        get selectorDisabled() {
            return !!cfg.disabled || this.loading;
        },

        get textDraft() {
            return this.textMode ? this.state.draft : '';
        },

        resultCountLabel(count) {
            return String(labels.resultCount || ':count').replace(':count', count);
        },

        isActive(id) {
            return this.category.id === id;
        },

        /** The category scope's getters (`tedi:category-search-category`). */
        resultOf(id) {
            const state = this.states[id];
            return state && state.completed ? state.completed.result : undefined;
        },

        inputOf(id) {
            const state = this.states[id];
            return state && state.completed ? state.completed.input : undefined;
        },

        validationOf(id) {
            const state = this.states[id];
            return state ? state.validation : undefined;
        },

        countOf(id) {
            const state = this.states[id];
            return state && state.completed ? state.completed.count : undefined;
        },

        // -- open state ----------------------------------------------------------

        _controlled(name) {
            return s.root && s.root.hasAttribute(name) ? s.root.getAttribute(name) : null;
        },

        /** setOpen: the request is reported; uncontrolled, it also applies. */
        setOpen(next) {
            if (next && !this.isOpen) s.openRequestedInside = true;
            const controlled = this._controlled('data-open') !== null;
            if (!controlled) this.isOpen = next;
            this._dispatch('tedi:open-change', { open: next });
            // A request the parent declined must not count as an inside one later.
            if (controlled) {
                // A macrotask: the parent's binding lands through Alpine's flush and a MutationObserver.
                setTimeout(() => {
                    if (!this.isOpen) {
                        s.openRequestedInside = false;
                        s.searchedOnOpen.clear();
                    }
                });
            }
        },

        _afterOpenChange(initial) {
            if (!s.ready) return;
            const wasOpen = initial ? false : s.previousOpen;
            const requestedInside = s.openRequestedInside;
            s.previousOpen = this.isOpen;
            s.openRequestedInside = false;

            this._searchOnOpen();

            // An opening from outside the component would otherwise leave focus there.
            if (this.isOpen && !wasOpen && !requestedInside && !this.isMobile && cfg.focusOnOpen !== false && !initial) {
                afterShow(() => {
                    const input = this._part('input');
                    if (this.textMode && input && input.offsetParent !== null) input.focus();
                    else if (this._part('panel')) this._part('panel').focus();
                });
            }

            this._afterRender();
        },

        /** The layout effect that searches a searchOnOpen category once per opening. */
        _searchOnOpen() {
            if (!this.isOpen) {
                s.searchedOnOpen.clear();
                this.keepFiltersVisible = false;
                return;
            }
            const category = this.category;
            const controlledId = this._controlled('data-category-id');
            if (controlledId !== null && controlledId !== category.id && !this.loading) return;
            if (!category.searchOnOpen || cfg.disabled || s.searchedOnOpen.has(category.id)) return;
            s.searchedOnOpen.add(category.id);
            if (this.hasSearch || this.hasValidationMessage) return;
            this.keepFiltersVisible = false;
            this._search(category, this._draftOf(category));
        },

        // -- interactions (category-search.tsx) ----------------------------------

        selectCategory(id) {
            if (cfg.disabled || this.loading) return;
            const controlled = this._controlled('data-category-id') !== null;
            if (!controlled) {
                if (id !== this.category.id) this.keepFiltersVisible = false;
                this.activeId = id;
            }
            this._dispatch('tedi:category-change', { categoryId: id });
            this.setOpen(true);
            // Controlled, the old id is still current: the attribute change searches.
            if (!controlled) this._searchOnOpen();
            this._afterRender();
        },

        focusSearchControl() {
            const target = this.textMode ? this._part('input') : this._part('toggle');
            if (target) target.focus();
        },

        openMobile() {
            if (!cfg.disabled) this.setOpen(true);
        },

        closePanel() {
            this.setOpen(false);
            if (!this.isMobile) this.focusSearchControl();
        },

        clearSearch() {
            if (cfg.disabled) return;
            const category = this.category;
            this._clear(category);
            this.keepFiltersVisible = false;
            // Opening to show the reset form must not count as an opening that searches.
            if (!this.isOpen) s.searchedOnOpen.add(category.id);
            this.setOpen(true);
        },

        /** The filter action bar's Clear filter button. */
        clearFilter() {
            this.clearSearch();
            this.$nextTick(() => {
                if (this.isMobile) {
                    const panel = this._part('panel');
                    if (panel) panel.focus();
                } else {
                    this.focusSearchControl();
                }
            });
        },

        changeQuery(query) {
            if (cfg.disabled || !this.textMode) return;
            const category = this.category;
            this.setOpen(this.isMobile || query.length > 0);

            if (!query) {
                this._clear(category);
                return;
            }

            this._changeDraft(category.id, query);
            if (query.length < (category.minQueryLength || 1)) {
                this._discardResults(category.id);
                return;
            }
            this._search(category, query);
        },

        /** The text input's click: reopen saved results. */
        reopen() {
            if (!cfg.disabled && this.state.completed) this.setOpen(true);
        },

        /** renderResults' selectResult(text), for category `id`. */
        selectResultFor(id, text) {
            const category = meta(id);
            if (category.mode !== 'search' || cfg.disabled) return;
            this._cancel(category.id);
            this.states[category.id].draft = String(text);
            this.states[category.id].status = 'idle';
            this.closePanel();
        },

        submitSearch() {
            const category = this.category;
            const state = this.state;
            if (cfg.disabled || (this.textMode && !state.draft)) return;
            if (this.textMode && state.draft.length < (category.minQueryLength || 1)) return;

            const panel = this._part('panel');
            const focusInPanel = !!panel && panel.contains(document.activeElement);
            // Recover focus before the text retry button disappears.
            if (this.textMode && focusInPanel) this.focusSearchControl();
            s.filterFormSubmitted = this.panelView === 'filters' && focusInPanel;
            this.keepFiltersVisible = false;
            this.setOpen(true);

            if (!this.textMode && !this.hasValidationMessage && state.status === 'idle'
                && state.completed && state.revision === state.completed.revision) {
                this._afterRender();
                return;
            }
            this._search(category, this._draftOf(category));
        },

        /** The form's submit: a pending validation swallows it, as upstream's loading button does. */
        submitFilters(event) {
            if (event) event.preventDefault();
            if (!this.validatingFilters) this.submitSearch();
        },

        toggleView() {
            if (this.panelView === 'closed') {
                this.keepFiltersVisible = false;
                this.setOpen(true);
            } else if (this.panelView === 'results') {
                this.keepFiltersVisible = true;
            } else if (this.canShowResults) {
                this.keepFiltersVisible = false;
            } else {
                this.closePanel();
            }
            this._afterRender();
        },

        /** A field in a filter form changed: React's `onChange` → changeDraft. */
        filtersEdited(id) {
            this._changeDraft(id, null);
        },

        onKeydown(event) {
            if (this.isMobile) return;
            if (event.key !== 'Escape' || event.defaultPrevented || !this.panelVisible) return;
            const target = event.target;
            if (!s.root || !s.root.contains(target)) return;
            // Let an open field dropdown, or the category menu, handle Escape first.
            if (target.closest('[role="combobox"][aria-expanded="true"]')) return;
            if (target.closest('.tedi-dropdown__panel')) return;
            event.stopPropagation();
            event.preventDefault();
            this.closePanel();
        },

        /** tediModal's guarded close: every reason is a request through setOpen. */
        onModalClose(event) {
            event.preventDefault();
            this.setOpen(false);
        },

        // -- use-category-search.ts ---------------------------------------------

        _changeDraft(id, draft) {
            const state = this.states[id];
            if (!state) return;
            if (s.validating.has(id)) {
                this._cancel(id);
                state.status = 'idle';
            }
            if (draft === null) state.revision += 1;
            else state.draft = draft;
            state.validation = undefined;
            this._afterRender();
        },

        _stopValidating(id) {
            if (s.validating.delete(id) && this.states[id]) this.states[id].validating = false;
        },

        _cancel(id) {
            this._stopValidating(id);
            const request = s.requests.get(id);
            if (request) request.abort();
            s.requests.delete(id);
        },

        _discardResults(id) {
            this._cancel(id);
            const state = this.states[id];
            state.completed = null;
            state.status = 'idle';
            this._afterRender();
        },

        _clear(category) {
            this._cancel(category.id);
            const state = this.states[category.id];
            if (category.mode === 'search') {
                state.draft = '';
            } else {
                this._resetFields(category.id);
                state.revision += 1;
            }
            state.completed = null;
            state.status = 'idle';
            state.validation = undefined;
            this._afterRender();
        },

        _resetFields(id) {
            const pane = this._pane(id);
            const form = pane && pane.querySelector('form');
            if (!form) return;
            form.reset();
            Array.prototype.forEach.call(form.elements, (element) => {
                if (element.tagName === 'BUTTON' || element.tagName === 'FIELDSET') return;
                element.dispatchEvent(new Event('input', { bubbles: true }));
                element.dispatchEvent(new Event('change', { bubbles: true }));
            });
        },

        _draftOf(category) {
            if (category.mode === 'search') return this.states[category.id].draft;
            const pane = this._pane(category.id);
            return formValues(pane && pane.querySelector('form'));
        },

        _request(name, id, value, signal) {
            const pane = this._pane(id) || s.root;
            let responded = false;
            let response;
            let countFn = null;
            const event = new CustomEvent(name, {
                bubbles: true,
                detail: {
                    category: id,
                    value,
                    signal,
                    respond(result, getResultCount) {
                        responded = true;
                        response = result;
                        countFn = typeof getResultCount === 'function' ? getResultCount : null;
                    },
                },
            });
            pane.dispatchEvent(event);

            return { responded, response, countFn };
        },

        _complete(id, input, result, revision, countFn) {
            const state = this.states[id];
            let count;
            if (countFn) count = countFn(result);
            else if (Array.isArray(result)) count = result.length;
            state.completed = { input, result, revision, count };
            state.status = 'idle';
        },

        async _search(category, input) {
            const id = category.id;
            const state = this.states[id];
            if (!state) return;
            this._cancel(id);
            const request = new AbortController();
            s.requests.set(id, request);
            const isCurrent = () => s.requests.get(id) === request;
            // The submitted input keeps the revision it had, so later edits show filtersChanged.
            const revision = state.revision;

            try {
                if (category.mode === 'category') {
                    let { response: validation } = this._request('tedi:validate-filters', id, input, request.signal);
                    if (isThenable(validation)) {
                        s.validating.add(id);
                        state.status = 'loading';
                        state.validating = true;
                        state.validation = undefined;
                        this._afterRender();
                        validation = await validation;
                        if (!isCurrent()) return;
                        this._stopValidating(id);
                    }
                    if (hasContent(validation)) {
                        state.completed = null;
                        state.status = 'idle';
                        state.validation = validation;
                        return;
                    }
                }

                const { response: pending, countFn } = this._request('tedi:search', id, input, request.signal);
                if (!isThenable(pending)) {
                    this._complete(id, input, pending, revision, countFn);
                    state.validation = undefined;
                    return;
                }
                state.status = 'loading';
                state.validation = undefined;
                this._afterRender();
                const result = await pending;
                // Callbacks may ignore abort, so only the current request may save its result.
                if (!isCurrent()) return;
                this._complete(id, input, result, revision, countFn);
            } catch (error) {
                if (!isCurrent()) return;
                state.status = 'error';
                state.validation = undefined;
            } finally {
                if (isCurrent()) {
                    s.requests.delete(id);
                    this._stopValidating(id);
                }
                this._afterRender();
            }
        },

        // -- effects ---------------------------------------------------------------

        /**
         * What React's effects do after a render: apply a controlled category
         * once no search is pending, discard results a validation message
         * replaced, recover focus after a submitted filter form became results,
         * and keep the panel placed.
         */
        _afterRender() {
            if (!s.ready) return;

            const controlledId = this._controlled('data-category-id');
            if (controlledId !== null && controlledId !== this.category.id && !this.loading
                && categories.some((c) => c.id === controlledId)) {
                this.activeId = controlledId;
                this.keepFiltersVisible = false;
                this._searchOnOpen();
            }

            this.$nextTick(() => {
                // React reads the application's validationMessage in the same
                // commit as onSearch's state, so an app that clears its message
                // there never sees a discard. The slot here updates in Alpine's
                // flush, so read it once that has run, not from the observer.
                this._readMessages(true);
                if (this.hasValidationMessage && this.hasSearch && !this.validatingFilters) {
                    this._cancel(this.category.id);
                    this.state.completed = null;
                    this.state.status = 'idle';
                }

                const view = this.panelView;
                const previous = s.previousPanelView;
                const submitted = s.filterFormSubmitted;
                s.previousPanelView = view;
                if (!this.validatingFilters) s.filterFormSubmitted = false;

                if (submitted && previous === 'filters' && view === 'results') {
                    // React unmounts the form, so focus falls to body at once. Here
                    // x-show hides it a frame later, and Chromium blurs a hidden
                    // element lazily: check once it is hidden.
                    afterShow(() => {
                        const active = document.activeElement;
                        if (!active || active === document.body || !active.getClientRects().length) {
                            const panel = this._part('panel');
                            if (panel) panel.focus();
                        }
                    });
                }
                this._syncPositioning();
            });
        },

        _onAttributes() {
            const changed = {};
            STATE_ATTRIBUTES.forEach((name) => {
                const value = s.root.getAttribute(name);
                if (value !== s.attributes[name]) changed[name] = value;
                s.attributes[name] = value;
            });

            if ('data-minimize-counter' in changed) {
                if (this._controlled('data-open') === null) this.isOpen = false;
                this._dispatch('tedi:open-change', { open: false });
            }
            if ('data-category-id' in changed) this._afterRender();
            if ('data-open' in changed && changed['data-open'] !== null) {
                this.isOpen = changed['data-open'] === 'true';
            }
        },

        _observe() {
            if (typeof MutationObserver === 'undefined') return;

            const attributes = new MutationObserver(() => this._onAttributes());
            attributes.observe(s.root, { attributes: true, attributeFilter: STATE_ATTRIBUTES });
            s.observers.push(attributes);

            const messages = new MutationObserver(() => this._readMessages());
            messages.observe(s.root, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['style', 'hidden'],
            });
            s.observers.push(messages);
            this._readMessages();
        },

        _readMessages(quiet) {
            let changed = false;
            categories.forEach((category) => {
                const pane = this._pane(category.id);
                const present = visibleContent(pane && pane.querySelector('[data-category-search-validation]'));
                if (this.messages[category.id] !== present) {
                    this.messages[category.id] = present;
                    changed = true;
                }
            });
            if (changed && !quiet) this._afterRender();
        },

        // -- presentation ------------------------------------------------------------

        _part(name) {
            return s.root ? s.root.querySelector(`[data-category-search-part="${name}"]`) : null;
        },

        _pane(id) {
            if (!s.root) return null;
            const panes = s.root.querySelectorAll('[data-category-search-category]');
            return Array.prototype.find.call(panes, (pane) => pane.getAttribute('data-category-search-category') === id) || null;
        },

        _present() {
            const bar = this._part('bar');
            const panel = this._part('panel');
            const status = this._part('status');
            if (this.isMobile) {
                const controls = this._part('mobile-controls');
                const body = this._part('mobile-body');
                if (controls && bar && bar.parentElement !== controls) controls.appendChild(bar);
                if (body && panel && panel.parentElement !== body) body.appendChild(panel);
                if (body && status && status.parentElement !== body) body.appendChild(status);
            } else {
                this._restoreServerLayout();
            }
            this._afterRender();
        },

        _restoreServerLayout() {
            const active = document.activeElement;
            s.morphFocus = active instanceof HTMLElement && s.root.contains(active) ? active : null;
            const anchor = this._part('anchor');
            if (!anchor) return;
            // Back in the server's order (bar, panel, live region), moving only what moved:
            // re-inserting a node that holds focus would blur it.
            let before = anchor;
            ['status', 'panel', 'bar'].forEach((name) => {
                const node = this._part(name);
                if (!node) return;
                if (node.parentElement !== s.root) s.root.insertBefore(node, before);
                before = node;
            });
        },

        _afterMorph() {
            STATE_ATTRIBUTES.forEach((name) => {
                const value = s.root.getAttribute(name);
                if (value !== s.attributes[name]) this._onAttributes();
            });
            this._present();
            this._readMessages();
            const target = s.morphFocus;
            s.morphFocus = null;
            if (target && target.isConnected) target.focus();
        },

        // -- positioning (floating-ui bottom-start + shift + size) ------------------

        _reference() {
            if (cfg.hideSearchBar) return this._part('anchor-reference');
            if (this.fullWidthPanel) return this._part('bar');
            return this._part('main');
        },

        _syncPositioning() {
            const active = !this.isMobile && this.panelVisible;
            if (!active) {
                this._stopPositioning();
                return;
            }
            if (!s.positionCleanup) {
                const schedule = () => {
                    if (s.frame) cancelAnimationFrame(s.frame);
                    s.frame = requestAnimationFrame(() => {
                        s.frame = null;
                        this._placePanel();
                    });
                };
                const offs = [];
                window.addEventListener('resize', schedule);
                document.addEventListener('scroll', schedule, { capture: true, passive: true });
                offs.push(() => window.removeEventListener('resize', schedule));
                offs.push(() => document.removeEventListener('scroll', schedule, { capture: true, passive: true }));
                if (typeof ResizeObserver !== 'undefined') {
                    const observer = new ResizeObserver(schedule);
                    [this._reference(), this._part('panel')].forEach((node) => node && observer.observe(node));
                    offs.push(() => observer.disconnect());
                }
                s.positionCleanup = () => offs.forEach((off) => off());
            }
            this._placePanel();
        },

        _stopPositioning() {
            if (s.frame) cancelAnimationFrame(s.frame);
            s.frame = null;
            if (s.positionCleanup) s.positionCleanup();
            s.positionCleanup = null;
            const panel = this._part('panel');
            if (panel && this.isMobile) {
                ['left', 'top', 'width', 'max-width', '--category-search-panel-available-height']
                    .forEach((property) => panel.style.removeProperty(property));
            }
        },

        _placePanel() {
            const panel = this._part('panel');
            const reference = this._reference();
            if (!panel || !reference || this.isMobile || !this.panelVisible) return;

            const padding = 8;
            const boundary = cfg.panelBoundary ? document.querySelector(cfg.panelBoundary) : null;
            const clip = clippingRect(panel, boundary);
            const rootRect = s.root.getBoundingClientRect();
            const ref = reference.getBoundingClientRect();

            // size(): the space below the reference, and across the clipping area.
            const availableHeight = Math.max(0, clip.bottom - padding - ref.bottom);
            const availableWidth = Math.max(0, clip.right - clip.left - 2 * padding);
            panel.style.setProperty('--category-search-panel-available-height', `${availableHeight}px`);

            // Text results may be wider; filter panels match their reference.
            if (this.textMode) {
                panel.style.width = '';
                panel.style.maxWidth = `${availableWidth}px`;
            } else {
                panel.style.width = `${ref.width}px`;
                panel.style.maxWidth = '';
            }

            let x = ref.left;
            if (this.textMode) {
                // shift(): keep the panel inside the clipping area on the cross axis.
                const width = panel.getBoundingClientRect().width;
                if (x + width > clip.right) x = clip.right - width;
                if (x < clip.left) x = clip.left;
            }

            panel.style.left = `${Math.round(x - rootRect.left)}px`;
            panel.style.top = `${Math.round(ref.bottom - rootRect.top)}px`;
        },

        _dispatch(name, detail) {
            if (s.root) s.root.dispatchEvent(new CustomEvent(name, { bubbles: true, detail }));
        },
    };
}

/**
 * The scope of one `tedi:category-search-category`: what React passes to
 * renderResults / renderFilters, read from the root scope.
 */
export function categorySearchCategory(id) {
    return {
        get result() {
            return this.resultOf(id);
        },
        get query() {
            return this.inputOf(id);
        },
        get filters() {
            return this.inputOf(id);
        },
        get validation() {
            return this.validationOf(id);
        },
        selectResult(text) {
            this.selectResultFor(id, text);
        },
    };
}
