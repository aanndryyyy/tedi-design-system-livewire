@storybook([
    'name' => 'With Legend',
    'order' => 13,
    'status' => 'subset',
    'args' => [],
])

@php
    $day = fn (int $offset) => date('Y-m-d', mktime(0, 0, 0, (int) date('n'), (int) date('j') + $offset, (int) date('Y')));
@endphp

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<livewire:calendar-state
    :calendar="['currentMonth' => date('Y-m-01'), 'availableDays' => [$day(3), $day(5), $day(7), $day(10)]]"
    :footer="trim(view('story-partials.calendar.legend-footer')->render())"
/>
