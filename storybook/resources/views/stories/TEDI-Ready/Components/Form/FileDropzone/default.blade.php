@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
    'args' => [
        'inputId' => '',
        'name' => 'file-dropzone',
        'instructions' => '',
        'required' => false,
        'accept' => '',
        'maxSize' => '',
        'multiple' => '',
        'duplicates' => 'skip',
        'uploadFolder' => false,
        'keepRejectedFiles' => false,
        'showRestrictions' => true,
        'showFileSize' => false,
        'hint' => '',
        'error' => '',
        'success' => '',
        'disabled' => false,
        'invalid' => false,
    ],
    'argTypes' => [
        'inputId' => [
            'description' => 'Id of the file input, generated when not set.',
            'control' => 'text',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'name' => [
            'description' => '`name` attribute of the file input.',
            'control' => 'text',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'instructions' => [
            'description' => "The sentence inside the dropzone, falling back to the translated `file-dropzone.instructions`. Not the field's label.",
            'control' => 'text',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'required' => [
            'description' => 'Announces the field as required. The zone is a button, which ARIA gives no `aria-required`, so the word joins its accessible name — mark the `tedi:form.label` `required` too for the asterisk.',
            'control' => 'boolean',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'accept' => [
            'description' => 'Allowed file types as comma-separated extensions and MIME types (`.pdf`, `image/*`).',
            'control' => 'text',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'maxSize' => [
            'description' => 'Largest accepted file size, in bytes.',
            'control' => 'number',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'number']],
        ],
        'validator' => [
            'description' => 'A rule of your own for each selected file, returning the reason it is rejected or nothing to accept it.',
            'control' => false,
            'table' => ['category' => 'inputs', 'type' => ['summary' => '(file: File) => string | null | undefined']],
        ],
        'multiple' => [
            'description' => 'Whether more than one file can be held at a time. Left unset it follows `uploadFolder`, since a folder arrives as the files inside it.',
            'control' => 'boolean',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean | undefined'], 'defaultValue' => ['summary' => 'undefined (follows uploadFolder)']],
        ],
        'duplicates' => [
            'description' => 'What happens when a file the list already holds is picked again: `skip` leaves the list alone, `rename` keeps both, `replace` swaps them.',
            'control' => 'inline-radio',
            'options' => ['skip', 'rename', 'replace'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => '"skip" | "rename" | "replace"'], 'defaultValue' => ['summary' => '"skip"']],
        ],
        'uploadFolder' => [
            'description' => 'Lets the user pick a whole folder, which the browser hands over as the files inside it — so this turns `multiple` on unless you set it yourself.',
            'control' => 'boolean',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'keepRejectedFiles' => [
            'description' => 'Keeps rejected files in the list, each carrying its own reason, instead of discarding them and summarising every rejection under the dropzone.',
            'control' => 'boolean',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'showRestrictions' => [
            'description' => 'Whether the allowed types and maximum size are summarised in the hint below the dropzone.',
            'control' => 'boolean',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']],
        ],
        'showFileSize' => [
            'description' => "Whether each file's size is shown next to its name.",
            'control' => 'boolean',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'hint' => [
            'description' => 'Guidance of your own, shown after the allowed types and maximum size.',
            'control' => 'text',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'error' => [
            'description' => "An error of your own, added to the dropzone's error text after its own rejection message.",
            'control' => 'text',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'success' => [
            'description' => 'A success message, shown only while the dropzone has no error.',
            'control' => 'text',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'disabled' => [
            'description' => 'Disables the dropzone.',
            'control' => 'boolean',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'invalid' => [
            'description' => 'Marks the dropzone as invalid, on top of the state derived from `error` and from rejected files.',
            'control' => 'boolean',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
    ],
])

{{--
    Angular's argTypes also list `files` (an object control) and the
    `fileRemove` / `filesChange` outputs: the list is server state here (see
    the component's docblock), and outputs are not ported. `validator` is
    documented without a control, as upstream; here it is a JavaScript
    expression string. The `disabled` / `invalid` descriptions drop upstream's
    mention of the reactive-forms state, which this port has no equivalent of.
--}}
<div style="max-width: 420px">
    <tedi:file-dropzone
        :input-id="$inputId ?: null"
        :name="$name ?: null"
        :instructions="$instructions ?: null"
        :required="(bool) $required"
        :accept="$accept ?: null"
        :max-size="is_numeric($maxSize) ? (int) $maxSize : null"
        :multiple="$multiple === '' ? null : (bool) $multiple"
        :duplicates="$duplicates ?: 'skip'"
        :upload-folder="(bool) $uploadFolder"
        :keep-rejected-files="(bool) $keepRejectedFiles"
        :show-restrictions="(bool) $showRestrictions"
        :show-file-size="(bool) $showFileSize"
        :hint="$hint ?: null"
        :error="$error ?: null"
        :success="$success ?: null"
        :disabled="(bool) $disabled"
        :invalid="(bool) $invalid"
    />
</div>
