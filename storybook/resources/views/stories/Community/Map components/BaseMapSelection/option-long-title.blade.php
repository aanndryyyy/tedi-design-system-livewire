@storybook([
    'name' => 'Option Long Title',
    'order' => 7,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=179-24836&m=dev',
    'args' => [
        'type' => 'selection',
        'title' => 'Väga pikk aluskaardi pealkiri, mis ei mahu ära',
        'multiple' => false,
    ],
    'argTypes' => [
        'type' => ['control' => 'select', 'options' => ['selection', 'button', 'historical'], 'description' => 'The type of the option, which controls styling.', 'table' => ['defaultValue' => ['summary' => 'selection']]],
        'title' => ['control' => 'text', 'description' => 'The title displayed within the option.', 'table' => ['category' => 'Required props']],
        'multiple' => ['control' => 'boolean', 'description' => 'When `true`, renders a "stacked" visual indicating multiple maps.'],
    ],
])

@include('story-partials.map-components.base-map-option-states', [
    'states' => ['Default', 'Selected'],
    'src' => 'https://snazzy-maps-cdn.azureedge.net/assets/72543-assassins-creed-iv.png',
    'alt' => 'Base map',
])
