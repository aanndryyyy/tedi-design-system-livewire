@storybook([
    'name' => 'Multiple Tag Layout',
    'order' => 6,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

@php
    // Angular: six consecutive days from the fixed reference date 15.06.2026.
    // The tags are derived from them by the Livewire owner
    // (storybook/resources/views/livewire/date-field-state.blade.php).
    $values = ['2026-06-15', '2026-06-16', '2026-06-17', '2026-06-18', '2026-06-19', '2026-06-20'];
@endphp

{{--
    Angular measures the tag widths in JS to decide how many fit on one row.
    That measurement is an explicit `visible-tag-count` prop here
    (CONVENTIONS.md §5); leaving it unset renders every tag and keeps the
    `tedi-date-input--tags-measuring` state, which is Angular's first paint.
--}}
<tedi:row :cols="1" :gap="3">
    <tedi:col>
        <tedi:text as="p">Multiple rows (default)</tedi:text>
        <livewire:date-field-state
            label="Kuupäevad"
            :feedback="['text' => 'Tags wrap onto new lines and the field grows in height.']"
            :field="['inputId' => 'date-tags-wrap', 'mode' => 'multiple', 'multiRow' => true, 'value' => $values]"
        />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Single row</tedi:text>
        <livewire:date-field-state
            label="Kuupäevad"
            :feedback="['text' => 'Overflow collapses into a +N counter; narrow tags are truncated from the start.']"
            :field="['inputId' => 'date-tags-single', 'mode' => 'multiple', 'multiRow' => false, 'tagEllipsis' => 'start', 'visibleTagCount' => 2, 'value' => $values]"
        />
    </tedi:col>
</tedi:row>
