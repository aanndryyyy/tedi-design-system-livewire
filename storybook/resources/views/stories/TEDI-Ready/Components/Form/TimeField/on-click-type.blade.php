@storybook([
    'name' => 'On Click Type',
    'order' => 6,
    'status' => 'subset',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/time-field-state.blade.php. --}}
<tedi:row :cols="1" :gap-y="3">
    <tedi:col>
        <tedi:text as="p">Clock button is clickable</tedi:text>
        <livewire:time-field-state label="Aeg" :field="['inputId' => 'trigger-button', 'value' => '03:03', 'pickerTrigger' => 'button']" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Input is clickable</tedi:text>
        <livewire:time-field-state label="Aeg" :field="['inputId' => 'trigger-input', 'value' => '03:03', 'pickerTrigger' => 'input']" />
    </tedi:col>
</tedi:row>
