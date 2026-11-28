/**
 * tediInlineEdit — enter, commit and cancel an inline edit.
 *
 * Port of angular/src/tedi/components/form/inline-edit/inline-edit.component.ts
 * (Angular 10.0.0), with two additions from React 21.0.0's inline-edit.tsx.
 * The editor is server-rendered inside `.tedi-inline-edit__editor` and
 * `x-show`n (inline-edit.blade.php), so this file only moves state and focus:
 *
 * - startEditing(): from the trigger's click. Ignored while the trigger is
 *   `disabled` (read live, so a Livewire morph that disables it wins), with no
 *   editor (read-only, or no `control` slot), or while already editing.
 *   Snapshots the editor's control values, listens for focus leaving, fires
 *   `tedi-inline-edit:edit-start`, and focuses the editor's first focusable
 *   element once it is shown. An editor that starts open (`editing`) does not
 *   take focus, as upstream.
 * - Enter commits (`closeOnEnter`), except with Shift held, in a textarea,
 *   in a combobox or listbox, or on a button or link. Escape cancels
 *   (`closeOnEscape`); React's rule that an Escape on an open menu
 *   (`[aria-expanded="true"]`) only closes the menu is added. A key a
 *   control already handled (`defaultPrevented`) or an IME composition is
 *   left alone.
 * - Focus leaving the editor commits (`closeOnBlur`); the hidden trigger's
 *   own blur never does. Focus is still inside
 *   while it is in the row or in an element the row's controls name in
 *   `aria-controls` / `aria-owns`; those are remembered until exit, so a
 *   control that clears its `aria-controls` when its panel closes still
 *   counts. The swap from trigger to editor never commits.
 * - Exit: on cancel with `revertOnCancel` (port addition, React's draft
 *   semantics) the controls get their values on entry back, with `input` and
 *   `change` fired for each one that changed, so `wire:model` / `x-model`
 *   follow. Then the focused control is blurred (which flushes
 *   `wire:model.live.blur`), the editor hides, `tedi-inline-edit:edit-commit` or
 *   `tedi-inline-edit:edit-cancel` fires on the root, and the trigger takes
 *   focus once it is shown, for a keyboard exit.
 * - `syncDisplay` (port addition): on commit, the first control's value (a
 *   select's selected option labels) is written into the read view and the
 *   trigger's label, for pages without a server round-trip. A later Livewire
 *   render replaces it with the server's `display-value`.
 * - Feedback text is linked to the editor's first control through
 *   `aria-describedby` (upstream's `setDescribedBy`, React's selector), and
 *   an invalid row sets `aria-invalid="true"` on it (React). Both are
 *   client-set attributes, so they are re-applied after a Livewire morph
 *   (CONVENTIONS.md §11, "Client-set attributes survive a Livewire morph").
 *
 * `commitEdit()` and `cancelEdit()` are public for buttons inside the editor;
 * they restore focus to the trigger.
 *
 * Config keys: editing, closeOnEnter, closeOnEscape, closeOnBlur,
 * revertOnCancel, syncDisplay, label, placeholder, action (the translated
 * "Edit").
 */
import { getFocusableElements } from './dropdown.js';

const CONTROL_SELECTOR = 'fieldset, [role="radiogroup"], [role="combobox"], input, textarea, select';
const VALUE_SELECTOR = 'input, textarea, select';
const TEXT_INPUT_TYPES = ['', 'text', 'email', 'number', 'password', 'search', 'tel', 'url', 'date', 'time', 'datetime-local', 'month', 'week'];

const splitIds = (value) => (value || '').split(/\s+/).filter(Boolean);

function readValue(el) {
    if (el.tagName === 'SELECT') {
        return Array.from(el.options).map((option) => option.selected);
    }
    if (el.type === 'checkbox' || el.type === 'radio') {
        return el.checked;
    }
    if (el.type === 'file') {
        return null;
    }
    return el.value;
}

function writeValue(el, value) {
    if (value === null) return false;
    if (el.tagName === 'SELECT') {
        let changed = false;
        Array.from(el.options).forEach((option, i) => {
            if (option.selected !== !!value[i]) {
                option.selected = !!value[i];
                changed = true;
            }
        });
        return changed;
    }
    if (el.type === 'checkbox' || el.type === 'radio') {
        if (el.checked === value) return false;
        el.checked = value;
        return true;
    }
    if (el.value === value) return false;
    el.value = value;
    return true;
}

/**
 * Runs `callback` once `el()` is displayed. Alpine's `x-show` hides at once
 * but shows in a `setTimeout` from its effect (every show after the first),
 * so `$nextTick` alone is too early to focus the newly shown editor or
 * trigger. Polls a few times, then runs anyway (an element that never shows,
 * e.g. morphed away, simply does not take focus).
 */
function afterShow(component, el, callback, attempts = 10) {
    component.$nextTick(() => {
        const step = (left) => {
            const target = el();
            if (left <= 0 || !target || target.getClientRects().length > 0) {
                callback();
            } else {
                setTimeout(() => step(left - 1), 16);
            }
        };
        setTimeout(() => step(attempts));
    });
}

export function inlineEdit(config = {}) {
    return {
        editing: !!config.editing,

        _root: null,
        _leaving: false,
        _swapping: false,
        _owned: null,
        _snapshot: null,
        _offFocusOut: null,
        _offMorph: null,
        _morphQueued: false,

        init() {
            this._root = this.$el;
            this._owned = new Set();
            this._link();

            if (this.editing && this._editor()) {
                this._enter(false);
            } else {
                this.editing = false;
            }

            const livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                const off = livewire.hook('morph.updated', ({ el }) => {
                    if (!this._morphQueued && el && (el === this._root || this._root.contains(el))) {
                        this._morphQueued = true;
                        this.$nextTick(() => {
                            this._morphQueued = false;
                            this._afterMorph();
                        });
                    }
                });
                this._offMorph = typeof off === 'function' ? off : null;
            }
        },

        destroy() {
            this._unlistenFocusOut();
            this._offMorph?.();
            this._offMorph = null;
        },

        startEditing() {
            const trigger = this._trigger();
            if (this.editing || !this._editor() || !trigger || trigger.disabled) return;

            this.editing = true;
            this._enter(true);
        },

        commitEdit() {
            this._stop('commit', true);
        },

        cancelEdit() {
            this._stop('cancel', true);
        },

        handleKeydown(event) {
            if (!this.editing || event.defaultPrevented || event.isComposing) return;
            if (!this._editor()) return this._reset();

            if (event.key === 'Enter' && config.closeOnEnter) {
                if (event.shiftKey || this._enterBelongsToTarget(event.target)) return;
                event.preventDefault();
                this._stop('commit', true);
            } else if (event.key === 'Escape' && config.closeOnEscape) {
                const target = event.target;
                if (target instanceof Element && target.closest('[aria-expanded="true"]')) return;
                event.preventDefault();
                this._stop('cancel', true);
            }
        },

        _editor() {
            return this._root.querySelector(':scope > .tedi-inline-edit__editor');
        },

        _trigger() {
            return this._root.querySelector(':scope > .tedi-inline-edit__trigger');
        },

        _controls() {
            const editor = this._editor();
            return editor ? Array.from(editor.querySelectorAll(VALUE_SELECTOR)) : [];
        },

        _enter(focusControl) {
            this._swapping = true;
            this._snapshot = this._controls().map((el) => [el, readValue(el)]);
            this._listenFocusOut();
            this._link();
            this._root.dispatchEvent(new CustomEvent('tedi-inline-edit:edit-start', { bubbles: true }));

            afterShow(this, () => this._editor(), () => {
                if (focusControl && this.editing) {
                    const editor = this._editor();
                    if (editor) getFocusableElements(editor)[0]?.focus();
                }
                this._swapping = false;
            });
        },

        /** Enter already means something to a textarea, a combobox or a button. */
        _enterBelongsToTarget(target) {
            if (!(target instanceof HTMLElement)) return false;
            return (
                target.tagName === 'TEXTAREA' ||
                !!target.closest('[role="combobox"], [role="listbox"], button, a[href], [role="button"]')
            );
        },

        _handleFocusOut(event) {
            if (!this.editing || !config.closeOnBlur || this._swapping || this._leaving) return;
            if (!this._editor()) return this._reset();

            const from = event.target;
            if (!(from instanceof Element) || !this._keepsFocusInside(from)) return;
            // The trigger is hidden while editing, and Chrome blurs a hidden
            // focused element lazily, at its next rendering update, which can
            // land after the swap. Its blur is always the swap, never an exit.
            if (from === this._trigger()) return;

            const next = event.relatedTarget;
            if (next instanceof Element && this._keepsFocusInside(next)) return;

            this._stop('commit', false);
        },

        _listenFocusOut() {
            this._unlistenFocusOut();
            const handler = (event) => this._handleFocusOut(event);
            document.addEventListener('focusout', handler);
            this._offFocusOut = () => document.removeEventListener('focusout', handler);
        },

        _unlistenFocusOut() {
            this._offFocusOut?.();
            this._offFocusOut = null;
        },

        // Linked overlays are retained until exit so focus leaving one is
        // still recognised after the control has cleared its aria-controls.
        _keepsFocusInside(target) {
            const roots = [this._root, ...this._owned];

            roots.forEach((root) => {
                const controls = [root, ...root.querySelectorAll('[aria-controls], [aria-owns]')];
                controls.forEach((control) => {
                    ['aria-controls', 'aria-owns'].forEach((attribute) => {
                        splitIds(control.getAttribute(attribute)).forEach((id) => {
                            const element = document.getElementById(id);
                            if (element) this._owned.add(element);
                        });
                    });
                });
            });

            return this._root.contains(target) || [...this._owned].some((element) => element.contains(target));
        },

        _stop(reason, restoreFocus) {
            if (!this.editing || this._leaving) return;

            this._leaving = true;

            if (reason === 'cancel' && config.revertOnCancel) {
                this._revert();
            }

            const active = document.activeElement;
            if (active instanceof HTMLElement && this._keepsFocusInside(active)) {
                active.blur();
            }

            if (reason === 'commit' && config.syncDisplay) {
                this._syncDisplay();
            }

            this.editing = false;
            this._clear();

            this._root.dispatchEvent(
                new CustomEvent(reason === 'commit' ? 'tedi-inline-edit:edit-commit' : 'tedi-inline-edit:edit-cancel', {
                    bubbles: true,
                }),
            );

            this._leaving = false;

            if (restoreFocus) {
                afterShow(this, () => this._trigger(), () => this._trigger()?.focus());
            }
        },

        /** Programmatic exit (morphed to read-only): no event, no focus move. */
        _reset() {
            this.editing = false;
            this._clear();
        },

        _clear() {
            this._snapshot = null;
            this._unlistenFocusOut();
            this._owned.clear();
        },

        _revert() {
            (this._snapshot || []).forEach(([el, value]) => {
                if (!el.isConnected || !writeValue(el, value)) return;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            });
        },

        _syncDisplay() {
            const control = this._controls()[0];
            const trigger = this._trigger();
            const target = trigger?.querySelector('.tedi-inline-edit__value');
            if (!control || !target) return;

            let text;
            if (control.tagName === 'SELECT') {
                text = Array.from(control.selectedOptions).map((option) => option.textContent.trim()).join(', ');
            } else if (control.tagName === 'TEXTAREA' || TEXT_INPUT_TYPES.includes(control.getAttribute('type') || '')) {
                text = control.value;
            } else {
                return;
            }

            const hasValue = text.trim() !== '';
            const shown = hasValue ? text : config.placeholder || '';
            target.textContent = shown;
            target.classList.toggle('tedi-inline-edit__value--placeholder', !hasValue);

            const label = config.label || '';
            const spoken = shown.trim();
            const name = label && spoken ? `${label}: ${spoken}` : label || spoken;
            trigger.setAttribute('aria-label', [name, config.action].filter(Boolean).join(', '));
        },

        /**
         * Feedback text and the invalid state onto the editor's first control.
         * Both are read off the live DOM (the feedback wrapper's children, the
         * root's `--invalid` class), so a Livewire render that adds or drops
         * them is followed.
         */
        _link() {
            const control = this._editor()?.querySelector(CONTROL_SELECTOR);
            if (!control) return;

            const feedback = this._root.querySelector(':scope > div:not(.tedi-inline-edit__editor)');
            if (feedback?.id && feedback.children.length > 0) {
                const current = splitIds(control.getAttribute('aria-describedby'));
                if (!current.includes(feedback.id)) {
                    control.setAttribute('aria-describedby', [...current, feedback.id].join(' '));
                }
            }

            const invalid = this._root.classList.contains('tedi-inline-edit--invalid');
            if (invalid && !control.matches('fieldset') && control.getAttribute('aria-invalid') !== 'true') {
                control.setAttribute('aria-invalid', 'true');
            }
        },

        _afterMorph() {
            if (this.editing && !this._editor()) {
                this._reset();
                return;
            }
            this._link();
        },
    };
}
