@storybook([
    'name' => 'Dropdown',
    'order' => 8,
    'status' => 'subset',
])

{{--
    Angular's story also sets [closeOnSelect]="true"; that prop is runtime-only
    with no markup effect and is dropped (CONVENTIONS.md §7 item 2). The
    story's Livewire owner applies it: a picked time closes the list.
--}}
@php
    $slots = ['12:30', '13:00', '13:30', '14:00', '14:30'];
@endphp

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/time-field-state.blade.php. --}}
<tedi:row :cols="2" :gap="3">
    <tedi:col>
        <tedi:text as="p">Button trigger</tedi:text>
        <livewire:time-field-state label="Aeg" :close-on-select="true" :field="['inputId' => 'dropdown-picker-button', 'value' => '13:30', 'pickerVariant' => 'dropdown', 'timeSlots' => $slots, 'pickerTrigger' => 'button', 'open' => true]" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Input trigger (recommended for dropdown)</tedi:text>
        <livewire:time-field-state label="Aeg" :close-on-select="true" :field="['inputId' => 'dropdown-picker-input', 'value' => '13:30', 'pickerVariant' => 'dropdown', 'timeSlots' => $slots, 'pickerTrigger' => 'input', 'open' => true]" />
    </tedi:col>
</tedi:row>
