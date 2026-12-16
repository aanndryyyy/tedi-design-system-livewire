@storybook([
    'name' => 'No Controls',
    'order' => 12,
    'status' => 'subset',
    'args' => [],
])

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01'), 'showNavigation' => false]" />
