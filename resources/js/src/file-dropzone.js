// File dropzone — the client half of `tedi:file-dropzone` (TEDI-Ready).
//
// Port of angular/src/tedi/components/form/file-dropzone/file-dropzone.component.ts
// and file-upload/upload-results.ts (Angular 11.0.0). It follows `tediFileUpload` (file-upload.js) closely, and
// shares its pure helpers (file-selection.js): the file LIST stays server
// state, rendered by Blade from `:files`, and a Livewire `wire:model` on the
// native input uploads what the input holds (or a native submit sends it).
// What runs here is everything upstream does between the dialog (or a drop)
// and the list:
//
//   - THE SELECTION PIPELINE (upstream's `addFiles()`), on the input's
//     `change`, in a CAPTURE listener on the root, so it runs before
//     Livewire's `wire:model` handler or a consumer's `x-on:change`:
//       * `duplicates`: `skip` drops a file whose folder path, name, size and
//         mtime match one the zone holds; `rename` keeps it as `name (1).ext`,
//         the counter before a configured double extension (`.tar.gz`) and the
//         folder path carried over — only a file that will be listed takes a
//         free name, so a discarded one is reported under the name the user
//         knows; `replace` lets it displace the listed file of the same name,
//         but only once it has passed the checks. A single-file zone has no
//         second row to rename into, so it treats `rename` as `skip`;
//       * each fresh file is checked against `accept`, `maxSize` and the
//         optional `validator`, and every rule it breaks is recorded;
//       * the accepted files are written back into `input.files`: appended to
//         what the input held when `multiple`, otherwise the first one that
//         passed replaces it (a folder upload into a single-file zone keeps
//         one and says so). With nothing accepted, the input is put back and
//         the event stopped, so Livewire never sees the selection.
//       * UNDER LIVEWIRE (`wire:model` on the input), a multiple zone writes
//         only the newly accepted files: Livewire 4 appends a multiple upload
//         to the bound array itself (`_finishUpload(…, $append = true)`), so
//         re-sending the held files would list them twice. The server list is
//         then the record, which means `duplicates="replace"` cannot drop the
//         listed namesake there: do that on the server (`updatedX`).
//   - DRAG AND DROP: the zone counts `dragenter` / `dragleave` for the
//     `--drop-over` class, claims a file drag (`dropEffect` copy, or none
//     while disabled, so the browser never opens the file in the tab), and
//     hands a drop to the input as a `change`, which takes the path above.
//     Drags that carry no files are left to the browser.
//   - REJECTED FILES. Without `keepRejectedFiles` they are discarded, and the
//     rejection summary (joined with the server's `error`) becomes the error
//     text, turns the zone invalid and joins its `aria-describedby`. With it
//     (multiple zones only), each is listed as an invalid attachment carrying
//     its own reasons, ahead of the valid files, cloned from the inert
//     `<template>` prototypes the Blade renders, and the zone is left alone.
//     They never reach `input.files`: they would upload.
//   - Announcements through announcer.js (upstream's ToastAnnouncerService),
//     all polite: a selection announces its rejections, skipped duplicates and
//     the files added (or the one kept) in one message, 300ms late; a removal
//     announces at once, superseding a pending selection message, and moves
//     focus to the previous row's first focusable control, or the zone once
//     the list is empty. Upload results (upload-results.js) are announced when
//     a Livewire morph shows a file's `isLoading` cleared, queued behind a
//     selection message still waiting out the dialog, as file-upload.js.
//   - A `required` zone whose label is a `tedi:form.label` without the
//     asterisk logs upstream's dev-mode warning, once, when the server
//     renders with `app.debug` on.
//   - The label lookup (upstream's `afterRenderEffect`): a `label` whose `for`
//     is the input id gets the id `{input-id}-label` when it has none, and the
//     zone becomes `aria-labelledby` the label, its instructions and (when
//     `required`) the "required" note. With no label the zone is named by its
//     own content.
//
// SURVIVING A LIVEWIRE MORPH, exactly as file-upload.js: every DOM write lives
// in `apply()`, re-run after each morph inside the zone, and the server state
// is read from the prototype template's `data-state`. When the server list
// goes from some files to none without this zone removing them, the kept
// rejected files and the summary go too, as upstream's `writeValue()`.
//
// Config keys: inputId (required), multiple (already resolved against
// uploadFolder), accept, maxSize, keepRejectedFiles, duplicates, validator,
// required, labels — added(+Plural), extensionRejected(+Plural),
// sizeRejected(+Plural), duplicatesSkipped(+Plural), removed, singleFileKept,
// fileRejectedExtension, fileRejectedSize, remove.

import { announce, ensureRegions } from './announcer.js';
import {
    ADD_ANNOUNCE_DELAY,
    acceptTokens as parseAccept,
    counted,
    fileIdentityWithPath,
    formatCounted,
    rejectionReasons,
    rejectionSummary,
    runValidator,
    setInputFiles,
} from './file-selection.js';
import { uploadResultsMessage } from './upload-results.js';

/** Marks the nodes this behaviour inserted, so `apply()` can find them again. */
const CLIENT = 'data-tedi-file-dropzone-client';

/** Upstream's FOCUSABLE, for the row that takes focus after a removal. */
const FOCUSABLE = 'button:not([disabled]), a[href], input:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * Upstream's `withFreeNames`: a name the list already holds is given the
 * first free ` (n)` counter, placed before a configured (possibly double)
 * extension, else before the last dot. The renamed copy keeps type, mtime and
 * the folder path, whose last segment follows the new name.
 */
export function withFreeNames(listedNames, incoming, extensions) {
    const taken = new Set(listedNames.map((name) => name.toLowerCase()));
    // A renamed copy for each incoming file whose name is taken, keyed by the
    // original (Angular 11).
    const copies = new Map();

    incoming.forEach((file) => {
        if (!taken.has(file.name.toLowerCase())) {
            taken.add(file.name.toLowerCase());
            return;
        }

        const lower = file.name.toLowerCase();
        const configured = extensions.filter((candidate) => lower.endsWith(candidate)).sort((a, b) => b.length - a.length)[0];
        const dot = configured ? file.name.length - configured.length : file.name.lastIndexOf('.');
        const stem = dot > 0 ? file.name.slice(0, dot) : file.name;
        const extension = dot > 0 ? file.name.slice(dot) : '';

        let counter = 1;
        let name = `${stem} (${counter})${extension}`;
        while (taken.has(name.toLowerCase())) {
            counter += 1;
            name = `${stem} (${counter})${extension}`;
        }
        taken.add(name.toLowerCase());

        const renamed = new File([file], name, { type: file.type, lastModified: file.lastModified });
        if (file.webkitRelativePath) {
            Object.defineProperty(renamed, 'webkitRelativePath', {
                // A callback, so a `$` in the name is not read as a replacement pattern.
                value: file.webkitRelativePath.replace(/[^/]+$/, () => name),
                configurable: true,
            });
        }

        copies.set(file, renamed);
    });

    return copies;
}

const hasFiles = (event) => Array.from(event?.dataTransfer?.types || []).includes('Files');

export function fileDropzone(config = {}) {
    const {
        inputId = null,
        multiple = false,
        accept = null,
        maxSize = null,
        keepRejectedFiles = false,
        duplicates = 'skip',
        validator = null,
        required = false,
        warnRequired = false,
        labels = {},
    } = config;

    const acceptTokens = parseAccept(accept);
    const extensions = acceptTokens.filter((token) => token.startsWith('.'));
    // A single-file zone cannot keep a rejected file: its one slot is server
    // state (see the component's docblock). It discards and summarises.
    const keepsRejected = !!keepRejectedFiles && !!multiple;
    // A single-file zone has no second row to rename into. `replace` stays: it
    // lets the user pick the same file again, to retry a failed upload.
    const duplicateStrategy = !multiple && duplicates === 'rename' ? 'skip' : duplicates;

    // Upstream's `uploadStates`, `pendingSelection` and `pendingResults`, and
    // its once-only asterisk warning. In the closure (CONVENTIONS.md §8).
    const uploadStates = new Map();
    let pendingSelection = null;
    let pendingResults = [];
    let warnedWithoutAsterisk = false;

    return {
        dragDepth: 0,
        _addTimeout: null,
        _offMorph: null,
        _label: null,
        _listeners: [],
        _held: [],
        _rejected: [],
        _selectionError: null,
        _serverCount: null,
        _ownRemoval: false,
        _pendingFocus: null,
        _morphQueued: false,
        _keySeed: 0,
        _root: null,

        init() {
            ensureRegions();
            this._root = this.$el;

            const input = this.$refs.input;
            this._held = input ? Array.from(input.files || []) : [];
            this._serverCount = this._state().count;
            this._trackUploads();

            this._listen(this._root, 'click', (event) => {
                // Under Livewire the input holds only the last batch, so the
                // held list is this behaviour's own record.
                if (event.target === this.$refs.input && !this._livewireAppends()) this._held = Array.from(event.target.files || []);
            });
            this._listen(this._root, 'change', (event) => this.handleSelection(event));
            this._listen(this._root, 'cancel', (event) => {
                if (event.target === this.$refs.input) setInputFiles(this.$refs.input, this._held);
            });

            this.applyLabel();
            this.apply();

            const livewire = window.Livewire;
            if (livewire && typeof livewire.hook === 'function') {
                const off = livewire.hook('morph.updated', ({ el }) => {
                    const ours = el === this._label || el === this._root || this._root.contains(el);
                    if (!ours || this._morphQueued) return;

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

        get isDragActive() {
            return this.dragDepth > 0;
        },

        // -- the zone -----------------------------------------------------------

        openPicker() {
            const input = this.$refs.input;
            if (input && !input.disabled && !this._state().disabled) input.click();
        },

        /** A `role="button"` div gets no keyboard activation of its own. */
        handleKeydown(event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this.openPicker();
            }
        },

        handleDragEnter(event) {
            if (this._state().disabled || !hasFiles(event)) return;

            event.preventDefault();
            this.dragDepth += 1;
        },

        handleDragOver(event) {
            if (!hasFiles(event)) return;

            // Without preventDefault the browser opens the file in the tab, so a
            // disabled zone claims the drag too — and then refuses it.
            event.preventDefault();
            if (event.dataTransfer) event.dataTransfer.dropEffect = this._state().disabled ? 'none' : 'copy';
        },

        handleDragLeave() {
            this.dragDepth = Math.max(0, this.dragDepth - 1);
        },

        handleDrop(event) {
            this.dragDepth = 0;
            event.preventDefault();
            if (this._state().disabled) return;

            const dropped = Array.from(event.dataTransfer?.files || []);
            const input = this.$refs.input;
            if (!dropped.length || !input) return;

            // The input takes the drop as if it had been picked, so Livewire's
            // `wire:model` (and the pipeline before it) sees one `change`.
            if (!this._livewireAppends()) this._held = Array.from(input.files || []);
            setInputFiles(input, dropped);
            input.dispatchEvent(new Event('change', { bubbles: true }));
        },

        // -- the pipeline -------------------------------------------------------

        handleSelection(event) {
            const input = this.$refs.input;
            if (!input || event.target !== input) return;

            const selected = Array.from(input.files || []);
            if (!selected.length) return;

            const { duplicates: skipped, fresh } = this._resolveDuplicates(selected);

            // The checks run on the files as the user picked them. Only a file
            // that is listed takes a free name, so a discarded one is reported
            // under the name the user knows and uses up no counter.
            const checked = fresh.map((file) => {
                const reasons = rejectionReasons(file, acceptTokens, maxSize);
                const message = runValidator(this._root, validator, file, 'tedi:file-dropzone');

                return { file, reasons, message, isValid: !reasons.length && !message };
            });
            const freeNames =
                duplicateStrategy === 'rename'
                    ? withFreeNames(
                          this._listedNames(),
                          checked.filter((entry) => entry.isValid || keepsRejected).map((entry) => entry.file),
                          extensions,
                      )
                    : null;

            const rejections = [];
            const accepted = [];
            const rejected = [];
            for (const { file: picked, reasons, message, isValid } of checked) {
                const file = freeNames?.get(picked) ?? picked;
                const rejection = { name: file.name, reasons, message };
                if (isValid) {
                    accepted.push(file);
                } else {
                    rejections.push(rejection);
                    rejected.push({ key: `r${++this._keySeed}`, file, rejection, error: this._fileError(rejection) });
                }
            }

            // A single-file zone keeps the first file that passed; a selection
            // bringing more (a folder always does) says which one it kept.
            const single = accepted[0];
            const trimmed = !multiple && accepted.length > 1 ? single : null;

            if (accepted.length) {
                this._held = multiple ? [...this._retained(accepted), ...accepted] : [single];
                if (multiple && duplicateStrategy === 'replace') this._rejected = this._retainedRejected(accepted);
                // Livewire 4 appends a multiple upload to the bound array, so it
                // gets the new files only; a native submit needs the whole list.
                setInputFiles(input, multiple && this._livewireAppends() ? accepted : this._held);
            } else {
                setInputFiles(input, this._held);
                event.stopPropagation();
            }

            if (keepsRejected) this._rejected = [...this._rejected, ...rejected];

            const rejection = rejectionSummary(rejections, labels);
            this._selectionError = rejection && !keepsRejected ? rejection : null;

            const messages = [];
            if (rejection) messages.push(rejection);
            if (skipped.length) {
                messages.push(
                    formatCounted(labels.duplicatesSkipped, labels.duplicatesSkippedPlural, skipped.map((file) => `'${file.name}'`).join(', '), skipped.length),
                );
            }
            if (trimmed) {
                messages.push((labels.singleFileKept || '').replace(':file', trimmed.name));
            } else if (accepted.length) {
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

        /** Every announcement: the text, then the upload results queued behind a selection message. */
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

        /** Whether Livewire's `wire:model` binds the input (and so appends uploads). */
        _livewireAppends() {
            const input = this.$refs.input;

            return !!window.Livewire && !!input && Array.from(input.attributes).some((attribute) => attribute.name.startsWith('wire:model'));
        },

        /** The per-file error a kept rejected file carries: every reason, then the validator's. */
        _fileError(rejection) {
            return [
                ...rejection.reasons.map((reason) => (reason === 'extension' ? labels.fileRejectedExtension : labels.fileRejectedSize)),
                rejection.message,
            ]
                .filter(Boolean)
                .join('. ');
        },

        /** Every name the list shows: the server's, what the input holds, and the kept rejected files. */
        _listedNames() {
            return [...this._state().names, ...this._held.map((file) => file.name), ...this._rejected.map((entry) => entry.file.name)];
        },

        _resolveDuplicates(selected) {
            if (duplicateStrategy !== 'skip') return { duplicates: [], fresh: selected };

            const listed = new Set([...this._held, ...this._rejected.map((entry) => entry.file)].map((file) => fileIdentityWithPath(file)));

            return {
                duplicates: selected.filter((file) => listed.has(fileIdentityWithPath(file))),
                fresh: selected.filter((file) => !listed.has(fileIdentityWithPath(file))),
            };
        },

        /** `retained()`: with `replace`, only a file that passed displaces its namesake. */
        _retained(accepted) {
            if (duplicateStrategy !== 'replace') return this._held;

            const displaced = new Set(accepted.map((file) => file.name.toLowerCase()));

            return this._held.filter((file) => !displaced.has(file.name.toLowerCase()));
        },

        _retainedRejected(accepted) {
            const displaced = new Set(accepted.map((file) => file.name.toLowerCase()));

            return this._rejected.filter((entry) => !displaced.has(entry.file.name.toLowerCase()));
        },

        /** rejectionError(): the summary of the last selection, when files are discarded. */
        rejectionError() {
            return this._selectionError;
        },

        // -- removal ------------------------------------------------------------

        /** A server-rendered row's remove button. The server drops it from the list. */
        fileRemoved(name, event) {
            if (this._state().disabled) return;

            const index = this._rowIndex(event);
            const held = this._held.findIndex((file) => file.name === name);
            if (held !== -1) {
                this._held = this._held.filter((_, i) => i !== held);
                setInputFiles(this.$refs.input, this._held);
            }

            this._ownRemoval = true;
            this._pendingFocus = index;
            // The server is about to drop one of its rows.
            this._clearRejectionWhenEmpty(this._state().count - 1);
            this.apply();
            this._announceRemoval(name);
        },

        /** A kept rejected file's remove button. */
        removeRejected(event) {
            if (this._state().disabled) return;

            const item = event?.target?.closest?.(`[${CLIENT}="row"]`);
            const entry = this._rejected.find((candidate) => candidate.key === item?.dataset.key);
            if (!entry) return;

            const index = this._rowIndex(event);
            this._rejected = this._rejected.filter((candidate) => candidate !== entry);
            this._clearRejectionWhenEmpty(this._state().count);
            this.apply();
            this._announceRemoval(entry.file.name);
            this._restoreFocus(index);
        },

        /** The summary names files that were never listed, so it goes with the last row. */
        _clearRejectionWhenEmpty(serverCount) {
            if (serverCount <= 0 && !this._rejected.length) this._selectionError = null;
        },

        _announceRemoval(name) {
            // A pending "added" is superseded by this removal; upload results
            // queued behind it are still read.
            this._announce((labels.removed || '').replace(':file', name || ''));
        },

        _rows() {
            return Array.from(this._root.querySelectorAll('.tedi-file-dropzone__file'));
        },

        _rowIndex(event) {
            const row = event?.target?.closest?.('.tedi-file-dropzone__file');

            return row ? this._rows().indexOf(row) : -1;
        },

        /**
         * Focus goes to the *previous* row rather than the next, so repeated
         * presses cannot walk destructively down the list; to the zone once
         * the list is empty or the row has nothing focusable.
         */
        _restoreFocus(removedIndex) {
            this.$nextTick(() => {
                const rows = this._rows();
                const zone = this.$refs.zone;

                if (!rows.length) {
                    zone?.focus();
                    return;
                }

                const row = rows[Math.min(Math.max(removedIndex - 1, 0), rows.length - 1)];
                (row?.querySelector(FOCUSABLE) ?? zone)?.focus();
            });
        },

        // -- the DOM ------------------------------------------------------------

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

            if (this._pendingFocus !== null) {
                const index = this._pendingFocus;
                this._pendingFocus = null;
                this._restoreFocus(index);
            }
        },

        /** The server render's state, refreshed by every morph. */
        _state() {
            const fallback = { count: 0, invalidCount: 0, names: [], files: [], describedBy: [] };
            const raw = this.$refs.prototypes?.dataset.state;
            try {
                return { ...fallback, ...(raw ? JSON.parse(raw) : {}) };
            } catch (error) {
                return fallback;
            }
        },

        _prototype(name) {
            return this.$refs.prototypes?.content.querySelector(`[data-prototype="${name}"]`)?.cloneNode(true) || null;
        },

        _clientRow(entry) {
            const item = this._prototype('row');
            if (!item) return null;

            item.removeAttribute('data-prototype');
            item.setAttribute(CLIENT, 'row');
            item.dataset.key = entry.key;

            const name = entry.file.name || '';
            const removeLabel = `${labels.remove || ''} ${name}`;
            const title = item.querySelector('.tedi-attachment__title');
            if (title) title.textContent = name;
            const feedback = item.querySelector('.tedi-attachment__feedback');
            if (feedback) {
                feedback.textContent = entry.error;
                // The prototype's generated id would repeat on every clone.
                feedback.id = `${inputId}-${entry.key}-error`;
            }
            item.querySelectorAll('[data-remove-label]').forEach((node) => {
                if (node.hasAttribute('aria-label')) node.setAttribute('aria-label', removeLabel);
                else node.textContent = removeLabel;
            });

            return item;
        },

        /** Every client-side DOM write: idempotent, and re-run after a morph. */
        apply() {
            const prototypes = this.$refs.prototypes;
            if (!prototypes) return;

            const state = this._state();
            const root = this._root;
            root.querySelectorAll(`[${CLIENT}]`).forEach((node) => node.remove());

            // Kept rejected files: after the server's rejected rows, ahead of its
            // valid ones (upstream lists every rejected file first).
            if (this._rejected.length) {
                let list = root.querySelector(':scope > .tedi-file-dropzone__files');
                if (!list) {
                    list = this._prototype('list');
                    if (list) {
                        list.removeAttribute('data-prototype');
                        list.setAttribute(CLIENT, 'list');
                        prototypes.before(list);
                    }
                }
                if (list) {
                    const serverRows = Array.from(list.children);
                    const anchor = serverRows[state.invalidCount] || null;
                    this._rejected.forEach((entry) => {
                        const row = this._clientRow(entry);
                        if (row) list.insertBefore(row, anchor);
                    });
                }
            }

            // errorText(): the rejection summary, then the server's `error`.
            const clientError = this.rejectionError();
            const errorText = [clientError, state.error].filter(Boolean).join('. ');
            const errorId = `${inputId}-error`;
            let error = document.getElementById(errorId);

            if (clientError) {
                if (!error || !root.contains(error)) {
                    error = this._prototype('error');
                    if (error) {
                        error.removeAttribute('data-prototype');
                        error.setAttribute(CLIENT, 'error');
                        error.id = errorId;
                        this.$refs.input?.after(error);
                    }
                }
                if (error) error.textContent = errorText;
            } else if (error && root.contains(error) && state.error) {
                error.textContent = state.error;
            }

            const success = document.getElementById(`${inputId}-success`);
            if (success && root.contains(success)) success.hidden = !!clientError;

            const invalid = !!state.invalid || !!clientError;
            const zone = this.$refs.zone;
            if (zone) {
                zone.classList.toggle('tedi-file-dropzone__zone--invalid', invalid);
                zone.classList.toggle('tedi-file-dropzone__zone--valid', !invalid && !!state.success);
                this._setOrRemove(zone, 'aria-invalid', invalid ? 'true' : null);

                const describedBy = [
                    ...state.describedBy,
                    errorText ? errorId : null,
                    !errorText && state.success ? `${inputId}-success` : null,
                    state.hint ? `${inputId}-hint` : null,
                ].filter((id, index, ids) => id && ids.indexOf(id) === index);
                this._setOrRemove(zone, 'aria-describedby', describedBy.join(' ') || null);
            }
        },

        applyLabel() {
            if (!inputId) return;

            const label = Array.from(document.querySelectorAll('label')).find((candidate) => candidate.htmlFor === inputId);
            if (label && !label.id) label.id = `${inputId}-label`;
            this._label = label || null;

            const ids = label ? [label.id, `${inputId}-instructions`, required ? `${inputId}-required` : null].filter(Boolean) : [];
            this._setOrRemove(this.$refs.zone, 'aria-labelledby', ids.join(' ') || null);
            this._warnWithoutAsterisk(label);
        },

        // Required fields are marked with an asterisk everywhere, and here only
        // the label can carry it. A label that is not a `tedi:form.label` is
        // left to draw its own. Upstream warns in dev mode; here, when the
        // server rendered with `app.debug`.
        _warnWithoutAsterisk(label) {
            const hasAsterisk = !!label && (!label.classList.contains('tedi-label') || !!label.querySelector('.tedi-label--required'));
            if (!warnRequired || warnedWithoutAsterisk || !required || hasAsterisk) return;

            warnedWithoutAsterisk = true;
            console.warn('[tedi:file-dropzone] `required` needs a visible `tedi:form.label` marked `required`, which carries the asterisk.');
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
