@storybook([
    'name' => 'Disabled Weekends',
    'order' => 9,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

@php
    // Angular passes a { dayOfWeek: [0, 6] } matcher. Matchers are JS predicates
    // with no server-side analogue, so the port precomputes the flat list of
    // 'Y-m-d' strings — a year either side of today, so the months the
    // chevrons move to are covered too.
    $weekends = [];
    $cursor = strtotime(date('Y-m-01').' -12 months');
    $end = strtotime(date('Y-m-01').' +13 months');
    for ($day = $cursor; $day < $end; $day = strtotime('+1 day', $day)) {
        if (in_array((int) date('w', $day), [0, 6], true)) {
            $weekends[] = date('Y-m-d', $day);
        }
    }
@endphp

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
<livewire:date-field-state
    label="Kuupäev"
    :feedback="['text' => 'Nädalavahetused ei ole valitavad.']"
    :field="['inputId' => 'date-weekends', 'disabledDays' => $weekends, 'open' => true]"
/>
