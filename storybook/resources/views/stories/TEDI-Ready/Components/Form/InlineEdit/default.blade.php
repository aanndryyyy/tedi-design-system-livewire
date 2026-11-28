@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.106.103?node-id=65952-130950&m=dev',
    'args' => [
        'label' => 'Nimi',
        'displayValue' => 'Mari Maasikas',
        'placeholder' => 'Sisesta nimi',
        'size' => 'default',
        'readOnly' => false,
        'editIconPosition' => 'end',
        'fitContent' => false,
        'editing' => false,
        'disabled' => false,
        'invalid' => false,
        'closeOnEnter' => true,
        'closeOnEscape' => true,
        'closeOnBlur' => true,
    ],
    'argTypes' => [
        'displayValue' => [
            'description' => 'Text shown while not editing.',
            'control' => ['type' => 'text'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'placeholder' => [
            'description' => 'Shown in place of an empty value, in the muted colour.',
            'control' => ['type' => 'text'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'label' => [
            'description' => 'Required label for the read-mode button. Give the projected control its own accessible label.',
            'control' => ['type' => 'text'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'size' => [
            'description' => 'Row height and type scale.',
            'control' => ['type' => 'radio'],
            'options' => ['default', 'small'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'InlineEditSize'], 'defaultValue' => ['summary' => 'default']],
        ],
        'readOnly' => [
            'description' => 'Renders the value as plain text with no edit affordance, lined up with editable rows. For a block that is entirely read-only, use a text group instead.',
            'control' => ['type' => 'boolean'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'editIconPosition' => [
            'description' => 'Whether the edit icon sits at the row\'s trailing edge or straight after the value. Hidden while the row is invalid.',
            'control' => ['type' => 'radio'],
            'options' => ['end', 'inline'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'InlineEditIconPosition'], 'defaultValue' => ['summary' => 'end']],
        ],
        'fitContent' => [
            'description' => 'Sizes the row to its value instead of filling its container, so the row changes width when the editor opens.',
            'control' => ['type' => 'boolean'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'editing' => [
            'description' => 'Whether the control is shown. Initial state only in Blade (no two-way binding).',
            'control' => ['type' => 'boolean'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'disabled' => [
            'description' => 'Blocks entering edit mode and mutes the value.',
            'control' => ['type' => 'boolean'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'invalid' => [
            'description' => 'Puts the row and the projected control in the error state.',
            'control' => ['type' => 'boolean'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'closeOnEnter' => [
            'description' => 'Commits on Enter, except in a textarea or combobox, on a button or link, or with Shift held.',
            'control' => ['type' => 'boolean'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']],
        ],
        'closeOnEscape' => [
            'description' => 'Whether Escape exits edit mode and fires tedi-inline-edit:edit-cancel.',
            'control' => ['type' => 'boolean'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']],
        ],
        'closeOnBlur' => [
            'description' => 'Commits when focus leaves the editor. Dropdowns and pickers the editor links through aria-controls or aria-owns count as part of it; anywhere else, including back into a surrounding modal, commits.',
            'control' => ['type' => 'boolean'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']],
        ],
    ],
])

{{-- Upstream's column is `[width]="12" [md]="{ width: 3 }"`; breakpoint props
     are not ported (CONVENTIONS.md §7), so the base width applies. The story
     has no server state, so `sync-display` updates the read view on commit. --}}
<tedi:row cols="12">
    <tedi:col :width="12">
        <tedi:inline-edit
            :label="$label"
            :display-value="$displayValue"
            :placeholder="$placeholder"
            :size="$size"
            :read-only="(bool) $readOnly"
            :edit-icon-position="$editIconPosition"
            :fit-content="(bool) $fitContent"
            :editing="(bool) $editing"
            :disabled="(bool) $disabled"
            :invalid="(bool) $invalid"
            :close-on-enter="(bool) $closeOnEnter"
            :close-on-escape="(bool) $closeOnEscape"
            :close-on-blur="(bool) $closeOnBlur"
            sync-display
        >
            <x-slot:control>
                <tedi:text-field :value="$displayValue" :aria-label="$label ?: 'Nimi'" />
            </x-slot:control>
            @if ($invalid)
                <tedi:feedback-text text="Sisesta korrektne väärtus" type="error" />
            @endif
        </tedi:inline-edit>
    </tedi:col>
</tedi:row>
