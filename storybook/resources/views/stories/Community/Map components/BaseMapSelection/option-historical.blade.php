@storybook([
    'name' => 'Option Historical',
    'order' => 11,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=179-24836&m=dev',
    'args' => [
        'type' => 'historical',
        'title' => 'Ajalooline kaart',
        'multiple' => false,
        'pseudoStates' => ['hover' => '#Hover', 'focusVisible' => '#Focus'],
    ],
    'argTypes' => [
        'type' => ['control' => 'select', 'options' => ['selection', 'button', 'historical'], 'description' => 'The type of the option, which controls styling.', 'table' => ['defaultValue' => ['summary' => 'selection']]],
        'title' => ['control' => 'text', 'description' => 'The title displayed within the option.', 'table' => ['category' => 'Required props']],
        'multiple' => ['control' => 'boolean', 'description' => 'When `true`, renders a "stacked" visual indicating multiple maps.'],
        'pseudoStates' => ['table' => ['disable' => true]],
    ],
])

@include('story-partials.map-components.base-map-option-states', [
    'states' => ['Default', 'Hover', 'Focus', 'Selected', 'Disabled'],
    'src' => 'https://snazzy-maps-cdn.azureedge.net/assets/8097-wy.png',
    'alt' => 'Historical map',
])
