@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.109.105?node-id=65487-242481&m=dev',
    'layout' => 'fullscreen',
    'args' => [],
])

<div style="padding: var(--layout-grid-gutters-16)">
    <tedi:skip-links />
    <tedi:text as="p">Click the empty area at the bottom, press Tab, choose a skip link, then press Tab again.</tedi:text>
    <main id="main-content">
        <tedi:text as="p">Main content</tedi:text>
        <tedi:link href="#">Link in main content</tedi:link>
    </main>
    <footer id="footer">
        <tedi:text as="p">Footer</tedi:text>
        <tedi:link href="#">Link in footer</tedi:link>
    </footer>
</div>
