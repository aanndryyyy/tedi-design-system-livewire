@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=178-24546&m=dev',
    'args' => [
        'zoomLevel' => 0,
    ],
    'argTypes' => [
        'zoomLevel' => ['control' => 'number', 'description' => 'The current zoom level of the map. Determines the scale displayed on the scale bar (e.g., 100 m, 1 km, etc.).', 'table' => ['category' => 'Required props']],
    ],
])

<tedi:map-scale-bar :zoom-level="(float) $zoomLevel" />
