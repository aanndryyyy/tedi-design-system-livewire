@storybook([
    'name' => 'Color Selector',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=109-25209&m=dev',
    'args' => [
        'type' => 'color',
        'label' => 'Värv',
        'required' => false,
        'name' => 'color-selector',
        'options' => [
            ['value' => 'red', 'color' => '#ef4444', 'label' => 'Red'],
            ['value' => 'orange', 'color' => '#f97316', 'label' => 'Orange'],
            ['value' => 'amber', 'color' => '#f59e0b', 'label' => 'Amber'],
            ['value' => 'yellow', 'color' => '#eab308', 'label' => 'Yellow'],
            ['value' => 'lime', 'color' => '#84cc16', 'label' => 'Lime'],
            ['value' => 'green', 'color' => '#10b981', 'label' => 'Green'],
            ['value' => 'teal', 'color' => '#14b8a6', 'label' => 'Teal'],
            ['value' => 'blue', 'color' => '#3b82f6', 'label' => 'Blue'],
            ['value' => 'indigo', 'color' => '#6366f1', 'label' => 'Indigo'],
            ['value' => 'violet', 'color' => '#8b5cf6', 'label' => 'Violet'],
            ['value' => 'pink', 'color' => '#ec4899', 'label' => 'Pink'],
            ['value' => 'none', 'label' => 'transparent'],
        ],
        'layout' => 'row',
        'showLabels' => false,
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
