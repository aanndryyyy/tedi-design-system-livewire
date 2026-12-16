@storybook([
    'name' => 'With Weeks Count',
    'order' => 9,
    'status' => 'subset',
    'args' => [],
])

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<div style="display: flex; flex-direction: column; gap: 1rem;">
    <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01'), 'showWeekNumbers' => true]" />
    <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01'), 'showWeekNumbers' => true, 'numberOfMonths' => 2, 'showNavigation' => false]" />
</div>
