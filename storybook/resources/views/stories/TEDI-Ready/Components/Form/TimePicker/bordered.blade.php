@storybook([
    'name' => 'Bordered',
    'order' => 4,
    'status' => 'subset',
])

{{-- The value lives in a Livewire owner: storybook/resources/views/livewire/time-picker-state.blade.php. --}}
<div style="width: 178px;">
    <livewire:time-picker-state :picker="['value' => '09:30', 'border' => true]" />
</div>
