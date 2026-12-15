@storybook([
    'name' => 'Scrollable',
    'order' => 4,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/TEDI-Map-Components-1.1.1?node-id=830-141920&m=dev',
    'args' => [
        'hideCloseButton' => false,
        'hideOpenButton' => false,
        'open' => true,
        'resizable' => true,
        'width' => 350,
        'minWidth' => 350,
        'maxWidth' => 600,
        'showIcon' => true,
    ],
    'argTypes' => [
        'hideCloseButton' => ['control' => 'boolean', 'description' => 'Hide the close button that collapses the panel.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'hideOpenButton' => ['control' => 'boolean', 'description' => 'Hide the reopen button shown when collapsed.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'open' => ['control' => 'boolean', 'description' => 'Initial open state (upstream\'s `defaultOpen`; bind `x-model` for the controlled `open`).', 'table' => ['defaultValue' => ['summary' => 'true']]],
        'resizable' => ['control' => 'boolean', 'description' => 'Allow the user to drag-resize the panel width.', 'table' => ['defaultValue' => ['summary' => 'true']]],
        'width' => ['control' => 'number', 'description' => 'Panel width in pixels. Initial width when resizable, fixed width otherwise.', 'table' => ['defaultValue' => ['summary' => '350']]],
        'minWidth' => ['control' => 'number', 'description' => 'Minimum resize width in pixels. Only applies when resizable.', 'table' => ['defaultValue' => ['summary' => '350']]],
        'maxWidth' => ['control' => 'number', 'description' => 'Maximum resize width in pixels. Only applies when resizable.', 'table' => ['defaultValue' => ['summary' => '600']]],
        'showIcon' => ['control' => 'boolean', 'description' => 'Render the `icon` slot (the logo).'],
    ],
])

<tedi:map-left-panel
    :hide-close-button="(bool) $hideCloseButton"
    :hide-open-button="(bool) $hideOpenButton"
    :open="(bool) $open"
    :resizable="(bool) $resizable"
    :width="(int) $width"
    :min-width="(int) $minWidth"
    :max-width="(int) $maxWidth"
>
    @if ($showIcon)
        <x-slot:icon>@include('story-partials.map-components.left-panel-logo')</x-slot:icon>
    @endif
    <x-slot:header>@include('story-partials.map-components.left-panel-header')</x-slot:header>
    @include('story-partials.map-components.left-panel-content', ['many' => true])
    <x-slot:footer>@include('story-partials.map-components.left-panel-footer')</x-slot:footer>
</tedi:map-left-panel>
