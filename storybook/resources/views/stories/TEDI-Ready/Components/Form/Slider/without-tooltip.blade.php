@storybook([
    'name' => 'Without Tooltip',
    'order' => 8,
    'status' => 'stable',
    'args' => [
        'inputId' => 'slider-no-tooltip',
        'label' => 'Väärtus',
        'min' => 0,
        'max' => 100,
        'step' => 1,
        'value' => 40,
        'minLabel' => '0%',
        'maxLabel' => '100%',
        'tooltip' => false,
    ],
    'argTypes' => [
        'inputId' => [
            'control' => ['type' => 'text', 'disable' => true],
            'description' => 'Identifier for the underlying range input; associates the label with the input.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'label' => [
            'control' => 'text',
            'description' => 'Label rendered above the slider.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'min' => [
            'control' => 'number',
            'description' => 'Minimum allowed value.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'number'], 'defaultValue' => ['summary' => '0']],
        ],
        'max' => [
            'control' => 'number',
            'description' => 'Maximum allowed value.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'number'], 'defaultValue' => ['summary' => '100']],
        ],
        'step' => [
            'control' => 'number',
            'description' => 'Step size.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'number'], 'defaultValue' => ['summary' => '1']],
        ],
        'value' => [
            'control' => 'number',
            'description' => 'Current value. Supports two-way binding and reactive forms.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'number'], 'defaultValue' => ['summary' => '0']],
        ],
        'minLabel' => [
            'control' => 'text',
            'description' => 'Text rendered to the left of the track (e.g. the minimum value).',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'maxLabel' => [
            'control' => 'text',
            'description' => 'Text rendered to the right of the track. Ignored when showCurrentValue is true.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'tooltip' => [
            'control' => 'boolean',
            'description' => 'Show a tooltip with the current value above the thumb while hovered, focused or dragged.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']],
        ],
    ],
])

{{-- `tooltip: false` renders no thumb tooltip (nor its anchor) at all. --}}
<tedi:row>
    <tedi:col :width="6">
        <tedi:slider
            :input-id="$inputId"
            :label="$label ?: null"
            :min="$min"
            :max="$max"
            :step="$step"
            :value="$value"
            :min-label="$minLabel ?: null"
            :max-label="$maxLabel ?: null"
            :tooltip="(bool) $tooltip"
            :value-formatter="fn ($v) => $v.'%'"
        />
    </tedi:col>
</tedi:row>
