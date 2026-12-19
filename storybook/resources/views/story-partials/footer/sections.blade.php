{{--
    Footer stories: upstream's `sectionsTemplate(contactIcon, bindings, firstListBindings)`.
    $contactIcon: '' (no icons) | 'call' | 'location_on'. The section options
    stand in for upstream's `bindings`, $navigationLabel for `firstListBindings`.
--}}
@php
    $contactIcon = $contactIcon ?? '';
    $section = [
        'collapsible' => (bool) ($collapsible ?? false),
        'default-open' => (bool) ($defaultOpen ?? false),
        'heading-level' => $headingLevel ?? 'h2',
        'icon-breakpoint' => $iconBreakpoint ?? 'lg',
    ];
    $navigationLabel = ($navigationLabel ?? '') ?: null;
@endphp
<tedi:footer.section heading="Uuri lähemalt" :icon="$contactIcon ? 'info' : null" :collapsible="$section['collapsible']" :default-open="$section['default-open']" :heading-level="$section['heading-level']" :icon-breakpoint="$section['icon-breakpoint']">
    <tedi:footer.list :navigation-label="$navigationLabel">
        <tedi:footer.list-item><tedi:link variant="inverted" href="#">Privaatsuspoliitika</tedi:link></tedi:footer.list-item>
        <tedi:footer.list-item><tedi:link variant="inverted" href="#">Küpsised</tedi:link></tedi:footer.list-item>
        <tedi:footer.list-item><tedi:link variant="inverted" href="#">Korduma kippuvad küsimused</tedi:link></tedi:footer.list-item>
        <tedi:footer.list-item><tedi:link variant="inverted" href="#">Karjäärivõimalused</tedi:link></tedi:footer.list-item>
    </tedi:footer.list>
</tedi:footer.section>
<tedi:footer.section heading="Sotsiaalmeedia ja uuendused" :icon="$contactIcon ? 'share' : null" :collapsible="$section['collapsible']" :default-open="$section['default-open']" :heading-level="$section['heading-level']" :icon-breakpoint="$section['icon-breakpoint']">
    <tedi:footer.list>
        <tedi:footer.list-item><tedi:link variant="inverted" href="#">Uudiskirja tellimine</tedi:link></tedi:footer.list-item>
        <tedi:footer.list-item><tedi:link variant="inverted" href="https://x.com">Jälgi meid Twitteris</tedi:link></tedi:footer.list-item>
        <tedi:footer.list-item><tedi:link variant="inverted" href="https://www.facebook.com/TEHIK">Jälgi meid Facebookis</tedi:link></tedi:footer.list-item>
        <tedi:footer.list-item><tedi:link variant="inverted" href="#">Liitu meie kogukonnaga</tedi:link></tedi:footer.list-item>
    </tedi:footer.list>
</tedi:footer.section>
<tedi:footer.section heading="Kontakt" :icon="$contactIcon ?: null" :collapsible="$section['collapsible']" :default-open="$section['default-open']" :heading-level="$section['heading-level']" :icon-breakpoint="$section['icon-breakpoint']">
    @include('story-partials.footer.contact-links')
</tedi:footer.section>
