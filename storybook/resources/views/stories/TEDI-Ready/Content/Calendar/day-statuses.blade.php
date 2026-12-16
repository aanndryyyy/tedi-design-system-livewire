@storybook([
    'name' => 'Day Statuses',
    'order' => 7,
    'status' => 'subset',
    'args' => [],
])

@php
    $day = fn (int $offset) => date('Y-m-d', mktime(0, 0, 0, (int) date('n'), (int) date('j') + $offset, (int) date('Y')));
    $status = ['type' => 'success', 'label' => 'Confirmed appointment'];
@endphp

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<livewire:calendar-state
    :calendar="['currentMonth' => date('Y-m-01'), 'dayStatus' => [$day(-2) => $status, $day(4) => $status, $day(10) => $status]]"
    :footer="trim(view('story-partials.calendar.day-statuses-footer')->render())"
/>
