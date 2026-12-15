@storybook([
    'name' => 'One Item',
    'order' => 2,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=427-91631&m=dev',
    'args' => [
        'defaultOpenItem' => ['first'],
        'expanderTitle' => 'Toimingu aknad',
        'renderToggleButton' => false,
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
    $title = new \Illuminate\Support\HtmlString(\Illuminate\Support\Facades\Blade::render(<<<'BLADE'
        <tedi:vertical-spacing :size="0.5">
            <tedi:text as="p" color="inherit" :modifiers="['thin', 'h4']">Infopäring</tedi:text>
            <tedi:button variant="secondary" size="small" icon-end="north_east">Kaldaaerofotod</tedi:button>
        </tedi:vertical-spacing>
        BLADE));
    $items = [
        ['id' => 'first', 'title' => $title, 'content' => view('story-partials.map-components.right-panel-measurement')],
    ];
@endphp

<tedi:map-right-panel
    :items="$items"
    :default-open-item="(array) $defaultOpenItem"
    :expander-title="$expanderTitle"
    :render-toggle-button="(bool) $renderToggleButton"
    :show-close-button="(bool) $showCloseButton"
/>
