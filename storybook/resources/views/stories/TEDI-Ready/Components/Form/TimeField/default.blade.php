@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.103.102?node-id=8769-68905&m=dev',
    'args' => [
        'inputId' => 'example-id',
        'formFieldSize' => 'default',
        'size' => '',
        'value' => '',
        'placeholder' => 'tt:mm',
        'required' => false,
        'invalid' => false,
        'disabled' => false,
        'formFieldClearable' => true,
        'clearable' => '',
        'pickerVariant' => 'scroll',
        'pickerTrigger' => 'button',
        'timeSlots' => ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30'],
        'columns' => 3,
        'minuteStep' => 1,
        'open' => false,
        'modal' => 'md',
        'fullscreen' => false,
    ],
    'argTypes' => [
        'inputId' => [
            'description' => 'Unique ID for label association and accessibility.',
            'control' => ['type' => 'text'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'string'],
            ],
        ],
        'value' => [
            'description' => 'Selected time in HH:mm format. Two-way bindable.',
            'control' => ['type' => 'text'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'string | null'],
                'defaultValue' => ['summary' => 'null'],
            ],
        ],
        'placeholder' => [
            'description' => 'Placeholder shown when the input is empty.',
            'control' => ['type' => 'text'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'string'],
            ],
        ],
        'required' => [
            'description' => 'Marks the input as required.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'invalid' => [
            'description' => "Manually mark the field as invalid. Sets `aria-invalid` on the input and triggers the form-field's invalid styling. Combines with the form-control validity state from reactive forms.",
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'disabled' => [
            'description' => 'Disables interaction. Combines with the form-control disabled state.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'size' => [
            'description' => "Overrides the wrapping `tedi-form-field`'s `size` for this field. Leave unset to inherit it — set `size` on the form field instead, so the label scales too. Use it for a standalone time field, where it defaults to `default`.",
            'control' => ['type' => 'radio'],
            'options' => ['', 'default', 'small'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'InputSize | undefined'],
                'defaultValue' => ['summary' => 'undefined'],
            ],
        ],
        'formFieldSize' => [
            'name' => 'size',
            'description' => 'Set on the wrapping `tedi-form-field` — the label and the time field scale together. The time field reads it unless its own `size` is set.',
            'control' => ['type' => 'radio'],
            'options' => ['default', 'small'],
            'table' => [
                'category' => 'Form Field inputs',
                'type' => ['summary' => 'InputSize'],
                'defaultValue' => ['summary' => 'default'],
            ],
        ],
        'clearable' => [
            'description' => "Overrides the wrapping `tedi-form-field`'s `clearable` for this field. Leave unset to inherit it — set `clearable` on the form field instead. Use it for a standalone time field, where it defaults to `true`.",
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'boolean | undefined'],
                'defaultValue' => ['summary' => 'undefined'],
            ],
        ],
        'formFieldClearable' => [
            'name' => 'clearable',
            'description' => 'Set on the wrapping `tedi-form-field`. Shows a clear button once the field has a value; set `false` to opt out. The time field reads it unless its own `clearable` is set.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Form Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'true'],
            ],
        ],
        'pickerVariant' => [
            'description' => 'Picker variant. `none` renders just the input with no picker UI.',
            'control' => ['type' => 'radio'],
            'options' => ['scroll', 'slots', 'dropdown', 'none'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'TimeFieldPickerVariant'],
                'defaultValue' => ['summary' => 'scroll'],
            ],
        ],
        'pickerTrigger' => [
            'description' => 'What opens the picker: only the icon (`button`) or also clicking the input (`input`).',
            'control' => ['type' => 'radio'],
            'options' => ['button', 'input'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'TimeFieldPickerTrigger'],
                'defaultValue' => ['summary' => 'button'],
            ],
        ],
        'timeSlots' => [
            'description' => 'Predefined HH:mm strings for the slots and dropdown variants.',
            'control' => ['type' => 'object'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'string[]'],
                'defaultValue' => ['summary' => '[]'],
            ],
        ],
        'columns' => [
            'description' => 'Grid columns for the slots variant.',
            'control' => ['type' => 'number'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'number'],
                'defaultValue' => ['summary' => '3'],
            ],
        ],
        'minuteStep' => [
            'description' => 'Minute step for the scroll variant — e.g. 5 renders 00, 05, 10…',
            'control' => ['type' => 'number'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'number'],
                'defaultValue' => ['summary' => '1'],
            ],
        ],
        'open' => [
            'description' => "Whether the picker is shown (the popover, or the modal below the `modal` breakpoint). Stands in for Angular's runtime open state, which a server render cannot hold.",
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'modal' => [
            'description' => 'Open the picker in a modal: `true` always, `false` never, breakpoint name (`sm | md | lg | xl`) means modal below that breakpoint.',
            'control' => ['type' => 'select'],
            'options' => [true, false, 'sm', 'md', 'lg', 'xl'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'TimeFieldModal', 'detail' => "boolean \nsm \nmd \nlg \nxl"],
                'defaultValue' => ['summary' => 'md'],
            ],
        ],
        'fullscreen' => [
            'description' => 'Render the picker modal fullscreen: `true` always, `false` never, breakpoint name (`sm | md | lg | xl`) means fullscreen below that breakpoint. Only applies when the picker opens as a modal. Accepted but inert in this port: the standalone `tedi:modal` has no fullscreen styles.',
            'control' => ['type' => 'select'],
            'options' => [true, false, 'sm', 'md', 'lg', 'xl'],
            'table' => [
                'category' => 'Time Field inputs',
                'type' => ['summary' => 'TimeFieldFullscreen', 'detail' => "boolean \nsm \nmd \nlg \nxl"],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
    ],
])

{{--
    Angular's argTypes also expose `useNativePicker` (a breakpoint prop,
    CONVENTIONS.md §7 item 1) and `closeOnSelect` (runtime only). Both are
    dropped rather than declared as inert controls (CONTRACT.md §5). `modal`
    is resolved in the browser by `tediTimeField`; `fullscreen` is declared
    but inert (see time-field.blade.php).

    `open` is added instead: the picker renders under an explicit prop,
    standing in for Angular's runtime open state. It seeds the story's
    Livewire owner (storybook/resources/views/livewire/time-field-state.blade.php),
    which holds the open state and the value from then on.
--}}
{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/time-field-state.blade.php. --}}
<livewire:time-field-state
    :form-field="['size' => $formFieldSize, 'clearable' => (bool) $formFieldClearable]"
    label="Aeg"
    :label-props="['size' => $formFieldSize, 'required' => (bool) $required]"
    :field="[
        'inputId' => $inputId,
        'value' => $value ?: null,
        'placeholder' => $placeholder ?: null,
        'required' => (bool) $required,
        'invalid' => (bool) $invalid,
        'disabled' => (bool) $disabled,
        'clearable' => filled($clearable) ? (bool) $clearable : null, // '' arrives as null (ConvertEmptyStringsToNull)
        'size' => $size ?: null,
        'pickerVariant' => $pickerVariant,
        'pickerTrigger' => $pickerTrigger,
        'timeSlots' => $timeSlots,
        'columns' => (int) $columns,
        'minuteStep' => (int) $minuteStep,
        'open' => (bool) $open,
        'modal' => $modal,
        'fullscreen' => $fullscreen,
    ]"
/>
