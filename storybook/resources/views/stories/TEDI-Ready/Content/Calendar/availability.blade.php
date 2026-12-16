@storybook([
    'name' => 'Availability',
    'order' => 6,
    'status' => 'subset',
    'args' => [],
])

@php
    $day = fn (int $offset) => date('Y-m-d', mktime(0, 0, 0, (int) date('n'), (int) date('j') + $offset, (int) date('Y')));
@endphp

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<div style="display: flex; gap: 1rem; flex-wrap: wrap;">
    <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01'), 'availableDays' => [$day(-1), $day(4), $day(5), $day(6)]]" />
    <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01'), 'unavailableDays' => [$day(1), $day(2), $day(3)]]" />
</div>
