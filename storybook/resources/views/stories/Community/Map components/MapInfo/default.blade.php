@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=178-24546&m=dev',
    'args' => [
        'children' => 'Eesti põhikaart 1:20 000 2016 Maa- ja Ruumiamet',
    ],
    'argTypes' => [
        'children' => ['control' => 'text', 'description' => 'The info content to display (the default slot).'],
    ],
])

{{-- Upstream sets globals.backgrounds to 'brand'; Blast has no passthrough,
     so a wrapper div paints the brand backdrop (storybook/CONTRACT.md §5). --}}
<div style="padding: 1rem; background: var(--general-surface-brand-primary); min-height: 16rem;">
    <tedi:map-info>{{ $children }}</tedi:map-info>
</div>
