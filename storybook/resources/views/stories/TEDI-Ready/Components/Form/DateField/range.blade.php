@storybook([
    'name' => 'Range',
    'order' => 8,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{--
    Angular's `disablePast` is the `{ before: today }` matcher; this port's
    `min-date` is that matcher (strict, so today stays enabled), and it also
    disables the earlier months and years in the header dropdowns. The
    min/max field's limits are Angular's: two months ago (the 1st) … today.
    The start-only value is Angular's fixed reference date, 15.06.2026.
--}}
{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
<tedi:row :gap="3" :cols="2">
    <tedi:col>
        <tedi:text as="p">Default range</tedi:text>
        <livewire:date-field-state label="Vahemik" :field="['inputId' => 'range-default', 'mode' => 'range']" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Range with min/max limits</tedi:text>
        <livewire:date-field-state label="Vahemik" :field="[
            'inputId' => 'range-limits',
            'mode' => 'range',
            'minDate' => date('Y-m-d', mktime(0, 0, 0, (int) date('n') - 2, 1, (int) date('Y'))),
            'maxDate' => date('Y-m-d'),
        ]" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Start date only (no end selected)</tedi:text>
        <livewire:date-field-state label="Vahemik" :field="['inputId' => 'range-start-only', 'mode' => 'range', 'value' => ['from' => '2026-06-15', 'to' => null]]" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Past dates disabled</tedi:text>
        <livewire:date-field-state label="Vahemik" :field="['inputId' => 'range-disabled-past', 'mode' => 'range', 'minDate' => date('Y-m-d'), 'open' => true]" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Range with multiple months</tedi:text>
        <livewire:date-field-state label="Vahemik" :field="[
            'inputId' => 'range-multiple-months',
            'mode' => 'range',
            'numberOfMonths' => 2,
            'value' => ['from' => date('Y-m-05'), 'to' => date('Y-m-12')],
            'open' => true,
        ]" />
    </tedi:col>
</tedi:row>
