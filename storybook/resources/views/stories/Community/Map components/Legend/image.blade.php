@storybook([
    'name' => 'Image',
    'order' => 3,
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

{{-- Upstream's image is logo.svg, absent from its own Storybook (a broken
     image); this Storybook's header logo stands in. --}}
<tedi:map-legend :description="$description" :label-width="$labelWidth ?: null">
    <x-slot:label><img src="/header-logo.svg" alt="logo"></x-slot:label>
</tedi:map-legend>
