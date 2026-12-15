@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=427-91631&m=dev',
    'args' => [
        'defaultOpenItem' => ['first'],
        'expanderTitle' => 'Toimingu aknad',
        'renderToggleButton' => true,
        'showCloseButton' => true,
    ],
    'argTypes' => [
        'defaultOpenItem' => ['control' => 'object', 'description' => 'IDs of the accordion items that should be open by default.'],
        'expanderTitle' => ['control' => 'text', 'description' => 'Title for the "expand all/collapse all" control.', 'table' => ['defaultValue' => ['summary' => 'Toimingu aknad']]],
        'renderToggleButton' => ['control' => 'boolean', 'description' => 'Whether to render the toggle button for expanding or collapsing each item.'],
        'showCloseButton' => ['control' => 'boolean', 'description' => 'Show or hide the close button per item.', 'table' => ['defaultValue' => ['summary' => 'true']]],
    ],
])

@php
    $items = [
        ['id' => 'first', 'title' => 'Infopäring', 'content' => view('story-partials.map-components.right-panel-measurement')],
        ['id' => 'second', 'title' => 'Mõõtmine', 'content' => new \Illuminate\Support\HtmlString(\Illuminate\Support\Facades\Blade::render('<tedi:card borderless :border-radius="false"><tedi:card-content>Lorem ipsum dolor sit amet</tedi:card-content></tedi:card>'))],
    ];
@endphp

<tedi:map-right-panel
    :items="$items"
    :default-open-item="(array) $defaultOpenItem"
    :expander-title="$expanderTitle"
    :render-toggle-button="(bool) $renderToggleButton"
    :show-close-button="(bool) $showCloseButton"
/>
