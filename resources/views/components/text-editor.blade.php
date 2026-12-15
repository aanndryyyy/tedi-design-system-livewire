{{--
    TEDI Text editor (community).
    Port of angular/src/community/text-editor/text-editor.component.{ts,html}
    (Angular 10.1.0-rc.4), which wraps Quill 2 through ngx-quill.

    The editor is Quill 2 itself, loaded on demand. Angular ships it from a
    separate entry point so an app without the editor never installs Quill;
    here it is a separate file. `dist/tedi.js` carries only the
    `tediTextEditor` loader (resources/js/src/text-editor.js). The first
    time Alpine initialises one of these, it imports the ES module
    `dist/tedi-text-editor.js` (Quill + this component's behaviour, from
    resources/js/text-editor.js) and loads `dist/tedi-text-editor.css`
    (Quill's Snow theme, which includes its core sheet — upstream asks apps to
    load both globally). Their URLs are rendered here with `Tedi::asset()`, so
    they follow `config('tedi.asset_path')` like `@tediScripts` does. A page
    without an editor downloads neither. TEDI's own styles for the editor
    (the vendored text-editor.component.scss) are in `dist/tedi.css`.

    Markup: the host is the `<tedi-text-editor>` element, as upstream, and
    `<quill-editor>` inside it is ngx-quill's host, carrying
    `tedi-text-editor__editor` and its state modifiers. It holds the
    `[quill-editor-element]` Quill is built on, rendered as an empty editing
    area (`ql-container ql-snow` / `ql-editor`) so the box has its resting
    height before the module arrives; Quill then adds the toolbar before it.
    `<quill-editor>` is `wire:ignore`d so a Livewire morph never strips Quill's
    DOM; the live state reaches it through the root's `data-state` (JSON),
    which the module observes.

    VALUE BINDING. The value is Quill HTML, as upstream (ngx-quill's `html`
    format, `getSemanticHTML()`; an empty editor is `''`). `wire:model` /
    `x-model` go on the component: they land on the root, which carries
    `x-modelable="editorValue"` (filter and multiselect do the same). Only
    user edits write the value; a value set from outside replaces the contents
    without echoing back. Pass `:value` alongside `wire:model` for the first
    paint. With `name`, a hidden input carries the value for a plain form
    POST (a Blade extension; Angular has no native control here); it is
    `wire:ignore`d so a morph cannot reset it to a stale server value. The
    root never fires `change` or `blur`, so use plain `wire:model` or
    `wire:model.live.debounce.*`, not `.blur` / `.change`.

    The value is never written into the page as markup: it reaches Quill as
    data and goes through Quill's clipboard converter (an inert DOMParser
    document), as ngx-quill's `valueSetter` does. Without JS the editing area
    stays empty (the hidden input still submits the value).

    Divergences:

    * `ControlValueAccessor` / `FormFieldControl` are not ported
      (CONVENTIONS.md §7). `disabled` is an explicit prop (Angular reads the
      form control's state); `invalid` / `required` combine with the field
      context the same way they combine with the bound control upstream. The
      `touched` / `dirty` signals, `reset()` and `focus()` are not ported.
    * Inside `tedi:form-field` the editor registers as the field's control
      without `reset` (upstream's `clearButton = false`), and reports its
      visible text length as the character count (upstream's
      `characterCount`). The form field renders the counter once; this
      component's module updates its text and error state as the user types,
      and turns the editor invalid while the limit is exceeded.
    * `aria-describedby` written on the component goes on the editing area
      with the counter's id. The form field's feedback text id is not added
      automatically (upstream's `controlDescribedBy()`): pass it yourself.
    * `modules` is JSON (a PHP array), so Quill handlers and keyboard binding
      functions cannot be passed; `keyboard.bindings` entries set to `null`
      work. The Quill `format` stays `html`: ngx-quill's `text` / `json` /
      `object` formats are not exposed by the TEDI component either.
    * The editor needs `@tediScripts` (it is inert without it), and a browser
      with ES module `import()`.
--}}
@props([
    /** Editor contents as Quill HTML. */
    'value' => '',
    /** Id set on the editing area (`.ql-editor`). Required, as upstream. */
    'inputId' => null,
    /** Id of the element labelling the editor, usually your own label. */
    'ariaLabelledby' => null,
    /** Accessible name when there is no visible label. Ignored when `ariaLabelledby` is set. */
    'ariaLabel' => null,
    /** Forces the error state on. Combines with the wrapping form field's state. */
    'invalid' => false,
    /** Marks the editor as required for assistive technology (`aria-required`). */
    'required' => false,
    /** Disables the editor (Angular: the bound form control's disabled state). */
    'disabled' => false,
    /** Placeholder shown while the editor is empty. Not translated. */
    'placeholder' => '',
    /** Quill module configuration. Replaces the default toolbar rather than extending it. */
    'modules' => null,
    /** Rows the editing area rests at, and the fewest it can ever show. */
    'minRows' => 10,
    /** BLADE EXTENSION: name of a hidden input carrying the value, for a plain form POST. */
    'name' => null,
])

@php
    if (blank($inputId)) {
        throw new \InvalidArgumentException('tedi:text-editor requires an input-id (Angular: inputId = input.required()).');
    }

    $value = (string) ($value ?? '');

    // visibleTextLength(): the text a reader sees, markup stripped, entities as one character.
    $characterCount = mb_strlen(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    $context = \Tedi\Livewire\Tedi::fieldContext($__env, [
        'value' => $value,
        'disabled' => (bool) $disabled,
        'invalid' => (bool) $invalid,
        'characterCount' => $characterCount,
    ]);

    $isDisabled = (bool) $disabled || ($context['disabled'] ?? false);
    $isInvalid = (bool) $invalid || ($context['invalid'] ?? false);
    $characterLimit = $context['characterLimit'] ?? null;
    $counterId = $characterLimit !== null ? ($context['describedBy'][0] ?? null) : null;

    $describedBy = array_values(array_unique(array_merge(
        preg_split('/\s+/', trim((string) $attributes->get('aria-describedby', '')), -1, PREG_SPLIT_NO_EMPTY),
        $context['describedBy'] ?? [],
    )));

    // Re-read by the module whenever a Livewire morph changes it. `invalid`
    // leaves out an exceeded character limit: the module re-derives that half
    // as the user types.
    $state = [
        'inputId' => (string) $inputId,
        'ariaLabelledby' => $ariaLabelledby ?: null,
        'ariaLabel' => $ariaLabel ?: null,
        'describedBy' => $describedBy !== [] ? implode(' ', $describedBy) : null,
        'invalid' => (bool) $invalid || ($context['fieldInvalid'] ?? false),
        'required' => (bool) $required,
        'disabled' => $isDisabled,
        'placeholder' => (string) $placeholder,
        'characterLimit' => $characterLimit,
        'counterId' => $counterId,
    ];

    $labelKeys = [
        'bold', 'italic', 'underline', 'strike', 'blockquote', 'link', 'clean', 'color', 'background',
        'align.left', 'align.center', 'align.right', 'align.justify',
        'list.bullet', 'list.ordered', 'indent.increase', 'indent.decrease',
    ];
    $labels = [];
    foreach ($labelKeys as $key) {
        $labels['text-editor.'.$key] = __('tedi::tedi.text-editor.'.$key);
    }

    // No value in here: Alpine re-initialises a component whose x-data
    // attribute changes, and a Livewire morph would change it on every
    // round trip. The initial value goes in `data-value` instead.
    $config = [
        'module' => \Tedi\Livewire\Tedi::asset('tedi-text-editor.js'),
        'style' => \Tedi\Livewire\Tedi::asset('tedi-text-editor.css'),
        'modules' => $modules ?: null,
        'labels' => $labels,
    ];
@endphp

<tedi-text-editor
    {{ $attributes->except('aria-describedby')->class(['tedi-text-editor'])->style([
        '--_tedi-text-editor-min-rows: '.(int) $minRows,
    ])->merge([
        'data-state' => json_encode($state),
        'data-value' => $value,
    ]) }}
    x-data="tediTextEditor({{ \Illuminate\Support\Js::from($config) }})"
    x-modelable="editorValue"
>
    <quill-editor
        @class([
            'tedi-text-editor__editor',
            'tedi-text-editor__editor--disabled' => $isDisabled,
            'tedi-text-editor__editor--error' => $isInvalid,
        ])
        @if ($isDisabled) disabled="disabled" @endif
        wire:ignore
    >
        <div quill-editor-element class="ql-container ql-snow">
            <div
                @class(['ql-editor', 'ql-blank' => $value === ''])
                id="{{ $inputId }}"
                data-placeholder="{{ $placeholder }}"
            ></div>
        </div>
    </quill-editor>

    @if ($name)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}" x-bind:value="editorValue" @disabled($isDisabled) wire:ignore />
    @endif
</tedi-text-editor>
