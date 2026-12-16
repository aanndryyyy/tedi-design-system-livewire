@storybook([
    'name' => 'Value Type',
    'order' => 5,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{--
    Angular derives the input text and the multiple-mode tags from the value via
    formatDate(); JS callables are not ported, so the formatted strings are the
    explicit `display` and `tags` props (CONVENTIONS.md §5), which the story's
    Livewire owner (storybook/resources/views/livewire/date-field-state.blade.php)
    derives from the value as Angular's default formatDate does. The values
    are Angular's fixed story dates: 18.06.2026 and 25.06.2026.
--}}
<tedi:row :cols="1" :gap="3">
    <tedi:col>
        <tedi:text as="p">Single date</tedi:text>
        <livewire:date-field-state label="Kuupäev" :field="['inputId' => 'date-vt-single', 'placeholder' => 'pp.kk.aaaa']" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Single date with a default value</tedi:text>
        <livewire:date-field-state label="Kuupäev" :field="['inputId' => 'date-vt-single-value', 'value' => '2026-06-18']" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Multiple dates</tedi:text>
        <livewire:date-field-state label="Kuupäevad" :field="['inputId' => 'date-vt-multiple', 'mode' => 'multiple', 'value' => ['2026-06-18', '2026-06-25']]" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Date range</tedi:text>
        <livewire:date-field-state label="Vahemik" :field="['inputId' => 'date-vt-range', 'mode' => 'range', 'value' => ['from' => '2026-06-18', 'to' => '2026-06-25']]" />
    </tedi:col>
</tedi:row>
