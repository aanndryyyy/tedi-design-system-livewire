@storybook([
    'name' => 'Responsive footer',
    'order' => 21,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'layout' => 'fullscreen',
    'args' => [],
])

@include('story-partials.sidenav.responsive', ['variant' => 'footer'])
