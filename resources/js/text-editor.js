/**
 * TEDI × Livewire — the text editor module. SECOND ENTRY POINT.
 *
 * Port of angular/src/community/text-editor/text-editor.component.ts and the
 * part of ngx-quill 28 (`QuillEditorComponent`) it relies on. Angular ships the
 * editor from its own entry point so an app without it never pulls in Quill;
 * this is the same split. `npm run build:js` bundles this file, with Quill 2,
 * into `dist/tedi-text-editor.js`, an ES module that is NOT part of
 * `dist/tedi.js`. `tediTextEditor` (resources/js/src/text-editor.js, inside
 * tedi.js) imports it — and loads `dist/tedi-text-editor.css`, Quill's own
 * stylesheet — the first time a `<tedi:text-editor>` initialises, so a page
 * without one never downloads either.
 *
 * `mount(root, options, model)` builds the editor inside the component's
 * `<quill-editor>` and returns `{ destroy }`.
 *
 *   root     the `<tedi-text-editor>` element. Its `data-state` attribute (JSON)
 *            is the live, server-rendered state — invalid, disabled,
 *            required, placeholder, the ARIA names and the character counter —
 *            and is re-read whenever it changes (a Livewire morph). The
 *            `<quill-editor>` inside is `wire:ignore`d, so Quill's DOM is never
 *            morphed away; everything this module sets on it comes from here.
 *   options  { modules, labels }: the Quill module configuration as written
 *            (null: upstream's default toolbar) and the translated toolbar
 *            labels, keyed by translation key.
 *   model    { get, set, watch }: the Alpine scope's `editorValue`, which
 *            `x-modelable` hands to a `wire:model` / `x-model` on the root.
 *
 * The value is Quill HTML, as upstream: `getSemanticHTML()`, with an empty
 * editor reported as `''` (ngx-quill's `isEmptyValue()` → TEDI's `?? ""`).
 * Only user edits write it (ngx-quill's `source === 'user'`); a value written
 * from outside replaces the contents without echoing back.
 */
import Quill from 'quill';
import { escapeText } from 'quill/blots/text.js';

/**
 * Quill 2.0.3 puts these three values into `getSemanticHTML()` unescaped, so
 * a crafted value adds markup to the exported HTML (GHSA-v3m3-f69x-jf25; no
 * patched release). Same output as Quill's own `html()`, escaped. Remove once
 * Quill escapes them itself.
 */
const escapeValue = (value) => escapeText(String(value ?? ''));

Quill.import('formats/formula').prototype.html = function () {
    return `<span>${escapeValue(this.value().formula)}</span>`;
};

Quill.import('formats/video').prototype.html = function () {
    const video = escapeValue(this.value().video);

    return `<a href="${video}">${video}</a>`;
};

// The syntax module's code block; the plain one has no language.
Quill.import('formats/code-block-container').prototype.html = function (index, length) {
    const [codeBlock] = this.children.find(index);
    const language = codeBlock?.domNode.getAttribute('data-language') || 'plain';

    return `<pre data-language="${escapeValue(language)}">\n${escapeText(this.code(index, length))}\n</pre>`;
};

/** TEXT_EDITOR_DEFAULT_MODULES */
const DEFAULT_MODULES = {
    toolbar: [
        [
            'bold',
            'italic',
            'underline',
            { align: 'justify' },
            { list: 'bullet' },
            { list: 'ordered' },
            { indent: '-1' },
            { indent: '+1' },
            { background: [] },
            { color: [] },
            'clean',
        ],
    ],
};

/**
 * Quill binds Tab to "insert a tab character" and, inside a list, to indent
 * and outdent. All three swallow the key and trap keyboard users in the editor
 * (WCAG 2.1.2). Quill skips a binding whose value is `null`, so Tab falls
 * through to the browser's focus move. A caller's own binding of the same
 * name still wins.
 */
const NO_KEYBOARD_TRAP_BINDINGS = {
    tab: null,
    indent: null,
    outdent: null,
};

/** Translation key per toolbar control, keyed by format and, where needed, value. */
const TOOLBAR_LABEL_KEYS = {
    bold: 'text-editor.bold',
    italic: 'text-editor.italic',
    underline: 'text-editor.underline',
    strike: 'text-editor.strike',
    blockquote: 'text-editor.blockquote',
    link: 'text-editor.link',
    clean: 'text-editor.clean',
    color: 'text-editor.color',
    background: 'text-editor.background',
    align: 'text-editor.align.left',
    'align:center': 'text-editor.align.center',
    'align:right': 'text-editor.align.right',
    'align:justify': 'text-editor.align.justify',
    'list:bullet': 'text-editor.list.bullet',
    'list:ordered': 'text-editor.list.ordered',
    'indent:+1': 'text-editor.indent.increase',
    'indent:-1': 'text-editor.indent.decrease',
};

const STRUCTURAL_TOOLBAR_CLASSES = new Set([
    'ql-picker',
    'ql-color-picker',
    'ql-icon-picker',
    'ql-expanded',
    'ql-active',
]);

function toolbarLabelKey(control) {
    const format = Array.from(control.classList).find(
        (name) => name.startsWith('ql-') && !STRUCTURAL_TOOLBAR_CLASSES.has(name),
    );
    if (!format) return undefined;

    const value = control.getAttribute('value');
    const base = format.slice('ql-'.length);

    return TOOLBAR_LABEL_KEYS[value ? `${base}:${value}` : base];
}

/**
 * Length of the text a reader sees, markup stripped and entities counted as
 * one character. A DOMParser document is inert: nothing in the markup runs.
 */
export function visibleTextLength(html) {
    if (!html) return 0;

    return (new DOMParser().parseFromString(html, 'text/html').body.textContent ?? '').length;
}

/** ngx-quill's isEmptyValue(). */
function isEmptyValue(html) {
    return html === '<p></p>' || html === '<div></div>' || html === '<p><br></p>' || html === '<div><br></div>';
}

/**
 * resolvedModules(): the caller's modules (or the default toolbar) with the
 * Tab bindings nulled unless the caller binds them.
 */
export function resolveModules(modules) {
    const resolved = modules ?? DEFAULT_MODULES;
    const keyboard = typeof resolved.keyboard === 'object' && resolved.keyboard !== null ? resolved.keyboard : undefined;

    return {
        ...resolved,
        keyboard: {
            ...keyboard,
            bindings: { ...NO_KEYBOARD_TRAP_BINDINGS, ...keyboard?.bindings },
        },
    };
}

function readState(root) {
    try {
        return JSON.parse(root.getAttribute('data-state') || '{}');
    } catch {
        return {};
    }
}

function setAttribute(element, name, value) {
    if (value === null || value === undefined) {
        element.removeAttribute(name);
    } else if (element.getAttribute(name) !== value) {
        element.setAttribute(name, value);
    }
}

export function mount(root, options, model) {
    const host = root.querySelector('quill-editor');
    const element = host?.querySelector('[quill-editor-element]');
    if (!host || !element) {
        return { destroy() {} };
    }

    // The server render is a placeholder box only; Quill would read it as content.
    element.replaceChildren();
    element.removeAttribute('class');

    let state = readState(root);
    let focused = false;
    let appliedDisabled = null;

    const quill = new Quill(element, {
        // ngx-quill's default bounds.
        bounds: document.body,
        modules: resolveModules(options.modules),
        placeholder: state.placeholder ?? '',
        theme: 'snow',
    });

    // ngx-quill keeps the value as written until the user edits it.
    let current = model.get() ?? '';
    if (current) {
        quill.setContents(quill.clipboard.convert({ html: current }), 'silent');
    }
    quill.getModule('history').clear();

    const toolbar = quill.getModule('toolbar')?.container ?? null;

    /** The form field's counter: Blade renders it once, so it follows typing here. */
    const counter = () => (state.counterId ? document.getElementById(state.counterId) : null);
    const limitExceeded = () =>
        state.characterLimit !== null &&
        state.characterLimit !== undefined &&
        visibleTextLength(current) > Number(state.characterLimit);

    function syncCounter() {
        const el = counter();
        if (!el) return;

        el.textContent = `${visibleTextLength(current)}/${state.characterLimit}`;
        el.classList.toggle('tedi-form-field__character-count--error', limitExceeded());
    }

    /** syncEditorAttributes() plus the host classes and disabled state. */
    function sync() {
        const disabled = !!state.disabled;
        const invalid = !!state.invalid || limitExceeded();

        host.classList.toggle('tedi-text-editor__editor--disabled', disabled);
        host.classList.toggle('tedi-text-editor__editor--error', invalid);
        host.classList.toggle('tedi-text-editor__editor--focused', focused);

        // ngx-quill's setDisabledState().
        if (disabled !== appliedDisabled) {
            appliedDisabled = disabled;
            quill.enable(!disabled);
            setAttribute(host, 'disabled', disabled ? 'disabled' : null);
            // The hidden input is wire:ignore'd, so the server cannot update it.
            const hidden = root.querySelector(':scope > input[type="hidden"]');
            if (hidden) hidden.disabled = disabled;
        }

        const editor = quill.root;
        const labelledby = state.ariaLabelledby || null;

        setAttribute(editor, 'id', state.inputId || null);
        setAttribute(editor, 'role', 'textbox');
        setAttribute(editor, 'aria-multiline', 'true');
        setAttribute(editor, 'aria-labelledby', labelledby);
        setAttribute(editor, 'aria-label', labelledby ? null : state.ariaLabel || null);
        setAttribute(editor, 'aria-describedby', state.describedBy || null);
        setAttribute(editor, 'aria-required', state.required ? 'true' : null);
        setAttribute(editor, 'aria-invalid', invalid ? 'true' : null);
        // Quill writes the placeholder only when there is one.
        setAttribute(editor, 'data-placeholder', state.placeholder || null);
    }

    /** syncToolbarLabels(): Quill's own names are raw format strings, or none. */
    function syncToolbarLabels() {
        if (!toolbar) return;

        for (const control of toolbar.querySelectorAll('button, .ql-picker')) {
            const key = toolbarLabelKey(control);
            const label = key ? options.labels?.[key] : undefined;
            if (!label) continue;

            // A picker's focusable, hoverable part is its label child.
            const target = control.querySelector('.ql-picker-label') ?? control;
            target.setAttribute('title', label);
            target.setAttribute('aria-label', label);
        }
    }

    const onTextChange = (delta, oldDelta, source) => {
        if (source !== 'user') return;

        let html = quill.getSemanticHTML();
        if (isEmptyValue(html)) html = '';

        current = html;
        model.set(html);
        syncCounter();
        sync();
    };

    const onSelectionChange = (range, oldRange) => {
        if (range === null) {
            focused = false;
        } else if (oldRange === null) {
            focused = true;
        }
        host.classList.toggle('tedi-text-editor__editor--focused', focused);
    };

    quill.on('text-change', onTextChange);
    quill.on('selection-change', onSelectionChange);

    const unwatch = model.watch((value) => {
        const next = value ?? '';
        if (next === current) return;

        current = next;
        if (next) {
            quill.setContents(quill.clipboard.convert({ html: next }));
        } else {
            quill.setText('');
        }
        syncCounter();
        sync();
    });

    const observer = new MutationObserver(() => {
        state = readState(root);
        sync();
        syncCounter();
    });
    observer.observe(root, { attributes: true, attributeFilter: ['data-state'] });

    sync();
    syncToolbarLabels();
    syncCounter();

    return {
        quill,
        destroy() {
            observer.disconnect();
            unwatch?.();
            quill.off('text-change', onTextChange);
            quill.off('selection-change', onSelectionChange);
            // Leave the host empty, so a re-initialised component (a changed
            // x-data expression) does not keep this instance's toolbar.
            toolbar?.remove();
            element.replaceChildren();
        },
    };
}
