@storybook([
    'name' => 'Responsive mobile heading icon: parent is a group title',
    'order' => 22,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'layout' => 'fullscreen',
    'args' => [
        'showMobileHeadingIcon' => true,
    ],
    'argTypes' => [
        'showMobileHeadingIcon' => ['description' => 'In the mobile menu, show an item\'s icon before its name in the heading of the view its subitems open in.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
    ],
])

@include('story-partials.sidenav.responsive', ['variant' => 'heading-icon', 'parentLink' => false, 'showMobileHeadingIcon' => (bool) $showMobileHeadingIcon])
