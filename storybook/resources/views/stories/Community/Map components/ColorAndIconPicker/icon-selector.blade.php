@storybook([
    'name' => 'Icon Selector',
    'order' => 2,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=109-25209&m=dev',
    'args' => [
        'type' => 'icon',
        'label' => 'Ikoon',
        'required' => true,
        'name' => 'color-selector',
        'options' => [
            ['value' => 'home', 'icon' => 'home', 'label' => 'Home'],
            ['value' => 'home1', 'icon' => 'cottage', 'label' => 'Home'],
            ['value' => 'home2', 'icon' => 'foundation', 'label' => 'Home'],
            ['value' => 'home3', 'icon' => 'location_home', 'label' => 'Home'],
            ['value' => 'home4', 'icon' => 'cabin', 'label' => 'Home'],
            ['value' => 'home5', 'icon' => 'nest_multi_room', 'label' => 'Home'],
            ['value' => 'home6', 'icon' => 'home', 'label' => 'Home'],
            ['value' => 'home7', 'icon' => 'cottage', 'label' => 'Home'],
            ['value' => 'home8', 'icon' => 'foundation', 'label' => 'Home'],
            ['value' => 'home9', 'icon' => 'location_home', 'label' => 'Home'],
            ['value' => 'home10', 'icon' => 'cabin', 'label' => 'Home'],
            ['value' => 'home111', 'icon' => 'nest_multi_room', 'label' => 'Home'],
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
