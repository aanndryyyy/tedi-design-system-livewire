@storybook([
    'name' => 'Multi Steps',
    'order' => 2,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.45.70?node-id=7895-221619&m=dev',
    'args' => [
        'step' => 'date',
    ],
    'argTypes' => [
        'step' => [
            'control' => 'radio',
            'options' => ['date', 'time'],
            'description' => "Which step of the multi-step layout shows first. The calendar's Select time footer link and the time step's Back link switch it (`tedi-date-time-field-step`), and the story's Livewire owner applies that.",
            'table' => ['defaultValue' => ['summary' => 'date']],
        ],
    ],
])

{{-- The popup's state (open, value, step, month) lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
<livewire:date-time-field-state :field="[
    'inputId' => 'date-time-multi-step',
    'layout' => 'multi-step',
    'step' => $step,
    'timeVariant' => 'grid',
    'availableTimes' => ['09:30', '10:00', '11:30', '15:30', '18:30', '20:30'],
    'value' => '2026-01-01 10:00',
    'open' => true,
]" />
