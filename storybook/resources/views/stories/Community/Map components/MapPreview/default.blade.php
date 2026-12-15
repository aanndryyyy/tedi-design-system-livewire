@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=179-24889&m=dev',
    'args' => [
        'open' => true,
    ],
    'argTypes' => [
        'open' => ['control' => 'boolean', 'description' => 'Initial open state (upstream\'s `isOpen`; bind `x-model` for the controlled one).', 'table' => ['defaultValue' => ['summary' => 'true']]],
    ],
])

<tedi:map-preview :open="(bool) $open"><img src="https://snazzy-maps-cdn.azureedge.net/assets/72543-assassins-creed-iv.png" alt="mini map"></tedi:map-preview>
