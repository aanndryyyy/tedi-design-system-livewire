@storybook([
    'name' => 'Multiple',
    'order' => 3,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=179-24836&m=dev',
    'args' => [
        'id' => 'basemap',
        'title' => 'Aluskaardid',
        'showTransparency' => false,
        'multiple' => true,
    ],
    'argTypes' => [
        'id' => ['control' => 'text', 'description' => 'HTML `id` attribute applied to the trigger button.', 'table' => ['category' => 'Required props']],
        'title' => ['control' => 'text', 'description' => 'Title of the trigger button and used as its accessible label.', 'table' => ['category' => 'Required props']],
        'showTransparency' => ['control' => 'boolean', 'description' => 'When `true`, renders a transparency slider at the bottom of the popover.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'multiple' => ['control' => 'boolean', 'description' => 'Renders a "stacked" trigger, indicating that multiple base maps are available. Has no effect below the `md` breakpoint, where the trigger is a `MapButton`.', 'table' => ['defaultValue' => ['summary' => 'false']]],
    ],
])

{{-- Upstream's PlaygroundTemplate (MAPS), which always passes `multiple`. --}}
@include('story-partials.map-components.base-map-selection-playground', ['multiple' => true])
