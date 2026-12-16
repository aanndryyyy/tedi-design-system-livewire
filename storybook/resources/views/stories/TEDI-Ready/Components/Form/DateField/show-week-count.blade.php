@storybook([
    'name' => 'Show Week Count',
    'order' => 10,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
<livewire:date-field-state
    label="Kuupäev"
    :feedback="['text' => 'ISO nädalanumbrid kuvatakse vasakul.']"
    :field="['inputId' => 'date-week-count', 'showWeekNumbers' => true, 'open' => true]"
/>
