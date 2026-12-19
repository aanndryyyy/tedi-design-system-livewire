/**
 * `tediSheet` — port of angular/tedi/components/overlay/sheet/sheet.component.ts
 * (with sheet-trigger.directive.ts and sheet-close.directive.ts).
 *
 * One Alpine scope on `tedi:sheet` holds the state the trigger, the panel and
 * the header's collapse toggle share, as Angular's `SheetComponent` does for
 * the directives and parts that inject it. The panel hands its own options
 * (upstream's `tediSheetContent` inputs) over with `register()`, from an
 * `x-init`.
 *
 * Ported, with upstream's constants verbatim:
 * - open / close, with upstream's `closed` → `initial` → `open` → `close`
 *   statuses (350ms in, 300ms out) written to `data-status`;
 * - Escape without a modifier key (`closeOnEscape`), and a click on the
 *   backdrop or — without one — outside the sheet (`closeOnBackdropClick`),
 *   ignoring the trigger and other overlays stacked above the sheet;
 * - focus: on open (not on page load), an element with `cdkFocusInitial`,
 *   else the first tabbable element, else the panel; Tab cycling while
 *   `trapFocus`; on close, focus returns to the previously focused element (or
 *   the trigger) — only while it is still inside the sheet or lost, so closing
 *   a docked sheet does not pull focus back from the page (`returnFocus`);
 * - `lockScroll`, as `overflow: hidden` on `<body>` (upstream's CDK block
 *   scroll strategy);
 * - the trigger's `aria-haspopup="dialog"` / `aria-expanded` /
 *   `aria-controls`, set on the trigger's first element child, the element
 *   `tediSheetTrigger` would sit on;
 * - `tediSheetClose`: a click inside a `[data-tedi-sheet-close]` element
 *   closes the nearest sheet;
 * - collapse, kept across closing and reopening, as upstream's model is;
 *   while collapsed, Escape closes the sheet only from inside it;
 * - reopening while the close transition runs slides back from where the
 *   panel is (upstream #979), so a page button that sets `open = true` again
 *   after the outside click closed the sheet leaves it open;
 * - `tediSheetGroup` (upstream's `SheetGroupDirective`, below): sheets inside
 *   a `tedi:sheet-group` share navigation in the order they were opened. Only
 *   the active one is presented; the others are suspended (open, but closed
 *   to the eye, as upstream's `suspend()`). Docked in a group (collapsed) a
 *   sheet neither traps focus, locks scroll nor closes on an outside press,
 *   so the page stays usable. The header's arrows, position indicator and
 *   docked layouts are `headerLayout()`, called from `tedi:sheet-header`;
 * - the drag gestures — start / expand / dismiss thresholds, the no-drag
 *   selector, and the snap-point maths — line for line, and `snapPointChange`
 *   as a bubbling `tedi-sheet:snap-point-change` event on the panel.
 *
 * Not ported: the CDK overlay and its re-parenting into the overlay container
 * (the panel stays where it is written — see CONVENTIONS.md §11) and the CDK
 * focus trap's sentinel anchors; the Tab cycling stands in for them.
 */

// Upstream's sheet-drag.ts, shared with the table of contents' swipe.
export var DRAG_DISMISS_THRESHOLD = 120;
export var DRAG_EXPAND_THRESHOLD = 40;
// A press only becomes a drag after moving this far, so a tap stays a tap.
var DRAG_START_THRESHOLD_TOUCH = 10;
var DRAG_START_THRESHOLD_MOUSE = 2;

export function dragStartThreshold(event) {
    return event.pointerType === 'touch' ? DRAG_START_THRESHOLD_TOUCH : DRAG_START_THRESHOLD_MOUSE;
}
var DRAG_ZONE_SELECTOR = '.tedi-sheet__handle-zone, .tedi-sheet-header';
// Presses on interactive header content never drag.
var NO_DRAG_SELECTOR = [
    'a[href]',
    'button',
    'input',
    'select',
    'textarea',
    'label',
    '[contenteditable]:not([contenteditable="false"])',
    '[role="button"]',
    '[role="link"]',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

var TABBABLE_SELECTOR = [
    'a[href]',
    'area[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    'iframe',
    '[contenteditable]:not([contenteditable="false"])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

// Upstream's close duration; the 350ms open is the CSS transition's.
var CLOSE_DURATION = 300;
// Upstream ignores clicks inside the CDK overlay container (a confirmation
// modal opened from the sheet, say); these are this package's overlays.
var OTHER_OVERLAY_SELECTOR = '.tedi-modal, .tedi-sheet__overlay';

// CDK's block scroll strategy is shared by every overlay, so the lock is
// counted: a grouped sheet taking over from another holds it without a gap,
// whichever of the two runs first.
var scrollLocks = 0;
var savedOverflow = '';

function acquireScrollLock() {
    if (scrollLocks++ === 0) {
        savedOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
    }
}

function releaseScrollLock() {
    if (scrollLocks > 0 && --scrollLocks === 0) document.body.style.overflow = savedOverflow;
}

var sheetCount = 0;

/** The `tedi:sheet-group` around the sheet, unless another sheet sits in between (upstream provides `null` to its content). */
function findGroup(root) {
    for (var el = root.parentElement; el; el = el.parentElement) {
        if (el._tediSheet) return null;
        if (el.hasAttribute('data-tedi-sheet-group')) return el._tediSheetGroup || null;
    }
    return null;
}

function closestInside(target, selector, panel) {
    var match = target.closest(selector);
    return match !== null && match !== panel && panel.contains(match);
}

function tabbables(container) {
    return Array.prototype.filter.call(container.querySelectorAll(TABBABLE_SELECTOR), function (el) {
        if (el.tabIndex < 0) return false;
        if (el.closest('[hidden], [inert]')) return false;
        var style = window.getComputedStyle(el);
        return style.display !== 'none' && style.visibility !== 'hidden';
    });
}

function hasModifierKey(event) {
    return event.altKey || event.shiftKey || event.ctrlKey || event.metaKey;
}

/**
 * CDK's `FocusTrap.focusInitialElement`: a focusable `cdkFocusInitial`
 * element, else the first tabbable element inside it, else (with no marked
 * element) the first tabbable element. `null` means the panel takes focus.
 */
function initialFocusTarget(panel) {
    var marked = panel.querySelector('[cdkFocusInitial], [cdkfocusinitial]');
    if (marked) {
        if (marked.matches(TABBABLE_SELECTOR + ', [tabindex]') && !marked.closest('[hidden], [inert]')) return marked;
        return tabbables(marked)[0] || null;
    }
    return tabbables(panel)[0] || null;
}

export function sheet(config) {
    var cfg = config || {};
    // Handed over by `register()`: an `x-ref` is filed under the nearest
    // `x-data`, so the root cannot see it through a scope nested around the
    // content (the Content navigation story has one).
    var panelElement = null;
    // The surrounding `tedi:sheet-group`'s API, or null; and this sheet's key in it.
    var group = null;
    var key = 'tedi-sheet-' + (++sheetCount);
    var rootElement = null;

    return {
        open: !!cfg.open,
        collapsed: !!cfg.collapsed,
        // 'closed' | 'initial' | 'open' | 'close'.
        status: cfg.open ? 'open' : 'closed',
        active: !!cfg.open,
        content: {},
        snapIndex: null,
        dragOffset: 0,
        dragging: false,
        // From the press, not the drag threshold: the panel holds the pointer
        // from then on, so its cursor (`--grabbing`) is the one shown.
        grabbing: false,
        _onClickOutside: null,
        _onPointerDown: null,
        _pressStartedInside: false,
        _onCloseClick: null,
        _onKeydown: null,
        _onBlur: null,
        _drag: null,
        _previouslyFocused: null,
        _scrollLocked: false,
        _timer: null,
        _offMorph: null,
        // The presentation last applied: 'show', 'suspend' or 'hide' (null: not yet).
        _applied: cfg.open ? null : 'hide',
        // Whether the focus trap is on (upstream's `focusTrap.enabled`).
        _trapEnabled: false,
        _effects: null,

        /** The collapse toggle's open state — the inverse of `collapsed`. */
        get expanded() {
            return !this.collapsed;
        },
        set expanded(value) {
            this.collapsed = !value;
        },

        /** Upstream's `presented()`: open, and the active sheet of its group. */
        get presented() {
            return this.open && (!group || group.state.active === key);
        },

        /** Upstream's `navigation()`: { position, total } while two or more sheets of the group are open. */
        get navigation() {
            if (!group) return null;
            var sheets = group.state.sheets;
            if (sheets.length < 2) return null;
            var index = sheets.indexOf(key);
            return index < 0 ? null : { position: index + 1, total: sheets.length };
        },

        get dockedInGroup() {
            return !!group && this.collapsed;
        },

        get trapFocusActive() {
            return this.content.trapFocus !== false && !this.dockedInGroup;
        },

        get lockScrollActive() {
            return this.content.lockScroll !== false && !this.dockedInGroup;
        },

        /** What upstream's presentation effect would do: show, suspend or hide. */
        get _mode() {
            if (this.presented) return 'show';
            return this.open ? 'suspend' : 'hide';
        },

        /** The scroll lock and focus trap a presented grouped sheet should have now. */
        get _groupTrapKey() {
            if (!group || !this.presented) return '';
            return (this.lockScrollActive ? 'L' : '-') + (this.trapFocusActive ? 'T' : '-');
        },

        init: function () {
            var self = this;
            var root = this.$el;
            rootElement = root;

            group = findGroup(root);
            root._tediSheet = {
                key: key,
                containsTrigger: function (target) {
                    var trigger = self.$refs.trigger;
                    return !!trigger && trigger.contains(target);
                },
                isOpen: function () {
                    return self.open;
                },
            };
            if (group) {
                group.register(root._tediSheet);
                if (this.open) group.setOpen(key, true, {});
            }

            this.$watch('open', function (value) {
                self._openChanged(value);
            });

            // Another sheet of the group opened, moved or closed. An effect,
            // not a $watch: a watcher compares with the value it last saw,
            // which can already be the final one while the presentation
            // applied in between differs. _present() itself is idempotent.
            var Alpine = window.Alpine;
            this._effects = [
                Alpine.effect(function () {
                    void self._mode;
                    queueMicrotask(function () { self._present(false); });
                }),
                // Docking a grouped sheet releases the scroll lock and the
                // focus trap; expanding it takes them back, and pulls focus in.
                Alpine.effect(function () {
                    var key = self._groupTrapKey;
                    if (!key) return;
                    self.$nextTick(function () {
                        if (self._groupTrapKey !== key) return;
                        self._setScrollLock(self.lockScrollActive);
                        var panel = self._panelElement();
                        var enable = self.trapFocusActive && !self._trapEnabled && self.status === 'open';
                        self._trapEnabled = self.trapFocusActive;
                        if (enable && panel && !panel.contains(document.activeElement)) self._focusPanel(panel);
                    });
                }),
            ];

            this.$watch('collapsed', function () {
                self.resetDrag();
            });

            this._onClickOutside = function (event) {
                self._outsideClick(event);
            };
            // CDK skips a click whose press began inside the overlay, e.g. a
            // text selection that is released over the page.
            this._onPointerDown = function (event) {
                var panel = self._panelElement();
                var overlay = panel ? panel.parentElement : null;
                self._pressStartedInside = !!(overlay && event.target instanceof Node && overlay.contains(event.target));
            };
            this._onCloseClick = function (event) {
                // The innermost sheet handles it; an outer one sees it bubble on.
                if (event.__tediSheetClose) return;
                var target = event.target;
                var marked = target && target.closest ? target.closest('[data-tedi-sheet-close]') : null;
                if (!marked || !root.contains(marked)) return;
                event.__tediSheetClose = true;
                self.close();
            };
            this._onKeydown = function (event) {
                // While collapsed, Escape closes the sheet only from inside it,
                // so Escape on the page leaves it open.
                var panel = self._panelElement();
                var fromInside = !!panel && event.target instanceof Node && panel.contains(event.target);
                if (event.key === 'Escape' && !hasModifierKey(event) && self.presented && cfg.closeOnEscape !== false && (!self.collapsed || fromInside)) {
                    event.preventDefault();
                    self.close();
                }
            };
            this._onBlur = function () {
                self.resetDrag();
            };

            // Capture, as CDK's outside-click listener: a handler that stops
            // propagation on the page does not keep the sheet open.
            document.addEventListener('pointerdown', this._onPointerDown, true);
            document.addEventListener('click', this._onClickOutside, true);
            root.addEventListener('click', this._onCloseClick);
            document.addEventListener('keydown', this._onKeydown);
            window.addEventListener('blur', this._onBlur);

            this.$nextTick(function () {
                self._syncTrigger();
                self._present(true);
            });

            // The trigger is the consumer's element, so its ARIA cannot be
            // server-rendered, and Livewire's morph strips attributes the
            // server HTML lacks. Re-apply once morph has patched that element
            // (not an ancestor: its children are patched after the hook).
            var livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                var off = livewire.hook('morph.updated', function (payload) {
                    if (payload && payload.el && payload.el === self._triggerElement()) {
                        self._syncTrigger();
                    }
                });
                this._offMorph = typeof off === 'function' ? off : null;
            }
        },

        destroy: function () {
            if (this._effects) this._effects.forEach(function (effect) { window.Alpine.release(effect); });
            this._effects = null;
            if (this._offMorph) this._offMorph();
            this._offMorph = null;
            clearTimeout(this._timer);
            if (group) {
                group.setOpen(key, false, {});
                group.unregister(rootElement._tediSheet);
            }
            delete rootElement._tediSheet;
            document.removeEventListener('pointerdown', this._onPointerDown, true);
            document.removeEventListener('click', this._onClickOutside, true);
            this.$el.removeEventListener('click', this._onCloseClick);
            document.removeEventListener('keydown', this._onKeydown);
            window.removeEventListener('blur', this._onBlur);
            this.resetDrag();
            this._setScrollLock(false);
        },

        /** Called by `tedi:sheet-content` with its own options and its panel. */
        register: function (contentConfig, panel) {
            if (panel) panelElement = panel;
            this.content = contentConfig || {};
            if (this.content.defaultSnapPoint !== null && this.content.defaultSnapPoint !== undefined) {
                this.snapIndex = this.content.defaultSnapPoint;
            }
        },

        /** Upstream's `close()`. */
        close: function () { this.hide(); },
        /** Upstream's `toggle()`. */
        toggle: function () { this.open = !this.open; },
        show: function () { this.open = true; },
        hide: function () { this.open = false; },

        /**
         * `tediSheetTrigger`'s click (upstream's `activateFromTrigger()`): a
         * grouped sheet that is open behind another one is brought to the
         * front; otherwise the trigger toggles, or with `toggle` off only opens.
         */
        activateFromTrigger: function (toggle) {
            if (group && this.open && !this.presented) {
                group.activate(key);
            } else if (toggle !== false || !this.open) {
                this.toggle();
            }
        },

        /** The header's arrows: the previous or next open sheet of the group, wrapping. */
        move: function (direction) {
            if (group) group.move(direction);
        },

        _panelElement: function () {
            return panelElement || (this.$refs && this.$refs.panel) || null;
        },

        // -- trigger ----------------------------------------------------------

        _triggerElement: function () {
            var ref = this.$refs.trigger;
            if (!ref) return null;
            // `tedi:sheet-trigger` is a wrapper: the element the directive
            // would sit on is its child. Anything else holding the ref is the
            // trigger itself.
            return ref.hasAttribute('data-tedi-sheet-trigger') ? (ref.firstElementChild || ref) : ref;
        },

        _syncTrigger: function () {
            var trigger = this._triggerElement();
            var panel = this._panelElement();
            if (!trigger) return;

            trigger.setAttribute('aria-haspopup', 'dialog');
            trigger.setAttribute('aria-expanded', this.presented ? 'true' : 'false');

            if (this.presented && panel && panel.id) {
                trigger.setAttribute('aria-controls', panel.id);
            } else {
                trigger.removeAttribute('aria-controls');
            }
        },

        // -- open / close -----------------------------------------------------

        _openChanged: function (open) {
            if (group) {
                var panel = this._panelElement();
                var focused = document.activeElement;
                var focusInside = !focused || focused === document.body || !!(panel && panel.contains(focused));
                group.setOpen(key, open, {
                    opener: focused instanceof HTMLElement ? focused : null,
                    focusInside: focusInside,
                });
            }
            this._present(false);
        },

        /** Upstream's presentation effect: show, suspend or hide, once per change. */
        _present: function (onMount) {
            var mode = this._mode;
            if (mode === this._applied) return;
            this._applied = mode;

            if (mode === 'show') {
                if (onMount) this._activate(true);
                else this._onOpen();
            } else if (mode === 'suspend') {
                this._suspend();
            } else {
                this._onClose();
            }
            this.resetDrag();
        },

        _onOpen: function () {
            this._activate(false);
        },

        _activate: function (onMount) {
            var self = this;

            clearTimeout(this._timer);
            var active = document.activeElement;
            this._previouslyFocused = active instanceof HTMLElement && active !== document.body ? active : null;
            this.active = true;
            if (!onMount) {
                // Switched to from another grouped sheet, or reopened while
                // still closing, it shows from where it is instead of sliding
                // in from the bottom.
                this.status = (group && group.state.switching) || this.status === 'close' ? 'open' : 'initial';
            }
            this._syncTrigger();

            this._setScrollLock(this.lockScrollActive);

            this.$nextTick(function () {
                var panel = self._panelElement();
                if (!panel || !self.presented) return;

                // A sheet open on page load does not take focus, as upstream's
                // first render does not. Arrowing to a sheet keeps focus on
                // the same arrow; a sheet that takes over after the active one
                // closed from outside leaves focus where it is.
                var direction = group ? group.state.direction : null;
                var arrow = direction ? panel.querySelector('[data-sheet-navigation="' + direction + '"]') : null;
                if (arrow) {
                    arrow.focus({ preventScroll: true });
                } else if (!onMount && !(group && group.state.keepFocus)) {
                    self._focusPanel(panel);
                }

                self._trapEnabled = self.trapFocusActive;

                // Lay the panel out at its closed position first, so the
                // slide-in transition runs.
                void panel.offsetHeight;
                self.status = 'open';
            });
        },

        _onClose: function () {
            var self = this;

            if (this.status === 'closed') {
                this._syncTrigger();
                return;
            }

            // Another grouped sheet takes over at once. The last one slides
            // out like a single sheet.
            var switching = !!group && group.anyOpen(key);

            this.resetDrag();
            this.status = switching ? 'closed' : 'close';
            this._syncTrigger();
            this._setScrollLock(false);
            this._trapEnabled = false;

            if (this.content.returnFocus !== false && !(group && group.anyOpen(null))) this._restoreFocus();

            if (switching) {
                this.active = false;
                return;
            }

            this._timer = setTimeout(function () {
                if (self._applied === 'hide') {
                    self.active = false;
                    self.status = 'closed';
                }
            }, CLOSE_DURATION);
        },

        /** Open, but another sheet of the group is presented. */
        _suspend: function () {
            clearTimeout(this._timer);
            this.active = false;
            this.status = 'closed';
            this._setScrollLock(false);
            this._trapEnabled = false;
            this._syncTrigger();
        },

        _focusPanel: function (panel) {
            (initialFocusTarget(panel) || panel).focus({ preventScroll: true });
        },

        /** Only while focus is still in the sheet (or lost), so closing a docked sheet doesn't pull focus back from the page. */
        _restoreFocus: function () {
            var panel = this._panelElement();
            var active = document.activeElement;

            if (active && active !== document.body && !(panel && panel.contains(active))) return;

            var trigger = this._triggerElement();
            var target = group ? (trigger || group.opener()) : (this._previouslyFocused || trigger);
            if (target && target.focus) target.focus({ preventScroll: true });
        },

        _setScrollLock: function (lock) {
            if (lock === this._scrollLocked) return;
            this._scrollLocked = lock;
            if (lock) acquireScrollLock();
            else releaseScrollLock();
        },

        /** A click on the backdrop itself. */
        onOverlayClick: function (event) {
            if (event.target === event.currentTarget && cfg.closeOnBackdropClick !== false && !this.dockedInGroup) this.close();
        },

        /** Without a backdrop the page receives the clicks, so they arrive here as outside the sheet. */
        _outsideClick: function (event) {
            var startedInside = this._pressStartedInside;
            this._pressStartedInside = false;
            if (!this.presented || this.dockedInGroup || cfg.closeOnBackdropClick === false || startedInside) return;

            var panel = this._panelElement();
            var overlay = panel ? panel.parentElement : null;
            var target = event.target;

            if (!(target instanceof Node)) return;
            if (overlay && overlay.contains(target)) return;
            // In a group, another sheet's trigger switches sheets instead of closing this one.
            if (group ? group.isTrigger(target) : rootElement._tediSheet.containsTrigger(target)) return;
            if (target instanceof Element && target.closest(OTHER_OVERLAY_SELECTOR)) return;

            this.close();
        },

        /** Tab cycling inside the panel — the CDK focus trap. */
        onPanelKeydown: function (event) {
            if (event.key !== 'Tab' || !this.presented || !this._trapEnabled) return;

            var panel = this._panelElement();
            var items = tabbables(panel);

            if (items.length === 0) {
                event.preventDefault();
                panel.focus({ preventScroll: true });
                return;
            }

            var first = items[0];
            var last = items[items.length - 1];

            if (event.shiftKey && (document.activeElement === first || document.activeElement === panel)) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },

        /** `tedi:sheet-header`'s layout, re-run whenever the group's navigation or the collapsed state changes. */
        headerLayout: function (header) {
            layoutHeader(header, this.navigation, this.collapsed);
        },

        // -- snap points and drag ---------------------------------------------

        _snaps: function () {
            var points = this.content.snapPoints;
            return points ? points.slice().sort(function (a, b) { return a - b; }) : [];
        },

        _hasSnaps: function () {
            return this._snaps().length > 0 && !this.collapsed;
        },

        _currentSnap: function () {
            var snaps = this._snaps();
            var maxSnap = snaps.length ? snaps[snaps.length - 1] : 1;
            var index = this.snapIndex === null ? snaps.length - 1 : this.snapIndex;
            var snap = snaps[Math.max(0, Math.min(index, snaps.length - 1))];
            return snap === undefined ? maxSnap : snap;
        },

        _snapHeightPx: function (snap) {
            return snap * window.innerHeight;
        },

        /** The panel's dynamic inline style. Every key is always present so a
         *  value that no longer applies is cleared rather than left behind. */
        get panelStyle() {
            var c = this.content;
            var style = { 'height': '', 'max-height': '', 'min-height': '', '--tedi-sheet-drag-offset': '', 'transition': '' };
            var snaps = this._snaps();
            var hasSnaps = this._hasSnaps();

            if (c.minHeight && !this.collapsed) style['min-height'] = c.minHeight;
            if (c.maxHeight && !hasSnaps) style['max-height'] = c.maxHeight;

            if (hasSnaps) {
                var maxSnap = snaps[snaps.length - 1];
                var currentSnap = this._currentSnap();
                style['max-height'] = (maxSnap * 100) + 'dvh';

                if (this.dragging) {
                    var height = Math.min(
                        maxSnap * window.innerHeight,
                        Math.max(0, this._snapHeightPx(currentSnap) - this.dragOffset)
                    );
                    style['height'] = height + 'px';
                    style['transition'] = 'none';
                } else {
                    style['height'] = (currentSnap * 100) + 'dvh';
                }
            } else if (this.dragOffset > 0) {
                style['--tedi-sheet-drag-offset'] = this.dragOffset + 'px';
                style['transition'] = 'none';
            }

            return style;
        },

        resetDrag: function () {
            var drag = this._drag;
            if (!drag) return;
            this._drag = null;
            this.grabbing = false;
            this.dragging = false;
            this.dragOffset = 0;
            if (drag.target.hasPointerCapture && drag.target.hasPointerCapture(drag.pointerId)) {
                drag.target.releasePointerCapture(drag.pointerId);
            }
        },

        dragStart: function (event) {
            if (!this.presented || this.content.showHandle === false || event.button !== 0 || event.ctrlKey || this._drag !== null) return;

            var target = event.target;
            var currentTarget = event.currentTarget;
            if (!(target instanceof Element) || !closestInside(target, DRAG_ZONE_SELECTOR, currentTarget)) return;
            if (closestInside(target, NO_DRAG_SELECTOR, currentTarget)) return;

            this._drag = {
                pointerId: event.pointerId,
                startX: event.clientX,
                startY: event.clientY,
                target: currentTarget,
                started: false,
            };
            this.grabbing = true;
            // Captured from the press (React 21, #1051), so a quick flick that
            // leaves the small collapsed header still reaches the panel.
            try {
                currentTarget.setPointerCapture(event.pointerId);
            } catch (e) {
                // A pointer that is no longer active cannot be captured.
            }
        },

        // A native drag, e.g. of selected text, sends `pointercancel`, which
        // would end the sheet drag.
        nativeDragStart: function (event) {
            if (this._drag) event.preventDefault();
        },

        dragMove: function (event) {
            var drag = this._drag;
            if (!drag || drag.pointerId !== event.pointerId) return;
            if (event.pointerType === 'mouse' && (event.buttons & 1) === 0) {
                this.resetDrag();
                return;
            }
            var delta = event.clientY - drag.startY;

            if (!drag.started) {
                var deltaX = event.clientX - drag.startX;
                if (Math.max(Math.abs(delta), Math.abs(deltaX)) < dragStartThreshold(event)) return;
                // A mostly horizontal swipe isn't a sheet drag.
                if (Math.abs(deltaX) > Math.abs(delta)) {
                    this.resetDrag();
                    return;
                }
                drag.started = true;
                this.dragging = true;
            }

            this.dragOffset = this._hasSnaps() ? delta : Math.max(0, delta);
        },

        dragEnd: function (event) {
            var self = this;
            var drag = this._drag;
            if (!drag || drag.pointerId !== event.pointerId) return;
            var delta = event.clientY - drag.startY;
            this.resetDrag();
            if (!drag.started) return;

            if (this._hasSnaps()) {
                var snaps = this._snaps();
                var height = this._snapHeightPx(this._currentSnap()) - delta;

                if (height < this._snapHeightPx(snaps[0]) - DRAG_DISMISS_THRESHOLD) {
                    this.hide();
                } else {
                    var nearest = 0;
                    var best = Infinity;
                    snaps.forEach(function (snap, index) {
                        var distance = Math.abs(self._snapHeightPx(snap) - height);
                        if (distance < best) {
                            best = distance;
                            nearest = index;
                        }
                    });
                    this.snapIndex = nearest;
                    // Upstream's `snapPointChange` output.
                    var panel = this._panelElement();
                    if (panel) {
                        panel.dispatchEvent(new CustomEvent('tedi-sheet:snap-point-change', { detail: { snapPoint: snaps[nearest] }, bubbles: true }));
                    }
                }
            } else if (this.collapsed && delta < -DRAG_EXPAND_THRESHOLD) {
                this.collapsed = false;
            } else if (delta > DRAG_DISMISS_THRESHOLD) {
                this.hide();
            }
        },

        dragCancel: function (event) {
            if (this._drag && this._drag.pointerId === event.pointerId) this.resetDrag();
        },
    };
}

/**
 * `tediSheetGroup` — port of angular/tedi/components/overlay/sheet/sheet-group.directive.ts.
 *
 * Holds the group's state — the open sheets in opening order, the active
 * one, the arrow direction last used, whether the change switches between
 * sheets and whether focus should stay where it is — and hands the sheets
 * inside an API on its element (`_tediSheetGroup`), which `tediSheet` finds
 * on init. The state is reactive, so each sheet's `presented` / `navigation`
 * follow it. The opener (the element focused when the first sheet opened) is
 * kept off the reactive state.
 */
export function sheetGroup() {
    return {
        init: function () {
            var root = this.$el;
            var state = window.Alpine.reactive({
                sheets: [],
                active: null,
                direction: null,
                switching: false,
                keepFocus: false,
            });
            var opener = null;
            var members = [];

            root._tediSheetGroup = {
                state: state,

                opener: function () {
                    return opener;
                },

                register: function (member) {
                    if (members.indexOf(member) < 0) members.push(member);
                },

                unregister: function (member) {
                    members = members.filter(function (item) { return item !== member; });
                },

                /** Whether the target is inside the trigger of any sheet in the group, open or not. */
                isTrigger: function (target) {
                    return members.some(function (member) { return member.containsTrigger(target); });
                },

                /** Whether a sheet of the group other than `exceptKey` is open. */
                anyOpen: function (exceptKey) {
                    return members.some(function (member) { return member.key !== exceptKey && member.isOpen(); });
                },

                setOpen: function (key, open, options) {
                    var opts = options || {};
                    var index = state.sheets.indexOf(key);

                    if (open) {
                        if (index >= 0) return;
                        if (!state.sheets.length) opener = opts.opener || null;
                        state.switching = state.sheets.length > 0;
                        state.direction = null;
                        state.keepFocus = false;
                        state.sheets = state.sheets.concat([key]);
                        state.active = key;
                        return;
                    }

                    if (index < 0) return;
                    var sheets = state.sheets.filter(function (item) { return item !== key; });
                    if (state.active !== key) {
                        state.sheets = sheets;
                        return;
                    }
                    state.direction = null;
                    state.switching = sheets.length > 0;
                    state.keepFocus = sheets.length > 0 && opts.focusInside === false;
                    state.sheets = sheets;
                    state.active = sheets.length ? sheets[Math.min(index, sheets.length - 1)] : null;
                },

                activate: function (key) {
                    if (state.sheets.indexOf(key) < 0) return;
                    state.direction = null;
                    state.switching = true;
                    state.keepFocus = false;
                    state.active = key;
                },

                move: function (direction) {
                    var sheets = state.sheets;
                    if (!state.active || sheets.length < 2) return;
                    var offset = direction === 'previous' ? -1 : 1;
                    var index = (sheets.indexOf(state.active) + offset + sheets.length) % sheets.length;
                    state.direction = direction;
                    state.switching = true;
                    state.keepFocus = false;
                    state.active = sheets[index];
                },
            };
        },

        destroy: function () {
            delete this.$el._tediSheetGroup;
        },
    };
}

/**
 * The layout of `tedi:sheet-header` (upstream's sheet-header.component.html),
 * which depends on the group: with two or more sheets open the header gains a
 * navigation row (previous, position, next) above the title (`--multiple`);
 * docked in a group (collapsed, without custom content) it is one row laid
 * out by `titlePosition` — `start` puts the actions and arrows after the
 * title, `center` puts the arrows on the outer edges and the position under
 * the title. The server renders the plain layout; this moves the same nodes
 * — the end slot, the action group, the close button (only kept while docked
 * with `docked-close-button`) — into place, so projected content is never
 * duplicated, and stamps the arrows and the position from the header's
 * `<template>`. Focus inside a moved node is restored after the move.
 */
function layoutHeader(header, navigation, collapsed) {
    var parts = header._tediSheetHeader || (header._tediSheetHeader = headerParts(header));
    var docked = !!navigation && collapsed && !parts.custom;
    var mode = docked ? (parts.options.titlePosition === 'center' ? 'docked-center' : 'docked-start') : (navigation ? 'multiple' : 'plain');

    if (navigation) {
        parts.count.textContent = navigation.position + ' / ' + navigation.total;
        parts.label.textContent = parts.options.positionLabel
            .split('__CURRENT__').join(String(navigation.position))
            .split('__TOTAL__').join(String(navigation.total));
    }
    parts.count.classList.toggle('text-small', !docked);
    parts.count.classList.toggle('text-extra-small', docked);

    if (mode === parts.mode) return;
    parts.mode = mode;

    var focused = document.activeElement;
    var classes = header.classList;
    classes.toggle('tedi-sheet-header--center', parts.options.titlePosition === 'center' && !docked);
    classes.toggle('tedi-sheet-header--multiple', !!navigation && !docked);
    classes.toggle('tedi-sheet-header--docked', docked);
    classes.toggle('tedi-sheet-header--docked-center', mode === 'docked-center');

    var children = [];

    if (parts.custom) {
        if (navigation) children.push(fill(parts.navigation, [parts.previous, parts.position, parts.next]));
        children.push(parts.custom);
    } else {
        var actions = parts.actionNodes.slice();
        if (parts.close && (!docked || parts.options.dockedCloseButton)) actions.push(parts.close);
        fill(parts.actions, docked ? actions : (parts.end ? [parts.end] : []).concat(actions));

        var layout = parts.layoutNodes.slice();
        layout.push(docked ? fill(parts.endColumn, parts.end ? [parts.end] : []) : parts.actions);
        fill(parts.layout, layout);

        if (mode === 'plain') {
            children.push(fill(parts.center, [parts.layout]));
        } else if (mode === 'multiple') {
            children.push(fill(parts.navigation, [parts.previous, parts.position, parts.next]));
            children.push(fill(parts.center, [parts.layout]));
        } else if (mode === 'docked-start') {
            children.push(fill(parts.center, [parts.layout]));
            children.push(parts.actions);
            children.push(fill(parts.navigationGroup, [parts.previous, parts.position, parts.next]));
        } else {
            children.push(fill(parts.startEdge, [parts.previous]));
            children.push(fill(parts.center, [parts.layout, parts.position]));
            children.push(fill(parts.endEdge, [parts.actions, parts.next]));
        }
    }

    fill(header, [parts.template].concat(children));

    if (focused && focused !== document.activeElement && header.contains(focused)) {
        focused.focus({ preventScroll: true });
    }
}

/** Replace the element's children with `nodes`, moving rather than re-creating them. */
function fill(element, nodes) {
    var current = Array.prototype.slice.call(element.childNodes);
    var same = current.length === nodes.length && nodes.every(function (node, index) { return current[index] === node; });
    if (same) return element;
    current.forEach(function (node) {
        if (nodes.indexOf(node) < 0) element.removeChild(node);
    });
    nodes.forEach(function (node) {
        element.appendChild(node);
    });
    return element;
}

/** Elements and non-blank text: whitespace would keep a docked column from matching `:empty`. */
function contentNodes(element, except) {
    return Array.prototype.filter.call(element.childNodes, function (node) {
        if (except.indexOf(node) >= 0) return false;
        return node.nodeType === 1 || (node.nodeType === 3 && node.textContent.trim() !== '');
    });
}

function headerParts(header) {
    var template = header.querySelector(':scope > template[data-tedi-sheet-header-navigation]');
    var stamped = document.importNode(template.content, true);
    var div = function (className) {
        var el = document.createElement('div');
        el.className = className;
        return el;
    };
    var center = header.querySelector(':scope > .tedi-sheet-header__center');
    var layout = center ? center.querySelector(':scope > .tedi-sheet-header__layout') : null;
    var actions = layout ? layout.querySelector(':scope > .tedi-sheet-header__actions') : null;
    var end = actions ? actions.querySelector(':scope > [data-tedi-sheet-header-end]') : null;
    var close = actions ? actions.querySelector(':scope > [data-tedi-sheet-header-close]') : null;
    var position = stamped.querySelector('.tedi-sheet-header__position');

    return {
        mode: 'plain',
        options: JSON.parse(header.getAttribute('data-tedi-sheet-header') || '{}'),
        template: template,
        custom: header.querySelector(':scope > [tedi-sheet-header-content]'),
        center: center,
        layout: layout,
        // The start column and the title, which never move out of the layout.
        layoutNodes: layout ? contentNodes(layout, [actions]) : [],
        actions: actions,
        actionNodes: actions ? contentNodes(actions, [end, close]) : [],
        end: end,
        close: close,
        endColumn: div('tedi-sheet-header__end'),
        navigation: div('tedi-sheet-header__navigation'),
        navigationGroup: div('tedi-sheet-header__navigation-group'),
        startEdge: div('tedi-sheet-header__edge'),
        endEdge: div('tedi-sheet-header__edge'),
        previous: stamped.querySelector('[data-sheet-navigation="previous"]'),
        next: stamped.querySelector('[data-sheet-navigation="next"]'),
        position: position,
        count: position.querySelector('[aria-hidden="true"]'),
        label: position.querySelector('.sr-only'),
    };
}
