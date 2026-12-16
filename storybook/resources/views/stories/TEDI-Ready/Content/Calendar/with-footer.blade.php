@storybook([
    'name' => 'With Footer',
    'order' => 14,
    'status' => 'subset',
    'args' => [],
])

{{-- The calendar's state (value, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/calendar-state.blade.php. --}}
<div style="display: flex; flex-direction: column; gap: 1rem;">
    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
        <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01')]" :footer="trim(view('story-partials.calendar.footer', ['variant' => 'select-time'])->render())" />
        <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01')]" :footer="trim(view('story-partials.calendar.footer', ['variant' => 'search-times'])->render())" />
    </div>
    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
        <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01')]" :footer="trim(view('story-partials.calendar.footer', ['variant' => 'cancel-selection'])->render())" />
        <livewire:calendar-state :calendar="['currentMonth' => date('Y-m-01')]" :footer="trim(view('story-partials.calendar.footer', ['variant' => 'cancel-save'])->render())" />
    </div>
</div>
