@storybook([
    'name' => 'Custom Step',
    'order' => 9,
    'status' => 'subset',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/time-field-state.blade.php. --}}
<div style="max-width: 22rem;">
    <livewire:time-field-state label="Aeg" :field="['inputId' => 'scroll-picker-step', 'value' => '14:30', 'pickerVariant' => 'scroll', 'minuteStep' => 15, 'open' => true]" />
</div>
