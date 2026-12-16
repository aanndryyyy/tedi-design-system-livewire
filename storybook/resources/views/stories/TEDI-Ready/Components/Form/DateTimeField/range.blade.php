@storybook([
    'name' => 'Range',
    'order' => 3,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.45.70?node-id=7895-221619&m=dev',
    'args' => [],
    'argTypes' => [],
])

{{-- Range renders two calendars side by side and a time picker per end. --}}
{{-- The popup's state (open, value, step, month) lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
<livewire:date-time-field-state :field="[
    'inputId' => 'date-time-range',
    'mode' => 'range',
    'value' => ['from' => '2026-01-01 10:00', 'to' => '2026-01-05 18:00'],
    'open' => true,
]" />
