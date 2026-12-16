@storybook([
    'name' => 'Scroll With Step',
    'order' => 2,
    'status' => 'subset',
])

{{-- The value lives in a Livewire owner: storybook/resources/views/livewire/time-picker-state.blade.php. --}}
<div style="width: 178px;">
    <livewire:time-picker-state :picker="['value' => '14:30', 'minuteStep' => 5]" />
</div>
