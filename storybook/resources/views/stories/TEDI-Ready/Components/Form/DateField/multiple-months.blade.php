@storybook([
    'name' => 'Multiple Months',
    'order' => 11,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
<livewire:date-field-state
    label="Kuupäev"
    :feedback="['text' => 'Kaks kuud kuvatakse kõrvuti igal ekraanilaiusel.']"
    :field="['inputId' => 'date-multiple-months', 'numberOfMonths' => 2, 'open' => true]"
/>
