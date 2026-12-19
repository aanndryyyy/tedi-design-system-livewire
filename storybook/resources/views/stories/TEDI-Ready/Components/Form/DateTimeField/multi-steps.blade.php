@storybook([
    'name' => 'Multi steps',
    'order' => 4,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.65.80?node-id=9938-87564&m=dev',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
<livewire:date-time-field-state label="Kellaaeg" :field="[
    'inputId' => 'date-time-multi-step',
    'placeholder' => 'pp.kk.aaaa tt:mm',
    'layout' => 'multi-step',
    'availableTimes' => ['09:30', '10:00', '11:30', '15:30', '18:30', '20:30'],
    'timeGridVariant' => 'radio',
]" />
