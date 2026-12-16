@storybook([
    'name' => 'With Footer',
    'order' => 13,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
<tedi:row :gap="3" :cols="2">
    <tedi:col>
        <livewire:date-field-state
            label="Kellaaeg"
            :field="['inputId' => 'date-footer-time', 'open' => true]"
            :footer="trim(view('story-partials.date-field.footer-time')->render())"
        />
    </tedi:col>
    <tedi:col>
        <livewire:date-field-state
            label="Kuupäev"
            :field="['inputId' => 'date-footer-save', 'open' => true]"
            :footer="trim(view('story-partials.date-field.footer-save')->render())"
        />
    </tedi:col>
</tedi:row>
