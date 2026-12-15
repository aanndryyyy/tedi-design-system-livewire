@storybook([
    'name' => 'With Primary Right',
    'order' => 3,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=347-72393&m=dev',
    'args' => [
        'primary' => 'right',
        'width' => '',
        'height' => '',
        'position' => 'relative',
        'closable' => false,
    ],
    'argTypes' => [
        'primary' => ['control' => 'select', 'options' => ['', 'left', 'right'], 'description' => 'Which side is treated as the primary content. This may influence styling or overlay behavior. Defaults to \'left\' if not specified.', 'table' => ['type' => ['summary' => 'left | right']]],
        'width' => ['control' => 'text', 'description' => 'Width of the comparison container. Accepts string (e.g., "100%", "400px") or number (pixels).'],
        'height' => ['control' => 'text', 'description' => 'Height of the comparison container. Accepts string or number, similar to width.'],
        'position' => ['control' => 'select', 'options' => ['relative', 'absolute', 'fixed', 'static'], 'description' => 'CSS position property for the container. Determines how the component is positioned in the layout. Defaults to \'relative\'.', 'table' => ['defaultValue' => ['summary' => 'relative']]],
        'closable' => ['control' => 'boolean', 'description' => 'Renders the close button, which dispatches `tedi:close` (upstream: when onClose is provided).', 'table' => ['defaultValue' => ['summary' => 'false']]],
    ],
])

{{-- Upstream's TemplateColumn: an 800×500 box around the comparison. --}}
<div style="width: 800px; height: 500px">
    <tedi:map-comparison :primary="$primary ?: null" :width="$width ?: null" :height="$height ?: null" :position="$position" :closable="(bool) $closable">
        <x-slot:left><img src="https://snazzy-maps-cdn.azureedge.net/assets/8097-wy.png" style="width: 100%; height: 100%; object-fit: cover" alt="Layer A"></x-slot:left>
        <x-slot:right><img src="https://snazzy-maps-cdn.azureedge.net/assets/72543-assassins-creed-iv.png" style="width: 100%; height: 100%; object-fit: cover" alt="Layer B"></x-slot:right>
    </tedi:map-comparison>
</div>
