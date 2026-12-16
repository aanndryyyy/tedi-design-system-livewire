@storybook([
    'name' => 'Disabled Matchers',
    'order' => 8,
    'status' => 'subset',
    'args' => [],
])

@php
    // The Angular story passes matcher objects and a predicate function. Blade
    // renders on the server and cannot accept callables as attributes:
    // `{ before: yesterday }` becomes `min-date` (strict, as the matcher is, so
    // yesterday itself stays enabled — and with it the header knows every
    // earlier month and year is fully disabled), and the weekday and 15th
    // rules are flattened into Y-m-d strings — for a year either side of
    // today, so the months the chevrons move to are covered too.
    $disabledDays = [];
    $cursor = strtotime(date('Y-m-01').' -12 months');
    $end = strtotime(date('Y-m-01').' +13 months');
    for ($day = $cursor; $day < $end; $day = strtotime('+1 day', $day)) {
        if (in_array((int) date('w', $day), [0, 6], true) || (int) date('j', $day) === 15) {
            $disabledDays[] = date('Y-m-d', $day);
        }
    }
@endphp

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<livewire:calendar-state :calendar="[
    'currentMonth' => date('Y-m-01'),
    'minDate' => date('Y-m-d', strtotime('yesterday')),
    'disabledDays' => $disabledDays,
]" />
