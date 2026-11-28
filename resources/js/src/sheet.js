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
 * - the drag gestures — start / expand / dismiss thresholds, the no-drag
 *   selector, and the snap-point maths — line for line, and `snapPointChange`
 *   as a bubbling `tedi-sheet:snap-point-change` event on the panel.
 *
 * Not ported: the CDK overlay and its re-parenting into the overlay container
 * (the panel stays where it is written — see CONVENTIONS.md §11) and the CDK
 * focus trap's sentinel anchors; the Tab cycling stands in for them.
 */

var DRAG_DISMISS_THRESHOLD = 120;
var DRAG_EXPAND_THRESHOLD = 40;
// A press only becomes a drag after moving this far, so a tap on the header stays a tap.
var DRAG_START_THRESHOLD_TOUCH = 10;
var DRAG_START_THRESHOLD_MOUSE = 2;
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
        _previousOverflow: '',
        _scrollLocked: false,
        _timer: null,
        _offMorph: null,

        /** The collapse toggle's open state — the inverse of `collapsed`. */
        get expanded() {
            return !this.collapsed;
        },
        set expanded(value) {
            this.collapsed = !value;
        },

        init: function () {
            var self = this;
            var root = this.$el;

            this.$watch('open', function (value) {
                if (value) {
                    self._onOpen();
                } else {
                    self._onClose();
                }
            });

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
                if (event.key === 'Escape' && !hasModifierKey(event) && self.open && cfg.closeOnEscape !== false) {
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
                if (self.open) self._activate(true);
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
            if (this._offMorph) this._offMorph();
            this._offMorph = null;
            clearTimeout(this._timer);
            document.removeEventListener('pointerdown', this._onPointerDown, true);
            document.removeEventListener('click', this._onClickOutside, true);
            this.$el.removeEventListener('click', this._onCloseClick);
            document.removeEventListener('keydown', this._onKeydown);
            window.removeEventListener('blur', this._onBlur);
            this.resetDrag();
            this._unlockScroll();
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
            trigger.setAttribute('aria-expanded', this.open ? 'true' : 'false');

            if (this.open && panel && panel.id) {
                trigger.setAttribute('aria-controls', panel.id);
            } else {
                trigger.removeAttribute('aria-controls');
            }
        },

        // -- open / close -----------------------------------------------------

        _onOpen: function () {
            this._activate(false);
        },

        _activate: function (onMount) {
            var self = this;

            clearTimeout(this._timer);
            var active = document.activeElement;
            this._previouslyFocused = active instanceof HTMLElement && active !== document.body ? active : null;
            this.active = true;
            if (!onMount) this.status = 'initial';
            this._syncTrigger();

            if (this.content.lockScroll !== false) this._lockScroll();

            this.$nextTick(function () {
                var panel = self._panelElement();
                if (!panel || !self.open) return;

                // A sheet open on page load does not take focus, as upstream's
                // first render does not.
                if (!onMount) {
                    (initialFocusTarget(panel) || panel).focus({ preventScroll: true });
                }

                // Lay the panel out at its closed position first, so the
                // slide-in transition runs.
                void panel.offsetHeight;
                self.status = 'open';
            });
        },

        _onClose: function () {
            var self = this;

            this.resetDrag();
            this.status = 'close';
            this._syncTrigger();
            this._unlockScroll();

            if (this.content.returnFocus !== false) this._restoreFocus();

            this._timer = setTimeout(function () {
                if (!self.open) {
                    self.active = false;
                    self.status = 'closed';
                }
            }, CLOSE_DURATION);
        },

        /** Only while focus is still in the sheet (or lost), so closing a docked sheet doesn't pull focus back from the page. */
        _restoreFocus: function () {
            var panel = this._panelElement();
            var active = document.activeElement;

            if (active && active !== document.body && !(panel && panel.contains(active))) return;

            var target = this._previouslyFocused || this._triggerElement();
            if (target && target.focus) target.focus({ preventScroll: true });
        },

        _lockScroll: function () {
            if (this._scrollLocked) return;
            this._scrollLocked = true;
            this._previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
        },

        _unlockScroll: function () {
            if (!this._scrollLocked) return;
            this._scrollLocked = false;
            document.body.style.overflow = this._previousOverflow;
        },

        /** A click on the backdrop itself. */
        onOverlayClick: function (event) {
            if (event.target === event.currentTarget && cfg.closeOnBackdropClick !== false) this.close();
        },

        /** Without a backdrop the page receives the clicks, so they arrive here as outside the sheet. */
        _outsideClick: function (event) {
            var startedInside = this._pressStartedInside;
            this._pressStartedInside = false;
            if (!this.open || cfg.closeOnBackdropClick === false || startedInside) return;

            var panel = this._panelElement();
            var overlay = panel ? panel.parentElement : null;
            var trigger = this.$refs.trigger;
            var target = event.target;

            if (!(target instanceof Node)) return;
            if (overlay && overlay.contains(target)) return;
            if (trigger && trigger.contains(target)) return;
            if (target instanceof Element && target.closest(OTHER_OVERLAY_SELECTOR)) return;

            this.close();
        },

        /** Tab cycling inside the panel — the CDK focus trap. */
        onPanelKeydown: function (event) {
            if (event.key !== 'Tab' || !this.open || this.content.trapFocus === false) return;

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
            var style = { 'height': '', 'max-height': '', 'min-height': '', 'transform': '', 'transition': '' };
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
                style['transform'] = 'translateY(' + this.dragOffset + 'px)';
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
            if (!this.open || this.content.showHandle === false || event.button !== 0 || event.ctrlKey || this._drag !== null) return;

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
                var threshold = event.pointerType === 'touch' ? DRAG_START_THRESHOLD_TOUCH : DRAG_START_THRESHOLD_MOUSE;
                if (Math.max(Math.abs(delta), Math.abs(deltaX)) < threshold) return;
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
