@storybook([
    'name' => 'With Popover Content',
    'order' => 2,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=178-24546&m=dev',
    'args' => [
        'children' => 'X: 6449200.28 Y: 47102831.38 Z: 38.28',
    ],
    'argTypes' => [
        'children' => ['control' => 'text', 'description' => 'The info content to display (the default slot).'],
    ],
])

{{-- Upstream sets globals.backgrounds to 'brand'; Blast has no passthrough,
     so a wrapper div paints the brand backdrop (storybook/CONTRACT.md §5).
     React's Text is a `<p>` inheriting its colour, and VerticalSpacing's
     default size is 1: both are written out (tedi:text defaults to a
     primary-coloured span, tedi:vertical-spacing to 0).
     Upstream's links have no href; these point at '#' so they are links. --}}
<div style="padding: 1rem; background: var(--general-surface-brand-primary); min-height: 16rem;">
    <tedi:map-info>
        {{ $children }}
        <x-slot:popover>
            <tedi:vertical-spacing :size="1">
                <tedi:link href="#">Autoriõiguste tekst 1</tedi:link>
                <tedi:link href="#">Autoriõiguste tekst 2</tedi:link>
                <tedi:link href="#">Autoriõiguste tekst 3</tedi:link>
            </tedi:vertical-spacing>
        </x-slot:popover>
    </tedi:map-info>
</div>
