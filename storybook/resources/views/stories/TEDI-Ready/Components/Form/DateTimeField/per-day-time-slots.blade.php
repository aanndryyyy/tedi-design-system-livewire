@storybook([
    'name' => 'Per-day time slots',
    'order' => 7,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.65.80?node-id=9938-87564&m=dev',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
{{-- Upstream's `(date) => string[]`: Sunday, Saturday and the weekdays offer different slots. --}}
<livewire:date-time-field-state label="Kuupäev" :field="[
    'inputId' => 'date-time-per-day',
    'placeholder' => 'pp.kk.aaaa tt:mm',
    'availableTimesByWeekday' => [
        0 => ['10:00', '11:00', '12:00'],
        6 => ['09:00', '10:00', '11:00', '12:00', '13:00'],
        'default' => ['08:30', '09:30', '10:30', '11:30', '13:00', '14:00', '15:00'],
    ],
    'timeGridVariant' => 'button',
]" />
