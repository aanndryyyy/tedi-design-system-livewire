@storybook([
    'name' => 'Button Group Vertical Small With Prefix And Suffix',
    'order' => 13,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=2-214&m=dev',
    'args' => [
        'direction' => 'vertical',
        'stretch' => false,
        'prefix' => '360°',
        'suffix' => '360°',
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

{{-- Upstream's TemplateGroupSmall: tedi:map-button-group (React's map ButtonGroup). --}}
<tedi:map-button-group
    :direction="$direction"
    :stretch="(bool) $stretch"
    :prefix="$prefix ?: null"
    :suffix="$suffix ?: null"
    :aria-label="$ariaLabel ?: null"
>
    <tedi:map-button size="small" icon="explore">Kompass</tedi:map-button>
    <tedi:map-button size="small" icon="straighten">Mõõda</tedi:map-button>
    <tedi:map-button size="small" icon="compare">Võrdle</tedi:map-button>
    <tedi:map-button size="small" icon="history">Ajajoon</tedi:map-button>
</tedi:map-button-group>
