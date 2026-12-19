@storybook([
    'name' => 'Device Frame Source Accordions',
    'order' => 4,
    'status' => 'stable',
    'layout' => 'fullscreen',
    'args' => [],
])

{{-- Loaded by "Device Size"; upstream hides it from the sidebar (tags !dev), which Blast cannot. --}}
<tedi:footer>
    <tedi:footer.body>
        @include('story-partials.footer.sections', ['contactIcon' => 'call', 'collapsible' => true])
    </tedi:footer.body>
    <tedi:footer.side placement="end">
        @include('story-partials.footer.logo')
    </tedi:footer.side>
</tedi:footer>
