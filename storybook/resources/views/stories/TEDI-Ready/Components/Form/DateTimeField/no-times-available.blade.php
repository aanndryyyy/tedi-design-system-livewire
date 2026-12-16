@storybook([
    'name' => 'No Times Available',
    'order' => 5,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.45.70?node-id=7895-221619&m=dev',
    'args' => [
        'display' => '',
    ],
    'argTypes' => [
        'display' => ['control' => 'text'],
    ],
])

{{-- The popup's state (open, value, step, month) lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
{{-- An empty `available-times` falls back to the wheel, as upstream's does. --}}
<livewire:date-time-field-state :field="[
    'inputId' => 'date-time-no-times',
    'display' => $display,
    'timeVariant' => 'grid',
    'availableTimes' => [],
    'open' => true,
]" />
