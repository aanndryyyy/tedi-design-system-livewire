@storybook([
    'name' => 'Predefined Time Slots',
    'order' => 7,
    'status' => 'subset',
])

@php
    $slots = ['09:30', '10:00', '11:30', '15:30', '18:30', '20:30'];
@endphp

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/time-field-state.blade.php. --}}
<tedi:row :cols="3" :gap="3">
    <tedi:col>
        <tedi:text as="p">Input trigger (recommended)</tedi:text>
        <livewire:time-field-state label="Aeg" :field="['inputId' => 'slots-picker-input', 'value' => '11:30', 'pickerVariant' => 'slots', 'timeSlots' => $slots, 'columns' => 3, 'pickerTrigger' => 'input', 'open' => true]" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Radio buttons (showSlotIndicator)</tedi:text>
        <livewire:time-field-state label="Aeg" :field="['inputId' => 'slots-picker-radio', 'value' => '11:30', 'pickerVariant' => 'slots', 'timeSlots' => $slots, 'columns' => 3, 'showSlotIndicator' => true, 'pickerTrigger' => 'input', 'open' => true]" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Button trigger</tedi:text>
        <livewire:time-field-state label="Aeg" :field="['inputId' => 'slots-picker-button', 'value' => '11:30', 'pickerVariant' => 'slots', 'timeSlots' => $slots, 'columns' => 3, 'pickerTrigger' => 'button', 'open' => true]" />
    </tedi:col>
</tedi:row>
