@storybook([
    'name' => 'Button Group Horizontal With Prefix And Suffix',
    'order' => 11,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=2-214&m=dev',
    'args' => [
        'direction' => 'horizontal',
        'stretch' => false,
        'prefix' => 'Prefix',
        'suffix' => 'Suffix',
        'ariaLabel' => 'Example button group',
    ],
    'argTypes' => [
        'direction' => ['control' => 'radio', 'options' => ['horizontal', 'vertical'], 'description' => 'The layout direction of the ButtonGroup.', 'table' => ['defaultValue' => ['summary' => 'horizontal']]],
        'stretch' => ['control' => 'boolean', 'description' => 'Whether all buttons in the group should have equal width and stretched inside their parent element. If `true`, all buttons will take up equal space. If `false`, the button widths will be determined by their content.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'prefix' => ['control' => 'text', 'description' => 'Content to display before the buttons (prefix)'],
        'suffix' => ['control' => 'text', 'description' => 'Content to display after the buttons (suffix)'],
        'ariaLabel' => ['control' => 'text', 'description' => 'A label for the button group, used for accessibility. Required if the group does not have a visible label.'],
    ],
])

{{-- Upstream's TemplateGroup: tedi:map-button-group (React's map ButtonGroup). --}}
<tedi:map-button-group
    :direction="$direction"
    :stretch="(bool) $stretch"
    :prefix="$prefix ?: null"
    :suffix="$suffix ?: null"
    :aria-label="$ariaLabel ?: null"
>
    <tedi:map-button icon="explore">Kompass</tedi:map-button>
    <tedi:map-button icon="straighten">Mõõda</tedi:map-button>
    <tedi:map-button icon="compare">Võrdle</tedi:map-button>
    <tedi:map-button icon="history">Ajajoon</tedi:map-button>
</tedi:map-button-group>
