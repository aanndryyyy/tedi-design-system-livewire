@storybook([
    'name' => 'Enable Calendar False',
    'order' => 18,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
<livewire:date-field-state
    label="Kuupäev"
    :feedback="['text' => 'Ainult käsitsi sisestus — valija puudub.']"
    :field="['inputId' => 'date-no-calendar', 'enableCalendar' => false, 'placeholder' => 'pp.kk.aaaa']"
/>
