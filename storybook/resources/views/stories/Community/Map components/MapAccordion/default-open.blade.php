@storybook([
    'name' => 'Default Open',
    'order' => 2,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Map-Design-System?node-id=135-19015&t=cXoKuMFdKn2jXSEw-4',
    'args' => [
        'defaultOpenItem' => ['second'],
        'backgroundColor' => 'primary',
        'hasSeparator' => false,
        'renderToggleButton' => true,
    ],
    'argTypes' => [
        'defaultOpenItem' => ['control' => 'object', 'description' => 'List of item IDs that should be open by default.', 'table' => ['defaultValue' => ['summary' => '[]']]],
        'backgroundColor' => ['control' => 'radio', 'options' => ['primary', 'secondary'], 'description' => 'Background color for the item headers.', 'table' => ['defaultValue' => ['summary' => 'primary']]],
        'hasSeparator' => ['control' => 'boolean', 'description' => 'Bottom border on the item headers.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'renderToggleButton' => ['control' => 'boolean', 'description' => 'Render the toggle button in the item headers.', 'table' => ['defaultValue' => ['summary' => 'true']]],
    ],
])

@php
    $content = 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.';
    $items = [
        ['id' => 'first', 'header' => 'First'],
        ['id' => 'second', 'header' => 'Second'],
        ['id' => 'disabled', 'header' => 'Disabled', 'disabled' => true],
        ['id' => 'fourth', 'header' => 'Fourth'],
    ];
@endphp

{{-- Upstream passes `padding: 1` to every item content, which the component
     then overrides with 0; it is left out here. --}}
<tedi:vertical-spacing :size="1">
    <tedi:map-accordion :default-open-item="(array) $defaultOpenItem">
        @foreach ($items as $item)
            <tedi:map-accordion-item :id="$item['id']" :disabled="$item['disabled'] ?? false">
                <tedi:map-accordion-item-header :title="$item['header']" :background-color="$backgroundColor" :has-separator="(bool) $hasSeparator" :render-toggle-button="(bool) $renderToggleButton" />
                <tedi:map-accordion-item-content>{{ $content }}</tedi:map-accordion-item-content>
            </tedi:map-accordion-item>
        @endforeach
    </tedi:map-accordion>
</tedi:vertical-spacing>
