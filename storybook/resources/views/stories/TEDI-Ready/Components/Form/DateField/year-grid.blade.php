@storybook([
    'name' => 'Year Grid',
    'order' => 12,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
{{-- Angular's custom formatDate shows the year alone: `display-format` is that pattern. --}}
<livewire:date-field-state
    label="Aasta"
    display-format="Y"
    :feedback="['text' => 'Vali aasta — väli näitab ainult aastanumbrit.']"
    :field="[
        'inputId' => 'date-year-grid',
        'monthYearSelectType' => 'grid',
        'selectionLevel' => 'years',
        'placeholder' => 'aaaa',
        'open' => true,
    ]"
/>
