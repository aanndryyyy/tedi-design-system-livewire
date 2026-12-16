@storybook([
    'name' => 'Multiple Selected Dates',
    'order' => 2,
    'status' => 'subset',
    'args' => [],
])

@php
    $day = fn (int $offset) => date('Y-m-d', mktime(0, 0, 0, (int) date('n'), (int) date('j') + $offset, (int) date('Y')));
    $selected = [$day(3), $day(5), $day(10)];
@endphp

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<livewire:calendar-state :show-value="true" :calendar="['mode' => 'multiple', 'currentMonth' => date('Y-m-01'), 'value' => $selected]" />
