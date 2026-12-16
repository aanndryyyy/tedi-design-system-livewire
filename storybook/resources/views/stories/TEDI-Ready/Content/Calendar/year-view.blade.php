@storybook([
    'name' => 'Year View',
    'order' => 5,
    'status' => 'subset',
    'args' => [],
])

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<livewire:calendar-state :calendar="['selectionLevel' => 'years', 'view' => 'years', 'mode' => 'single', 'currentMonth' => date('Y-m-01')]" />
