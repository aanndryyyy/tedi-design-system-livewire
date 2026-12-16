@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.45.70?node-id=7895-221619&m=dev',
    'args' => [
        'display' => '01.01.2026 10:00',
        'placeholder' => 'pp.kk.aaaa hh:mm',
        'layout' => 'side-by-side',
        'mode' => 'single',
        'open' => true,
        'disabled' => false,
        'required' => false,
        'clearable' => true,
    ],
    'argTypes' => [
        'display' => [
            'control' => 'text',
            'description' => "Formatted text shown in the input (`dd.mm.yyyy HH:mm`). Seeds the story's value; from then on the text is derived from the value, as upstream's formatValue() does.",
        ],
        'placeholder' => ['control' => 'text'],
        'layout' => [
            'control' => 'radio',
            'options' => ['side-by-side', 'multi-step'],
            'description' => 'Controls how the calendar and time picker are arranged in the popup. Ignored in range mode, which has its own layout.',
            'table' => ['defaultValue' => ['summary' => 'side-by-side']],
        ],
        'mode' => [
            'control' => 'radio',
            'options' => ['single', 'range'],
            'description' => 'single picks one date and time; range picks a from/to pair, each with its own time picker.',
            'table' => ['defaultValue' => ['summary' => 'single']],
        ],
        'open' => [
            'control' => 'boolean',
            'description' => "Whether the popup starts open. It stands in for upstream's open state, which the story's Livewire owner then holds: the calendar icon, Escape and an outside press open and close it.",
        ],
        'disabled' => ['control' => 'boolean'],
        'required' => ['control' => 'boolean'],
        'clearable' => [
            'control' => 'boolean',
            'description' => 'Whether the field shows a clear button to reset the value. Disable it when the field is required or the value should not be cleared.',
            'table' => ['defaultValue' => ['summary' => 'true']],
        ],
    ],
])

{{-- The popup's state (open, value, step, month) lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
<livewire:date-time-field-state :field="[
    'inputId' => 'date-time-default',
    'display' => $display,
    'placeholder' => $placeholder,
    'layout' => $layout,
    'mode' => $mode,
    'open' => (bool) $open,
    'disabled' => (bool) $disabled,
    'required' => (bool) $required,
    'clearable' => (bool) $clearable,
]" />
