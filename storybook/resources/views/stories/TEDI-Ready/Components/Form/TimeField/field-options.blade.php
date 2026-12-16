@storybook([
    'name' => 'Field Options',
    'order' => 4,
    'status' => 'subset',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/time-field-state.blade.php. --}}
<tedi:row :cols="3">
    <tedi:col>
        <tedi:row :cols="1" :gap-y="3">
            <tedi:col>
                <tedi:text as="p">Default time field</tedi:text>
                <livewire:time-field-state label="Aeg" :field="['inputId' => 'opts-default']" />
            </tedi:col>
            <tedi:col>
                <tedi:text as="p">Time field with hint</tedi:text>
                <livewire:time-field-state label="Aeg" :feedback="['text' => 'Vihjetekst', 'type' => 'hint']" :field="['inputId' => 'opts-hint']" />
            </tedi:col>
        </tedi:row>
    </tedi:col>
</tedi:row>
