{{-- Footer "With Bottom Section": upstream's `bottomSections`. --}}
<tedi:footer.section heading="Uuri lähemalt" icon="info">
    <tedi:footer.list>
        <tedi:footer.list-item><tedi:link variant="inverted" href="#">Privaatsuspoliitika</tedi:link></tedi:footer.list-item>
        <tedi:footer.list-item><tedi:link variant="inverted" href="#">Küpsised</tedi:link></tedi:footer.list-item>
        <tedi:footer.list-item><tedi:link variant="inverted" href="#">Korduma kippuvad küsimused</tedi:link></tedi:footer.list-item>
        <tedi:footer.list-item><tedi:link variant="inverted" href="#">Karjäärivõimalused</tedi:link></tedi:footer.list-item>
    </tedi:footer.list>
</tedi:footer.section>
<tedi:footer.section heading="Kontakt" icon="location_on">
    @include('story-partials.footer.contact-links')
</tedi:footer.section>
