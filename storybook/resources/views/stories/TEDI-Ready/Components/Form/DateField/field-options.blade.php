@storybook([
    'name' => 'Field Options',
    'order' => 4,
    'status' => 'subset',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
<tedi:row :cols="1" :gap="3">
    <tedi:col>
        <tedi:text as="p">Default date field</tedi:text>
        <livewire:date-field-state label="Kuupäev" :field="['inputId' => 'date-opt-default']" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Date field with helper text</tedi:text>
        <livewire:date-field-state label="Kuupäev" :feedback="['text' => 'pp.kk.aaaa', 'type' => 'hint']" :field="['inputId' => 'date-opt-hint', 'placeholder' => 'pp.kk.aaaa']" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Date field with quick-select shortcuts</tedi:text>
        <livewire:date-field-state label="Kuupäev" :shortcuts="true" :field="['inputId' => 'date-opt-shortcuts']" />
    </tedi:col>
</tedi:row>
