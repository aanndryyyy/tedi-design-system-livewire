@storybook([
    'name' => 'Device Frame Source Accordions Open',
    'order' => 5,
    'status' => 'stable',
    'layout' => 'fullscreen',
    'args' => [],
])

{{-- Loaded by "Device Size"; upstream hides it from the sidebar (tags !dev), which Blast cannot. --}}
<tedi:footer>
    <tedi:footer.body>
        <tedi:footer.section heading="Uuri lähemalt" icon="info" :collapsible="true" :default-open="true">
            <tedi:footer.list>
                <tedi:footer.list-item><tedi:link variant="inverted" href="#">Privaatsuspoliitika</tedi:link></tedi:footer.list-item>
                <tedi:footer.list-item><tedi:link variant="inverted" href="#">Küpsised</tedi:link></tedi:footer.list-item>
                <tedi:footer.list-item><tedi:link variant="inverted" href="#">Korduma kippuvad küsimused</tedi:link></tedi:footer.list-item>
                <tedi:footer.list-item><tedi:link variant="inverted" href="#">Karjäärivõimalused</tedi:link></tedi:footer.list-item>
            </tedi:footer.list>
        </tedi:footer.section>
        <tedi:footer.section heading="Sotsiaalmeedia ja uuendused" icon="share" :collapsible="true">
            <tedi:footer.list>
                <tedi:footer.list-item><tedi:link variant="inverted" href="#">Uudiskirja tellimine</tedi:link></tedi:footer.list-item>
                <tedi:footer.list-item><tedi:link variant="inverted" href="https://x.com">Jälgi meid Twitteris</tedi:link></tedi:footer.list-item>
                <tedi:footer.list-item><tedi:link variant="inverted" href="https://www.facebook.com/TEHIK">Jälgi meid Facebookis</tedi:link></tedi:footer.list-item>
                <tedi:footer.list-item><tedi:link variant="inverted" href="#">Liitu meie kogukonnaga</tedi:link></tedi:footer.list-item>
            </tedi:footer.list>
        </tedi:footer.section>
        <tedi:footer.section heading="Kontakt" icon="call" :collapsible="true">
            @include('story-partials.footer.contact-links')
        </tedi:footer.section>
    </tedi:footer.body>
    <tedi:footer.side placement="end">
        @include('story-partials.footer.logo')
    </tedi:footer.side>
</tedi:footer>
