@storybook([
    'name' => 'Date constraints',
    'order' => 8,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.65.80?node-id=9938-87564&m=dev',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
<livewire:date-time-field-state label="Kuupäev" :field="[
    'inputId' => 'date-time-disable-past',
    'placeholder' => 'pp.kk.aaaa tt:mm',
    'disablePast' => true,
]" />
