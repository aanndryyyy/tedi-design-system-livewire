@storybook([
    'name' => 'Date Constraints',
    'order' => 6,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.45.70?node-id=7895-221619&m=dev',
    'args' => [
        'display' => '',
    ],
    'argTypes' => [
        'display' => ['control' => 'text'],
    ],
])

{{-- Upstream's matcher machinery (minDate, disablePast, shouldDisableMonth, …)
     collapses into the flat disabled-days list the calendar already takes —
     the same ruling tedi:date-field documents. --}}
{{-- The popup's state (open, value, step, month) lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
<livewire:date-time-field-state :field="[
    'inputId' => 'date-time-constraints',
    'display' => $display,
    'currentMonth' => '2026-01-01',
    'disabledDays' => ['2026-01-02', '2026-01-03', '2026-01-06', '2026-01-07'],
    'open' => true,
]" />
