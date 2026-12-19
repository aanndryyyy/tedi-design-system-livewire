// File upload — the client half of `tedi:file-upload`.
//
// Port of angular/src/tedi/components/form/file-upload/file-upload.component.ts
// and upload-results.ts (Angular 11.0.0).
// The file LIST stays server state: `files` is rendered by Blade, and a
// Livewire `wire:model` on the native input uploads what the input holds (or a
// native form submit sends it). What runs here is everything upstream does
// between the file dialog and the list:
//
//   - THE SELECTION PIPELINE (upstream's `addFiles()`), on the input's
//     `change`, in a CAPTURE listener on the root. An ancestor's capture
//     listener runs before any listener on the input itself, whatever the
//     registration order, so the files are filtered before Livewire's
//     `wire:model` handler (or a consumer's `x-on:change`) reads them:
//       * in a multiple field, duplicates — a file whose name, size and mtime
//         match one the field already holds — are skipped (upstream's
//         `fileIdentity`). A single-file field takes the same file again, so
//         a failed upload can be retried (Angular 11);
//       * each fresh file is checked against `accept` (extension, exact MIME
//         type or `type/*`, as the browser reads it), `maxSize` and the
//         optional `validator`, and every rule it breaks is recorded;
//       * the accepted files are written back into `input.files` with a
//         `DataTransfer`: for `multiple`, APPENDED to the files the input held
//         before the dialog opened (upstream appends to its list); otherwise
//         the first one replaces them. The event then continues, so Livewire
//         uploads exactly that list;
//       * when nothing new was accepted, the input is put back as it was and
//         the event is stopped there: Livewire never sees the selection, as
//         upstream's list is never touched.
//     Under Livewire, appending re-uploads the earlier files with the new ones
//     (the input is the whole list). Livewire nulls the input on every click,
//     so the previous list is snapshotted in a capture `click` listener first,
//     and restored on `cancel`.
//   - REJECTED FILES (`keepRejectedFiles`, multiple fields only) are kept in
//     this component's state, never in `input.files` — they would upload and
//     come back as valid server entries. They render as danger tags after the
//     server's, cloned from the inert `<template>` prototypes the Blade renders
//     (so the markup is `tedi:tag`'s own). A single-file field always discards
//     them: its one slot is server state.
//   - THE REJECTION SUMMARY (`rejectionSummary()`), the field's error text:
//     the last selection's rejections, or with `keepRejectedFiles` the
//     rejections of the files still listed. It is joined with the server's
//     `error` (". "), turns the surface invalid, hides the success text, and
//     joins the add button's `aria-describedby`, as upstream's `errorText()`.
//   - Announcements, through the root-level regions of `announcer.js`
//     (upstream's ToastAnnouncerService), all polite: a selection announces its
//     rejection summary, the skipped duplicates and the files added, 300ms late
//     (ADD_ANNOUNCE_DELAY), because a message inserted while the file dialog
//     closes is lost; the clear button and a tag's remove button announce at
//     once and move focus to the add button, superseding a pending selection
//     message.
//   - UPLOAD RESULTS (upload-results.js): the server's file list is compared
//     with the last one seen on every Livewire morph, and a file whose
//     `isLoading` cleared is announced as uploaded, or as failed when it is
//     invalid by then (or turned invalid). A result that arrives while a
//     selection message is still waiting out the dialog is queued behind it,
//     apart from it, so a newer selection or a removal replaces the selection
//     text only.
//   - openPicker() and the label lookup (upstream's `afterRenderEffect`): the
//     `label` whose `for` is the input id gets an id when it has none, and
//     names the add button and, read-only, the list.
//
// SURVIVING A LIVEWIRE MORPH. A morph strips everything the server HTML lacks
// (the cloned tags, a client error text, a client clear button, the classes
// and ids set here) and never re-runs `init()`. So every DOM write lives in
// `apply()`, which runs after each morph of anything inside the field
// (CONVENTIONS.md §11). The server state it combines with is read from the
// prototype template's `data-state`, which the morph refreshes — never from
// this config, which Alpine never re-evaluates. Client nodes are not kept with
// `skip()`: unkeyed morphing matches by position and would patch a client tag
// into the next server tag. When the server list goes from some files to none
// without this field removing them (the consumer cleared it), the kept
// rejected files and the summary go too, as upstream's `writeValue([])`.
//
// THE VALIDATOR is a JavaScript expression, evaluated with Alpine in the
// field's scope with `file` in scope. A function result is called with the
// file, so both `validator="noSpaces"` (a global function) and
// `validator="(file) => …"` work; anything else is used as the result. It
// must return the rejection message, or nothing. This is `eval`-class: it does
// not work with Alpine's CSP build, and it must never carry user input.
//
// Config keys:
//   inputId          — the native input's id (the label's `for`). Required.
//   multiple         — append rather than replace; announce counts.
//   accept, maxSize  — upstream's restrictions.
//   keepRejectedFiles
//   validator        — see above. Optional.
//   labels           — the translated strings, placeholders left in. Each
//                      count-worded message has a one-file form and an
//                      `…Plural` one: added, extensionRejected, sizeRejected,
//                      duplicatesSkipped, uploaded; plus removed, cleared,
//                      uploadFailed.

import { announce, ensureRegions } from './announcer.js';
import {
    ADD_ANNOUNCE_DELAY,
    acceptTokens as parseAccept,
    counted,
    fileIdentity as identity,
    formatCounted,
    rejectionReasons,
    rejectionSummary,
    runValidator,
    setInputFiles,
} from './file-selection.js';
import { uploadResultsMessage } from './upload-results.js';

/** Marks the nodes this behaviour inserted, so `apply()` can find them again. */
const CLIENT = 'data-tedi-file-upload-client';

export function fileUpload(config = {}) {
    const {
        inputId = null,
        multiple = false,
        accept = null,
        maxSize = null,
        keepRejectedFiles = false,
        validator = null,
        labels = {},
    } = config;

    const acceptTokens = parseAccept(accept);

    // A single-file field cannot keep a rejected file: see the header.
    const keepsRejected = !!keepRejectedFiles && !!multiple;

    // Upstream's `uploadStates`, `pendingSelection` and `pendingResults`.
    // In the closure: they are no Alpine state (CONVENTIONS.md §8).
    const uploadStates = new Map();
    let pendingSelection = null;
    let pendingResults = [];

    return {
        _addTimeout: null,
        _offMorph: null,
        _label: null,
        _listeners: [],
        _held: [],
        _rejected: [],
        _selectionError: null,
        _serverCount: null,
        _ownRemoval: false,
        _morphQueued: false,
        _keySeed: 0,
        // `$el` is the element whose directive called a method — a cloned
        // tag's remove button, say — so the root is kept from init().
        _root: null,

        init() {
            ensureRegions();
            this._root = this.$el;

            const input = this.$refs.input;
            this._held = input ? Array.from(input.files || []) : [];
            this._serverCount = this._state().count;
            this._trackUploads();

            this._listen(this._root, 'click', (event) => {
                if (event.target === this.$refs.input) this._held = Array.from(event.target.files || []);
            });
            this._listen(this._root, 'change', (event) => this.handleSelection(event));
            this._listen(this._root, 'cancel', (event) => {
                if (event.target === this.$refs.input) this._setFiles(this._held);
            });

            this.applyLabel();
            this.apply();

            const livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                const off = livewire.hook('morph.updated', ({ el }) => {
                    const ours = el === this._label || el === this._root || this._root.contains(el);
                    if (!ours || this._morphQueued) return;

                    // An ancestor's `updated` fires before its children are
                    // patched; run once the whole morph has landed.
                    this._morphQueued = true;
                    queueMicrotask(() => {
                        this._morphQueued = false;
                        this._afterMorph();
                    });
                });
                this._offMorph = typeof off === 'function' ? off : null;
            }
        },

        destroy() {
            clearTimeout(this._addTimeout);
            this._listeners.forEach(([target, type, handler]) => target.removeEventListener(type, handler, true));
            this._listeners = [];
            this._offMorph?.();
            this._offMorph = null;
        },

        // -- the pipeline -----------------------------------------------------

        handleSelection(event) {
            const input = this.$refs.input;
            if (!input || event.target !== input) return;

            const selected = Array.from(input.files || []);
            if (!selected.length) return;

            // A single-file field swaps its file for the one picked, the same
            // file included, so a failed upload can be retried. Only a list
            // skips repeats.
            const listed = new Set(multiple ? [...this._held, ...this._rejected.map((entry) => entry.file)].map(identity) : []);
            const duplicates = [];
            const fresh = [];
            for (const file of selected) (listed.has(identity(file)) ? duplicates : fresh).push(file);

            // Every rule a file breaks is reported, not just the first.
            const rejections = [];
            const accepted = [];
            const rejected = [];
            for (const file of fresh) {
                const rejection = { name: file.name, reasons: this._reasons(file), message: this._validate(file) };
                if (!rejection.reasons.length && !rejection.message) {
                    accepted.push(file);
                } else {
                    rejections.push(rejection);
                    rejected.push({ key: `r${++this._keySeed}`, file, rejection });
                }
            }

            if (accepted.length) {
                this._held = multiple ? [...this._held, ...accepted] : [accepted[0]];
                this._setFiles(this._held);
            } else {
                // Nothing new: the list is untouched, and Livewire never sees it.
                this._setFiles(this._held);
                event.stopPropagation();
            }

            if (keepsRejected) this._rejected = [...this._rejected, ...rejected];

            const messages = [];
            const rejection = this._summary(rejections);
            this._selectionError = rejection;
            if (rejection) messages.push(rejection);

            if (duplicates.length) {
                messages.push(
                    this._format(labels.duplicatesSkipped, labels.duplicatesSkippedPlural, duplicates.map((file) => `'${file.name}'`).join(', '), duplicates.length),
                );
            }

            if (accepted.length) {
                const count = multiple ? accepted.length : 1;
                messages.push(counted(labels.added, labels.addedPlural, count).replace(':count', String(count)));
            }

            this.apply();

            // Delayed, because a message inserted while the file dialog closes
            // is lost in the transition. Polite, so it does not cut off the
            // name of the control that receives focus.
            clearTimeout(this._addTimeout);
            pendingSelection = messages.join('. ');
            this._addTimeout = setTimeout(() => this._announce(pendingSelection), ADD_ANNOUNCE_DELAY);
        },

        /**
         * Every announcement goes out here: the text, then any upload results
         * queued behind a selection message. A removal supersedes a pending
         * selection message; the results queued behind it are still read.
         */
        _announce(text) {
            const message = [text, ...pendingResults].filter(Boolean).join('. ');

            clearTimeout(this._addTimeout);
            pendingSelection = null;
            pendingResults = [];
            if (message) announce(message, 'polite');
        },

        /** upload-results.js against the server's list; announced or queued. */
        _trackUploads() {
            const message = uploadResultsMessage(uploadStates, this._state().files, labels);
            if (!message) return;

            if (pendingSelection === null) this._announce(message);
            else pendingResults.push(message);
        },

        /** isAcceptedType() + the size check (file-selection.js). */
        _reasons(file) {
            return rejectionReasons(file, acceptTokens, maxSize);
        },

        _validate(file) {
            return runValidator(this._root, validator, file, 'tedi:file-upload');
        },

        /** rejectionSummary() (file-selection.js). */
        _summary(rejections) {
            return rejectionSummary(rejections, labels);
        },

        _format(one, other, files, count) {
            return formatCounted(one, other, files, count);
        },

        /** rejectionError(): what the field's error text says about the files. */
        rejectionError() {
            return keepsRejected ? this._summary(this._rejected.map((entry) => entry.rejection)) : this._selectionError;
        },

        _setFiles(files) {
            setInputFiles(this.$refs.input, files);
        },

        // -- buttons ----------------------------------------------------------

        openPicker() {
            const input = this.$refs.input;
            if (input && !input.disabled) input.click();
        },

        clearFiles() {
            if (this.$refs.input) this.$refs.input.value = '';
            this._held = [];
            this._rejected = [];
            this._selectionError = null;
            this._ownRemoval = true;
            this.apply();
            this._afterUserRemoval(labels.cleared || '');
        },

        /** A server-rendered tag's remove button. The server drops it from the list. */
        fileRemoved(name) {
            const index = this._held.findIndex((file) => file.name === name);
            if (index !== -1) {
                this._held = this._held.filter((_, i) => i !== index);
                this._setFiles(this._held);
            }
            this._ownRemoval = true;
            this._clearRejectionWhenResolved();
            this.apply();
            this._afterUserRemoval((labels.removed || '').replace(':file', name || ''));
        },

        /** A kept rejected file's remove button. */
        removeRejected(event) {
            const item = event?.target?.closest?.(`[${CLIENT}="tag"]`);
            const entry = this._rejected.find((candidate) => candidate.key === item?.dataset.key);
            if (!entry) return;

            this._rejected = this._rejected.filter((candidate) => candidate !== entry);
            this._clearRejectionWhenResolved();
            this.apply();
            this._afterUserRemoval((labels.removed || '').replace(':file', entry.file.name || ''));
        },

        /** Drops the summary once no invalid file is left for it to describe. */
        _clearRejectionWhenResolved() {
            if (!this._rejected.length && !this._state().invalidCount) this._selectionError = null;
        },

        _afterUserRemoval(message) {
            this._announce(message);
            this.$nextTick(() => this.$refs.add?.focus());
        },

        // -- the DOM ----------------------------------------------------------

        _afterMorph() {
            const count = this._state().count;
            if (this._serverCount > 0 && count === 0 && !this._ownRemoval) {
                // The consumer emptied the list: as upstream's writeValue([]).
                this._rejected = [];
                this._selectionError = null;
                this._held = [];
                if (this.$refs.input) this.$refs.input.value = '';
            }
            this._serverCount = count;
            this._ownRemoval = false;

            this.applyLabel();
            this.apply();
            this._trackUploads();
        },

        /** The server render's state, refreshed by every morph. */
        _state() {
            const raw = this.$refs.prototypes?.dataset.state;
            try {
                return { count: 0, invalidCount: 0, describedBy: [], files: [], ...(raw ? JSON.parse(raw) : {}) };
            } catch (error) {
                return { count: 0, invalidCount: 0, describedBy: [], files: [] };
            }
        },

        _prototype(name) {
            return this.$refs.prototypes?.content.querySelector(`[data-prototype="${name}"]`)?.cloneNode(true) || null;
        },

        /** Every client-side DOM write: idempotent, and re-run after a morph. */
        apply() {
            const prototypes = this.$refs.prototypes;
            if (!prototypes) return;

            const state = this._state();
            const root = this._root;
            root.querySelectorAll(`[${CLIENT}]`).forEach((node) => node.remove());

            // Kept rejected files, after the server's tags.
            const list = root.querySelector('.tedi-file-upload__value > .tedi-file-upload__tags');
            if (list) {
                this._rejected.forEach((entry, index) => {
                    const item = this._prototype('tag');
                    if (!item) return;
                    item.removeAttribute('data-prototype');
                    item.setAttribute(CLIENT, 'tag');
                    item.dataset.key = entry.key;

                    const content = item.querySelector('.tedi-tag__content');
                    if (content) {
                        const tagId = `${inputId}-rejected-${index}`;
                        const oldId = content.id;
                        content.id = tagId;
                        item.querySelectorAll(`[aria-describedby="${oldId}"]`).forEach((node) => node.setAttribute('aria-describedby', tagId));
                        content.insertBefore(document.createTextNode(entry.file.name), content.firstChild);
                    }
                    list.appendChild(item);
                });
            }

            const total = state.count + this._rejected.length;
            root.classList.toggle('tedi-file-upload--empty', total === 0);

            // The clear button, while only client entries are listed.
            const actions = root.querySelector('.tedi-file-upload__actions');
            if (actions && state.clearable && !state.disabled && total > 0 && !actions.querySelector('.tedi-file-upload__clear-group')) {
                const group = this._prototype('clear');
                if (group) {
                    group.removeAttribute('data-prototype');
                    group.setAttribute(CLIENT, 'clear');
                    actions.insertBefore(group, actions.firstChild);
                }
            }

            // errorText(): the rejection summary, then the server's `error`.
            const clientError = this.rejectionError();
            const errorText = [clientError, state.error].filter(Boolean).join('. ');
            const errorId = `${inputId}-error`;
            const field = root.querySelector('.tedi-file-upload__field');
            let error = document.getElementById(errorId);

            if (clientError) {
                if (!error || !root.contains(error)) {
                    error = this._prototype('error');
                    if (error && field) {
                        error.removeAttribute('data-prototype');
                        error.setAttribute(CLIENT, 'error');
                        error.id = errorId;
                        field.after(error);
                    }
                }
                if (error) error.textContent = errorText;
            } else if (error && root.contains(error) && state.error) {
                error.textContent = state.error;
            }

            const success = document.getElementById(`${inputId}-success`);
            if (success && root.contains(success)) success.hidden = !!clientError;

            // The surface's state modifiers, when the field paints it, and the
            // add button's `aria-invalid` (Angular 11).
            const invalid = !!state.invalid || !!clientError;
            this._setOrRemove(this.$refs.add, 'aria-invalid', invalid ? 'true' : null);
            if (field && field.classList.contains('tedi-field-surface')) {
                field.classList.toggle('tedi-field-surface--invalid', invalid);
                field.classList.toggle('tedi-field-surface--valid', !invalid && !!state.valid);
            }

            // controlDescribedBy(): the base ids, then error / success / hint.
            const describedBy = [
                ...state.describedBy,
                errorText ? errorId : null,
                !errorText && state.success ? `${inputId}-success` : null,
                state.hint ? `${inputId}-hint` : null,
            ].filter((id, index, ids) => id && ids.indexOf(id) === index);
            this._setOrRemove(this.$refs.add, 'aria-describedby', describedBy.join(' ') || null);
        },

        applyLabel() {
            if (!inputId) return;

            const label = Array.from(document.querySelectorAll('label')).find((candidate) => candidate.htmlFor === inputId);
            if (label && !label.id) label.id = `${inputId}-label`;
            this._label = label || null;

            const labelId = label ? label.id : null;
            this._setOrRemove(this.$refs.add, 'aria-labelledby', labelId ? `${labelId} ${inputId}-add` : null);
            this._setOrRemove(this.$refs.list, 'aria-labelledby', labelId);
        },

        _listen(target, type, handler) {
            target.addEventListener(type, handler, true);
            this._listeners.push([target, type, handler]);
        },

        _setOrRemove(element, attribute, value) {
            if (!element) return;
            if (value) element.setAttribute(attribute, value);
            else element.removeAttribute(attribute);
        },
    };
}
