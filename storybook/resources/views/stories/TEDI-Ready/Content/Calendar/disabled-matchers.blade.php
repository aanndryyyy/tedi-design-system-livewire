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
    // rules are flattened into Y-m-d strings for the month on screen.
    $year = (int) date('Y');
    $month = (int) date('n');

    $disabledDays = [];
    foreach (range(1, (int) date('t')) as $dayNumber) {
        $date = date('Y-m-d', mktime(0, 0, 0, $month, $dayNumber, $year));
        $weekday = (int) date('w', mktime(0, 0, 0, $month, $dayNumber, $year));

        if (in_array($weekday, [0, 6], true) || $dayNumber === 15) {
            $disabledDays[] = $date;
        }
    }
@endphp

<tedi:calendar
    :current-month="date('Y-m-01')"
    :min-date="date('Y-m-d', strtotime('yesterday'))"
    :disabled-days="$disabledDays"
/>
