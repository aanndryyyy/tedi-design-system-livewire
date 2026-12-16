@storybook([
    'name' => 'Header Variants',
    'order' => 11,
    'status' => 'subset',
    'args' => [],
])

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<div style="display: flex; flex-wrap: wrap; gap: 1rem;">
    <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01'), 'monthYearSelectType' => 'dropdown']" />
    <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01'), 'monthYearSelectType' => 'grid']" />
    <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01'), 'monthYearSelectType' => 'static']" />
</div>
