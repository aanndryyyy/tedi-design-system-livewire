@storybook([
    'name' => 'Value Type',
    'order' => 5,
    'status' => 'subset',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/time-field-state.blade.php. --}}
<tedi:row :cols="3">
    <tedi:col>
        <tedi:row :cols="1" :gap-y="3">
            <tedi:col>
                <tedi:text as="p">Empty</tedi:text>
                <livewire:time-field-state label="Aeg" :field="['inputId' => 'value-default']" />
            </tedi:col>
            <tedi:col>
                <tedi:text as="p">With placeholder</tedi:text>
                <livewire:time-field-state label="Aeg" :field="['inputId' => 'value-placeholder', 'placeholder' => 'tt:mm']" />
            </tedi:col>
            <tedi:col>
                <tedi:text as="p">With a value</tedi:text>
                <livewire:time-field-state label="Aeg" :field="['inputId' => 'value-set', 'value' => '13:00']" />
            </tedi:col>
        </tedi:row>
    </tedi:col>
</tedi:row>
