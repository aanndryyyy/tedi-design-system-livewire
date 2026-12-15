@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=155-22926&m=dev',
    'args' => [
        'label' => 'Pärnu',
        'description' => 'Lorem ipsum',
        'labelWidth' => '',
    ],
    'argTypes' => [
        'label' => ['control' => 'text', 'description' => 'The main label text shown in the legend swatch (or the `label` slot for markup).'],
        'description' => ['control' => 'text', 'description' => 'Descriptive text associated with the legend item.'],
        'labelWidth' => ['control' => 'text', 'description' => 'Sets the `--label-width` custom property: a number is a percentage, a string is used as is.'],
    ],
])

<tedi:map-legend :label="$label" :description="$description" :label-width="$labelWidth ?: null" />
