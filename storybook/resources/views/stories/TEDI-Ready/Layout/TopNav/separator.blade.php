@storybook([
    'name' => 'Separator',
    'order' => 4,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

<tedi:top-nav aria-label="Peamenüü">
    <tedi:top-nav-item href="#">Töölaud</tedi:top-nav-item>
    <tedi:top-nav-item href="#">Minu taotlused</tedi:top-nav-item>
    <tedi:top-nav-item href="#">Minu dokumendid</tedi:top-nav-item>
    <tedi:top-nav-item href="#">Koolitused</tedi:top-nav-item>
    <tedi:top-nav-separator />
    <tedi:top-nav-item href="#" icon-left="settings">Seaded</tedi:top-nav-item>
</tedi:top-nav>
