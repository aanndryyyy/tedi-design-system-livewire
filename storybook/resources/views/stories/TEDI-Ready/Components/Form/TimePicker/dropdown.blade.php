@storybook([
    'name' => 'Dropdown',
    'order' => 6,
    'status' => 'subset',
])

{{-- The value lives in a Livewire owner: storybook/resources/views/livewire/time-picker-state.blade.php. --}}
<div style="width: 200px;">
    <livewire:time-picker-state :picker="['variant' => 'dropdown', 'value' => '13:30', 'timeSlots' => ['12:30', '13:00', '13:30', '14:00', '14:30']]" />
</div>
