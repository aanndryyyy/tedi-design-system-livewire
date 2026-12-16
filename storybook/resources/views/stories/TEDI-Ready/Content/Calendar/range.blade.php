@storybook([
    'name' => 'Range',
    'order' => 3,
    'status' => 'subset',
    'args' => [],
])

@php
    $day = fn (int $offset) => date('Y-m-d', mktime(0, 0, 0, (int) date('n'), (int) date('j') + $offset, (int) date('Y')));
    $range = ['from' => $day(3), 'to' => $day(10)];
@endphp

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<div style="display: flex; flex-direction: column; gap: 1rem;">
    <livewire:calendar-state :calendar="['mode' => 'range', 'currentMonth' => date('Y-m-01'), 'value' => $range]" />
    <livewire:calendar-state :calendar="['mode' => 'range', 'currentMonth' => date('Y-m-01'), 'value' => $range, 'numberOfMonths' => 2, 'showNavigation' => false]" />
    {{-- The preview modifiers are hover state in Angular; Blade has no hover, so
         `hoveredDate` is an explicit prop that renders the same markup. --}}
    <livewire:calendar-state :calendar="['mode' => 'range', 'currentMonth' => date('Y-m-01'), 'value' => ['from' => $day(3), 'to' => null], 'hoveredDate' => $day(10)]" />
</div>
