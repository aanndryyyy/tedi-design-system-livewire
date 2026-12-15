@storybook([
    'name' => 'Color',
    'order' => 2,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=155-22926&m=dev',
    'args' => [
        'description' => 'Lorem ipsum',
        'labelWidth' => '',
    ],
    'argTypes' => [
        'description' => ['control' => 'text', 'description' => 'Descriptive text associated with the legend item.'],
        'labelWidth' => ['control' => 'text', 'description' => 'Sets the `--label-width` custom property: a number is a percentage, a string is used as is.'],
    ],
])

<tedi:map-legend :description="$description" :label-width="$labelWidth ?: null">
    <x-slot:label><div style="background-color: var(--tedi-primary-600); width: 40px; height: 26px;"></div></x-slot:label>
</tedi:map-legend>
