@storybook([
    'name' => 'Full Width Sizes',
    'order' => 10,
    'status' => 'subset',
    'args' => [],
])

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<div style="display: flex; flex-direction: column; gap: 2rem;">
    @foreach ([['label' => 'Medium — 480px', 'width' => 480], ['label' => 'Large — 640px', 'width' => 640], ['label' => 'Extra large — 800px', 'width' => 800]] as $size)
        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
            <tedi:text as="p" color="secondary" modifiers="small">{{ $size['label'] }}</tedi:text>
            <div style="width: 100%; max-width: {{ $size['width'] }}px">
                <livewire:calendar-state :key="'full-width-'.$size['width']" :calendar="[
                    'currentMonth' => date('Y-m-01'),
                    'fullWidth' => true,
                    'monthYearSelectType' => 'static',
                    'showNavigation' => false,
                ]" />
            </div>
        </div>
    @endforeach
</div>
