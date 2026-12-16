/**
 * tediTextEditor — the loader for `<tedi:text-editor>`.
 *
 * Quill is not in tedi.js. The editor lives in its own ES module,
 * `dist/tedi-text-editor.js` (entry: resources/js/text-editor.js), with
 * Quill's stylesheet beside it in `dist/tedi-text-editor.css` — the same split
 * as Angular's separate `community/text-editor` entry point. This scope is all
 * tedi.js carries: when Alpine initialises an editor it loads both, from the
 * URLs the Blade component rendered (`Tedi::asset()`, so the published asset
 * path), and hands the root to the module's `mount()`. A page without an
 * editor never requests either file. Each is requested once per page however
 * many editors it has: `import()` caches by URL, and the stylesheet `<link>`
 * is shared. The stylesheet is inserted BEFORE the page's other stylesheets:
 * some rules in text-editor.component.scss only beat Snow's by coming later.
 *
 * `editorValue` is the component's value (Quill HTML). The root carries
 * `x-modelable="editorValue"`, so `wire:model` / `x-model` written on the
 * component reach it, as with filter and multiselect. The name is prefixed
 * because an `x-model` on the root is evaluated in this scope first: a plain
 * `value` would capture a consumer's `x-model="value"`.
 *
 * The initial value is the root's `data-value` (Quill HTML).
 *
 * Config:
 *   module   URL of dist/tedi-text-editor.js
 *   style    URL of dist/tedi-text-editor.css
 *   modules  Quill module configuration, or null for upstream's default toolbar
 *   labels   translated toolbar labels, keyed by translation key
 */

const stylesheets = new Map();

function loadStylesheet(href) {
    if (!href) return Promise.resolve();

    if (!stylesheets.has(href)) {
        const existing = Array.from(document.querySelectorAll('link[rel="stylesheet"]')).find(
            (link) => link.href === new URL(href, document.baseURI).href,
        );

        stylesheets.set(
            href,
            existing
                ? Promise.resolve()
                : new Promise((resolve) => {
                      const link = document.createElement('link');
                      link.rel = 'stylesheet';
                      link.href = href;
                      // A missing stylesheet leaves the editor unstyled, not broken.
                      link.onload = () => resolve();
                      link.onerror = () => resolve();
                      // Ahead of every other stylesheet, so tedi.css comes later in the
                      // cascade: several TEDI rules tie with Snow's on specificity and win
                      // on order, as they do upstream, where Quill's theme is a global style.
                      document.head.insertBefore(
                          link,
                          document.head.querySelector('link[rel="stylesheet"], style'),
                      );
                  }),
        );
    }

    return stylesheets.get(href);
}

export function textEditor(config = {}) {
    return {
        editorValue: '',
        // Declared so Alpine keeps them on this scope (CONVENTIONS.md §8).
        _textEditor: null,
        _textEditorDestroyed: false,

        init() {
            const root = this.$el;
            // Read here rather than passed in the config: the x-data expression
            // has to stay the same across Livewire morphs, or Alpine
            // re-initialises the component. Runs before x-modelable takes over,
            // so a bound model still wins.
            this.editorValue = root.getAttribute('data-value') ?? '';

            Promise.all([import(config.module), loadStylesheet(config.style)])
                .then(([module]) => {
                    if (this._textEditorDestroyed || !root.isConnected) return;

                    this._textEditor = module.mount(
                        root,
                        { modules: config.modules ?? null, labels: config.labels ?? {} },
                        {
                            get: () => this.editorValue,
                            set: (value) => {
                                this.editorValue = value;
                            },
                            watch: (callback) => this.$watch('editorValue', callback),
                        },
                    );
                })
                .catch((error) => {
                    console.error('[tedi:text-editor] could not load the editor module', error);
                });
        },

        destroy() {
            this._textEditorDestroyed = true;
            this._textEditor?.destroy();
            this._textEditor = null;
        },
    };
}
