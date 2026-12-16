@storybook([
    'name' => 'With Low Width',
    'order' => 3,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.23.39?node-id=9938-87564&m=dev',
    'args' => [
        'inputPlaceholder' => 'Select a date...',
        'inputSize' => 'default',
        'inputState' => 'default',
    ],
    'argTypes' => [
        'inputPlaceholder' => [
            'control' => 'text',
            'description' => 'Input placeholder',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'inputSize' => [
            'control' => 'radio',
            'options' => ['default', 'small'],
            'description' => 'Input size',
            'table' => [
                'category' => 'inputs',
                'type' => ['summary' => 'DatePickerInputSize'],
                'defaultValue' => ['summary' => 'default'],
            ],
        ],
        'inputState' => [
            'control' => 'radio',
            'options' => ['default', 'error', 'valid'],
            'description' => 'Input state',
            'table' => [
                'category' => 'inputs',
                'type' => ['summary' => 'DatePickerInputState'],
                'defaultValue' => ['summary' => 'default'],
            ],
        ],
    ],
])

{{-- The picker's state (open, selected, month, view, year page) lives in a Livewire owner: storybook/resources/views/livewire/date-picker-state.blade.php. --}}
<div style="display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr));">
    @foreach ([1, 2, 3] as $i)
        <livewire:date-picker-state :key="'low-width-'.$i" :picker="['inputId' => 'low-width-'.$i, 'inputPlaceholder' => $inputPlaceholder, 'inputSize' => $inputSize, 'inputState' => $inputState]" />
    @endforeach
    <div>
        <tedi:form.label for="success">Label</tedi:form.label>
        <livewire:date-picker-state :picker="['inputId' => 'success', 'inputPlaceholder' => $inputPlaceholder, 'inputSize' => $inputSize, 'inputState' => $inputState]" />
    </div>
    <livewire:date-picker-state :picker="['inputId' => 'low-width-5', 'inputPlaceholder' => $inputPlaceholder, 'inputSize' => $inputSize, 'inputState' => $inputState]" />
</div>
