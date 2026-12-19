{{--
    TEDI File Dropzone (TEDI-Ready) — DOCUMENTED SUBSET.
    Port of angular/src/tedi/components/form/file-dropzone/
    {file-dropzone.component.ts,html}, file-dropzone.types.ts,
    file-dropzone-file.directive.ts, file-upload/upload-results.ts and
    utils/file.util.ts (Angular 11.0.0).

    Replaces the community dropzone at this tag; that one is deprecated
    upstream and lives on as `<tedi:community-file-dropzone>`.

    Angular's selector is the element `tedi-file-dropzone`, so per
    CONVENTIONS.md §4 the root is that literal element with the host classes
    `tedi-file-dropzone` and `--disabled`. The zone is a `role="button"` div
    (Enter / Space open the picker), and the input after it is hidden and out
    of the tab order, as upstream.

    `{{ $attributes }}` sits on the hidden native `<input type="file">`, not the
    root, so `wire:model` binds the control (CONVENTIONS.md §6), as in
    file-upload.blade.php. A consumer `class` therefore lands on the input too:
    wrap the dropzone to style it. A plain `id` is taken as `input-id`. A
    consumer `aria-describedby` is merged onto the zone before the error /
    success / hint ids (upstream's `controlDescribedBy()`). Do not put
    `required` on the input: a hidden invalid control blocks a native submit.
    Use the `required` prop, which joins the zone's name as upstream (ARIA
    gives a button no `aria-required`), and mark the label required: with
    `app.debug` on, the behaviour warns in the console when a required zone's
    `tedi:form.label` has no asterisk, as upstream does in dev mode.

    `zone-class` (Angular 11's `zoneClass`) puts classes on the drop zone
    alone, not its file list or messages: to make the zone narrower while the
    files keep the full width.

    THE FILE LIST IS SERVER STATE, as in `tedi:file-upload`. Upstream's
    `files` is a two-way `model()` and a ControlValueAccessor; here it is
    rendered by Blade from `:files`: with `wire:model` on the input, Livewire
    uploads on change and your component renders the result back. Each entry
    has upstream's FileDropzoneFile fields:

        ['name' => 'a.pdf', 'id' => …, 'size' => 1200, 'isValid' => false,
         'error' => 'Fail on liiga suur', 'isLoading' => false,
         'removeAttributes' => ['wire:click' => "removeFile('a.pdf')"]]

    Rejected entries (`isValid => false`, or since Angular 11 any entry
    carrying an `error`) are listed first, in their order, then the rest, as
    upstream's `fileRows()`. Clearing `isLoading` on a later render announces
    the file as uploaded, or as failed when it is rejected by then; files are
    followed by `id`, else by `name` (with `size` and `lastModified` when
    names repeat). `size` is shown with
    `show-file-size`, formatted by `Tedi::formatFileSize()` (upstream's
    `formatFileSize()`, file.util.ts). `removeAttributes` is this port's: it is
    forwarded to the row's remove button, because removing a file is the
    server's job here (upstream's `fileRemove` output has no equivalent,
    CONVENTIONS.md §7 item 2). `isLoading` is carried for a `file-template`;
    the built-in row ignores it, as upstream's does.

    THE SELECTION PIPELINE RUNS ON THE CLIENT (`tediFileDropzone`,
    resources/js/src/file-dropzone.js): duplicates (`skip` / `rename` /
    `replace`), the `accept` / `max-size` / `validator` checks, appending or
    replacing `input.files`, drag and drop into the input, the rejection
    summary or the kept rejected rows, announcements, and focus after a
    removal. See that file's header. A single-file zone treats
    `duplicates="rename"` as `skip` (Angular 11). Under `wire:model` a multiple zone sends
    only the new files (Livewire 4 appends each multiple upload to the bound
    array), so `duplicates="replace"` cannot drop the listed namesake there:
    do it on the server. Server validation still decides: the
    client checks are a convenience. The dropzone needs the bundle
    (`@tediScripts`): without it the zone cannot open the picker.

    `validator` is a JavaScript expression, exactly as file-upload's: Alpine
    evaluates it with `file` in scope and calls a function result with the
    file. It must never contain user input, and needs Alpine's non-CSP build.

    `file-template` stands in for upstream's `tediFileDropzoneFile`
    directive: a PHP callable `fn (array $file, array $row)` returning an
    Htmlable (or text, escaped) that replaces the attachment inside each row's
    `<li>`. `$row` carries upstream's context: `removeLabel`, `removeIcon`,
    `disabled`, and `removeAttributes` — a ComponentAttributeBag holding the
    entry's `removeAttributes` plus this port's click hook, to spread on the
    row's remove control (`:attributes="$row['removeAttributes']"`). The
    ordering stays with the dropzone. Kept rejected rows the client adds are
    always the built-in attachment: a PHP callable cannot run in the browser.

    Kept rejected rows and the rejection summary clear when the server list
    goes from some files to none (upstream's `writeValue([])`), not on every
    server render: a server reset of an already-empty list leaves them.
    A server row with no `removeAttributes` has nothing to remove it, so its
    button does nothing.

    NOT PORTED: the ControlValueAccessor / Validator (`rejectedFiles`),
    touched tracking, and the `fileRemove` / `filesChange` outputs.
    `keep-rejected-files` in a single-file zone: upstream lets a rejected file
    take the one slot, which the client cannot do to server state, so such a
    zone discards and summarises instead. Upstream clears `input.value` after
    each selection so the same file can be picked again; here the input is the
    value, so it is kept (picking it again is a skipped duplicate).

    CLASSES WITH NO RULE (CONVENTIONS.md §4): upstream's
    `tedi-file-dropzone__icon` (the zone's icon) and
    `tedi-file-dropzone__instructions` (its text) are dropped; the vendored
    SCSS styles neither. `tedi-file-dropzone__file` on each row is kept
    although it has no rule either: it is the hook upstream's (and this
    port's) focus restoration finds the rows by. It is on IntegrityTest's
    `$deadUpstream` list.

    `input-id` falls back to `Tedi::id('tedi-file-dropzone')` rather than
    upstream's module counter; the instructions, required, error, success and
    hint ids derive from it exactly as upstream.
--}}
@props([
    /** Files held by the dropzone: arrays with `name`, and optional `id`, `size`, `isValid`, `error`, `isLoading`, `removeAttributes`. Rendered server-side. */
    'files' => [],
    /** Id of the file input, generated when not set. A `label` whose `for` matches names the zone. */
    'inputId' => null,
    /** `name` attribute of the file input. */
    'name' => null,
    /** The sentence inside the dropzone, falling back to the translated `file-dropzone.instructions`. Not the field's label. */
    'instructions' => null,
    /** Announces the field as required (the word joins the zone's name). Mark the label required too for the asterisk. */
    'required' => false,
    /** Allowed file types as comma-separated extensions and MIME types (`.pdf`, `image/*`). Checked on selection; validate on the server too. */
    'accept' => null,
    /** Largest accepted file size, in bytes. 0 is a limit. Checked on selection; validate on the server too. */
    'maxSize' => null,
    /** JavaScript expression checked for each selected file (`file` in scope; a function result is called with it), returning the rejection message or nothing. Never put user input in it. */
    'validator' => null,
    /** Whether more than one file can be held. Null follows `upload-folder`. */
    'multiple' => null,
    /** Lists rejected files, each with its own reason, instead of discarding them and summarising. Multiple zones only. */
    'keepRejectedFiles' => false,
    /** skip|rename|replace — what a file the list already holds does when picked again. */
    'duplicates' => 'skip',
    /** Lets the user pick a whole folder (`webkitdirectory`); turns `multiple` on unless it is set. */
    'uploadFolder' => false,
    /** Summarises the allowed types and maximum size in the hint. */
    'showRestrictions' => true,
    /** Shows each file's size next to its name. */
    'showFileSize' => false,
    /** Class names for the drop zone alone, not its file list or messages. */
    'zoneClass' => null,
    /** Guidance of your own, shown after the allowed types and maximum size. */
    'hint' => null,
    /** An error of your own, joined after the dropzone's own rejection message. Marks the zone invalid. */
    'error' => null,
    /** A success message, shown only while the dropzone has no error. */
    'success' => null,
    'disabled' => false,
    /** Marks the dropzone as invalid, on top of `error` and rejected files. */
    'invalid' => false,
    /** PHP callable `fn (array $file, array $row)` returning the row content (Htmlable). Replaces the built-in attachment. */
    'fileTemplate' => null,
])

@php
    // A plain `id` is read as `input-id`: every derived id has to agree with it.
    $inputId = $inputId ?? $attributes->get('id') ?? \Tedi\Livewire\Tedi::id('tedi-file-dropzone');
    $disabled = (bool) $disabled;
    $required = (bool) $required;
    // Own `multiple` wins; unset, a folder upload implies it.
    $isMultiple = $multiple === null || $multiple === '' ? (bool) $uploadFolder : (bool) $multiple;
    $duplicates = in_array($duplicates, ['skip', 'rename', 'replace'], true) ? $duplicates : 'skip';

    $files = array_values($files ?? []);
    // isRejectedFile(): marked invalid, or carrying an error (Angular 11).
    $isRejected = fn ($file) => ($file['isValid'] ?? null) === false || filled($file['error'] ?? null);
    // fileRows(): rejected files lead the list, each group in its own order.
    $rows = array_merge(
        array_values(array_filter($files, $isRejected)),
        array_values(array_filter($files, fn ($file) => ! $isRejected($file))),
    );

    $errorText = filled($error) ? (string) $error : null;
    $isInvalid = (bool) $invalid || $errorText !== null;
    $successText = ! $isInvalid && filled($success) ? (string) $success : null;
    $isValid = $successText !== null;

    $resolvedInstructions = filled($instructions) ? $instructions : __('tedi::tedi.file-dropzone.instructions');

    // hintText(): the restrictions, then `hint`; a max size of 0 still counts.
    $hintText = implode('. ', array_filter([
        $showRestrictions && filled($accept) ? __('tedi::tedi.file-upload.accept').' '.str_replace(',', ', ', $accept) : null,
        $showRestrictions && is_numeric($maxSize) ? __('tedi::tedi.file-upload.max-size').' '.\Tedi\Livewire\Tedi::formatFileSize($maxSize) : null,
        filled($hint) ? $hint : null,
    ])) ?: null;

    $ids = [
        'instructions' => $inputId.'-instructions',
        'required' => $inputId.'-required',
        'error' => $inputId.'-error',
        'success' => $inputId.'-success',
        'hint' => $inputId.'-hint',
    ];

    $ownDescribedBy = preg_split('/\s+/', trim((string) $attributes->get('aria-describedby', '')), -1, PREG_SPLIT_NO_EMPTY);
    $describedBy = array_values(array_unique(array_merge($ownDescribedBy, array_filter([
        $errorText !== null ? $ids['error'] : null,
        $successText !== null ? $ids['success'] : null,
        $hintText !== null ? $ids['hint'] : null,
    ]))));

    $removeWord = __('tedi::tedi.remove');

    // Our handler and a consumer's `x-on:click` / `@click` both run, as in
    // file-upload.blade.php.
    $withClick = function ($attributes, string $own): array {
        $attributes = $attributes instanceof \Illuminate\View\ComponentAttributeBag ? $attributes->getAttributes() : (array) $attributes;
        $clicks = array_values(array_filter([$attributes['x-on:click'] ?? null, $attributes['@click'] ?? null]));
        unset($attributes['x-on:click'], $attributes['@click']);

        return ['x-on:click' => implode('; ', array_merge([$own], $clicks))] + $attributes;
    };

    $rowFor = function (array $file) use ($isRejected, $removeWord, $disabled, $withClick, $showFileSize) {
        $name = (string) ($file['name'] ?? '');

        return [
            'name' => $name,
            'removeLabel' => $removeWord.' '.$name,
            'removeIcon' => $isRejected($file) ? 'close' : 'delete',
            'disabled' => $disabled,
            'size' => $showFileSize && is_numeric($file['size'] ?? null) ? \Tedi\Livewire\Tedi::formatFileSize($file['size']) : null,
            // Without removeAttributes nothing removes the row (the list is
            // server state), so the button announces and refocuses nothing.
            'removeAttributes' => new \Illuminate\View\ComponentAttributeBag(
                empty($file['removeAttributes'])
                    ? []
                    : $withClick($file['removeAttributes'], 'fileRemoved('.\Illuminate\Support\Js::from($name).', $event)')
            ),
        ];
    };

    $renderTemplate = function ($value) {
        return $value instanceof \Illuminate\Contracts\Support\Htmlable ? $value->toHtml() : e((string) ($value ?? ''));
    };

    // Count-worded strings are choice strings in en/et: both forms go to the
    // browser, which knows the count (as file-upload.blade.php).
    $choice = fn (string $key) => [
        trans_choice('tedi::tedi.file-upload.'.$key, 1, ['count' => ':count', 'files' => ':files']),
        trans_choice('tedi::tedi.file-upload.'.$key, 2, ['count' => ':count', 'files' => ':files']),
    ];
    [$added, $addedPlural] = $choice('added');
    [$extensionRejected, $extensionRejectedPlural] = $choice('extension-rejected');
    [$sizeRejected, $sizeRejectedPlural] = $choice('size-rejected');
    [$duplicatesSkipped, $duplicatesSkippedPlural] = $choice('duplicates-skipped');
    [$uploaded, $uploadedPlural] = $choice('uploaded');

    $alpine = \Illuminate\Support\Js::from([
        'inputId' => $inputId,
        'multiple' => $isMultiple,
        'accept' => filled($accept) ? (string) $accept : null,
        'maxSize' => is_numeric($maxSize) ? $maxSize + 0 : null,
        'keepRejectedFiles' => (bool) $keepRejectedFiles,
        'duplicates' => $duplicates,
        'validator' => filled($validator) ? (string) $validator : null,
        'required' => $required,
        'warnRequired' => $required && (bool) config('app.debug'),
        'labels' => [
            'added' => $added,
            'addedPlural' => $addedPlural,
            'extensionRejected' => $extensionRejected,
            'extensionRejectedPlural' => $extensionRejectedPlural,
            'sizeRejected' => $sizeRejected,
            'sizeRejectedPlural' => $sizeRejectedPlural,
            'duplicatesSkipped' => $duplicatesSkipped,
            'duplicatesSkippedPlural' => $duplicatesSkippedPlural,
            'removed' => __('tedi::tedi.file-upload.removed'),
            'singleFileKept' => __('tedi::tedi.file-dropzone.single-file-kept'),
            'fileRejectedExtension' => __('tedi::tedi.file-dropzone.file-rejected-extension'),
            'fileRejectedSize' => __('tedi::tedi.file-dropzone.file-rejected-size'),
            'remove' => $removeWord,
            'uploaded' => $uploaded,
            'uploadedPlural' => $uploadedPlural,
            'uploadFailed' => __('tedi::tedi.file-upload.upload-failed', ['file' => ':file']),
        ],
    ]);

    // What the behaviour combines its own state with, refreshed by every morph.
    $clientState = json_encode([
        'count' => count($files),
        'invalidCount' => count(array_filter($files, $isRejected)),
        'names' => array_map(fn ($file) => (string) ($file['name'] ?? ''), $files),
        // What upload-results.js follows the files by, and their upload state.
        'files' => array_map(fn ($file) => array_filter([
            'id' => $file['id'] ?? null,
            'name' => isset($file['name']) ? (string) $file['name'] : null,
            'size' => $file['size'] ?? null,
            'lastModified' => $file['lastModified'] ?? null,
            'isLoading' => (bool) ($file['isLoading'] ?? false),
            'isValid' => $file['isValid'] ?? null,
            'error' => filled($file['error'] ?? null) ? (string) $file['error'] : null,
        ], fn ($value) => $value !== null), $files),
        'error' => $errorText,
        'success' => $successText !== null,
        'hint' => $hintText !== null,
        'invalid' => $isInvalid,
        'disabled' => $disabled,
        'describedBy' => $ownDescribedBy,
    ]);
@endphp

<tedi-file-dropzone @class([
    'tedi-file-dropzone',
    'tedi-file-dropzone--disabled' => $disabled,
]) x-data="tediFileDropzone({{ $alpine }})">
    <div
        x-ref="zone"
        role="button"
        @class([
            'tedi-file-dropzone__zone',
            $zoneClass => filled($zoneClass),
            'tedi-file-dropzone__zone--invalid' => $isInvalid,
            'tedi-file-dropzone__zone--valid' => $isValid,
        ])
        x-bind:class="{ 'tedi-file-dropzone__zone--drop-over': isDragActive }"
        tabindex="{{ $disabled ? -1 : 0 }}"
        @if ($disabled) aria-disabled="true" @endif
        @if ($isInvalid) aria-invalid="true" @endif
        @if ($describedBy !== []) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
        x-on:click="openPicker()"
        x-on:keydown="handleKeydown($event)"
        x-on:dragenter="handleDragEnter($event)"
        x-on:dragover="handleDragOver($event)"
        x-on:dragleave="handleDragLeave()"
        x-on:drop="handleDrop($event)"
    >
        <tedi:icon name="attach_file" :size="24" color="inherit" />
        <span id="{{ $ids['instructions'] }}">{{ $resolvedInstructions }}</span>
        @if ($required)
            <span class="sr-only" id="{{ $ids['required'] }}">{{ __('tedi::tedi.file-dropzone.required') }}</span>
        @endif
    </div>

    <input
        type="file"
        tabindex="-1"
        aria-hidden="true"
        @if ($isMultiple) multiple @endif
        @if ($uploadFolder) webkitdirectory @endif
        @disabled($disabled)
        x-ref="input"
        @if (filled($consumerChange = implode('; ', array_filter([$attributes->get('x-on:change'), $attributes->get('@change')]))))
        x-on:change="{{ $consumerChange }}"
        @endif
        {{ $attributes->except(['aria-describedby', 'id', 'x-on:change', '@change'])->class(['tedi-file-dropzone__input'])->merge(array_filter([
            'id' => $inputId,
            'name' => filled($name) ? $name : null,
            'accept' => filled($accept) ? $accept : null,
        ])) }}
    />

    @if ($errorText !== null)
        <tedi:feedback-text :id="$ids['error']" :text="$errorText" type="error" />
    @elseif ($successText !== null)
        <tedi:feedback-text :id="$ids['success']" :text="$successText" type="valid" />
    @endif

    @if ($hintText !== null)
        <tedi:feedback-text :id="$ids['hint']" :text="$hintText" />
    @endif

    @if ($rows !== [])
        <ul class="tedi-file-dropzone__files" role="list" aria-label="{{ __('tedi::tedi.file-dropzone.selected-files') }}">
            @foreach ($rows as $file)
                @php $row = $rowFor($file); @endphp
                <li class="tedi-file-dropzone__file">
                    @if ($fileTemplate !== null)
                        {!! $renderTemplate($fileTemplate($file, $row)) !!}
                    @else
                        <tedi:attachment
                            :name="$row['name']"
                            :file-size="$row['size']"
                            :error="filled($file['error'] ?? null) ? $file['error'] : null"
                            :invalid="$isRejected($file)"
                        >
                            <x-slot:actions>
                                {{-- The tooltip repeats the aria-label on screen only, so the
                                     trigger is non-interactive: no aria-describedby. --}}
                                <tedi:tooltip>
                                    <tedi:tooltip-trigger :interactive="false">
                                        <tedi:button
                                            variant="neutral"
                                            icon-only
                                            :disabled="$disabled"
                                            :aria-label="$row['removeLabel']"
                                            :attributes="$row['removeAttributes']"
                                        ><tedi:icon :name="$row['removeIcon']" :size="18" color="inherit" /></tedi:button>
                                    </tedi:tooltip-trigger>
                                    <tedi:tooltip-content>{{ $row['removeLabel'] }}</tedi:tooltip-content>
                                </tedi:tooltip>
                            </x-slot:actions>
                        </tedi:attachment>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Inert prototypes for the client-side pipeline, and the server state
         it combines with (see the header). --}}
    <template x-ref="prototypes" data-state="{{ $clientState }}">
        <ul class="tedi-file-dropzone__files" role="list" aria-label="{{ __('tedi::tedi.file-dropzone.selected-files') }}" data-prototype="list"></ul>
        <li class="tedi-file-dropzone__file" data-prototype="row">
            <tedi:attachment name="" error="-">
                <x-slot:actions>
                    <tedi:tooltip>
                        <tedi:tooltip-trigger :interactive="false">
                            <tedi:button
                                variant="neutral"
                                icon-only
                                :disabled="$disabled"
                                aria-label=""
                                data-remove-label
                                x-on:click="removeRejected($event)"
                            ><tedi:icon name="close" :size="18" color="inherit" /></tedi:button>
                        </tedi:tooltip-trigger>
                        <tedi:tooltip-content data-remove-label></tedi:tooltip-content>
                    </tedi:tooltip>
                </x-slot:actions>
            </tedi:attachment>
        </li>
        <tedi:feedback-text data-prototype="error" :id="$ids['error']" text="" type="error" />
    </template>
</tedi-file-dropzone>
