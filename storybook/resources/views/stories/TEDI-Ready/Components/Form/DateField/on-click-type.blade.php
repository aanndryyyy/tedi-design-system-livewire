@storybook([
    'name' => 'On Click Type',
    'order' => 7,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
<tedi:row :gap="3" :cols="2">
    <tedi:col>
        <tedi:text as="p">Calendar button is clickable</tedi:text>
        <livewire:date-field-state label="Kuupäev" :field="['inputId' => 'date-trigger-button', 'calendarTrigger' => 'button']" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Input is clickable</tedi:text>
        <livewire:date-field-state label="Kuupäev" :field="['inputId' => 'date-trigger-input', 'calendarTrigger' => 'input']" />
    </tedi:col>
</tedi:row>
