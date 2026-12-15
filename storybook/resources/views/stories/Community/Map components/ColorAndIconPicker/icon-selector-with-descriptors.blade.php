@storybook([
    'name' => 'Icon Selector With Descriptors',
    'order' => 3,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=109-25209&m=dev',
    'args' => [
        'type' => 'icon',
        'label' => 'Tüüp',
        'required' => false,
        'name' => 'icon-selector',
        'options' => [
            ['value' => 'punkt', 'icon' => 'location_on', 'label' => 'Punkt'],
            ['value' => 'joon', 'icon' => 'show_chart', 'label' => 'Joon'],
            ['value' => 'ala', 'icon' => 'polyline', 'label' => 'Ala'],
        ],
        'layout' => 'column',
        'showLabels' => true,
        'showInline' => false,
    ],
    'argTypes' => [
        'type' => ['control' => 'select', 'options' => ['color', 'icon'], 'description' => 'Type of visual representation to render: `color` (colour swatches) or `icon` (icons).'],
        'label' => ['control' => 'text', 'description' => 'The label text (upstream\'s LabelProps `children`).'],
        'required' => ['control' => 'boolean', 'description' => 'Shows the label\'s required asterisk (LabelProps `required`).'],
        'name' => ['control' => 'text', 'description' => 'Name for the hidden input field, used for form submission. Also the trigger\'s id, which the label names.'],
        'options' => ['control' => 'object', 'description' => 'The options: `value`, and `label`, `color` (type color) or `icon` (type icon).'],
        'layout' => ['control' => 'select', 'options' => ['row', 'column'], 'table' => ['defaultValue' => ['summary' => 'row']]],
        'showLabels' => ['control' => 'boolean', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'showInline' => ['control' => 'boolean', 'table' => ['defaultValue' => ['summary' => 'false']]],
    ],
])

{{-- Upstream's InteractiveTemplate keeps the selection in state, starting at the first option: the picker's own state here. --}}
<tedi:map-color-and-icon-picker
    :type="$type"
    :label="$label"
    :required="(bool) $required"
    :name="$name"
    :options="(array) $options"
    :layout="$layout"
    :show-labels="(bool) $showLabels"
    :show-inline="(bool) $showInline"
/>
