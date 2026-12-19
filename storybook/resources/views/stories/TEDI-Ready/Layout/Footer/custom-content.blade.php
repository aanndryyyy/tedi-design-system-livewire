@storybook([
    'name' => 'Custom Content',
    'order' => 9,
    'status' => 'stable',
    'args' => [],
])

<style>
    .story-footer-contact { row-gap: var(--layout-grid-gutters-16); }
    .story-footer-avatar { flex-shrink: 0; border-radius: 50%; object-fit: cover; }
</style>

<section class="flex flex-column" style="gap: 1.5rem" aria-label="Footer custom content examples">
    <tedi:footer>
        <tedi:footer.body>
            <tedi:footer.section heading="Kontakt" icon="call">
                @include('story-partials.footer.contact-links')
            </tedi:footer.section>
            <div class="flex align-self-center gap-3">
                @include('story-partials.footer.social-link', ['label' => 'Facebook', 'icon' => 'facebook', 'href' => 'https://www.facebook.com/TEHIK'])
                @include('story-partials.footer.social-link', ['label' => 'Instagram', 'icon' => 'instagram', 'href' => 'https://www.instagram.com/nahtamatudkangelased/'])
            </div>
        </tedi:footer.body>
    </tedi:footer>

    <tedi:footer>
        <tedi:footer.body :columns="4">
            <tedi:footer.section heading="Uuri lähemalt">
                <tedi:footer.list>
                    <tedi:footer.list-item><tedi:link variant="inverted" href="#">Privaatsuspoliitika</tedi:link></tedi:footer.list-item>
                    <tedi:footer.list-item><tedi:link variant="inverted" href="#">Küpsised</tedi:link></tedi:footer.list-item>
                    <tedi:footer.list-item><tedi:link variant="inverted" href="#">Korduma kippuvad küsimused</tedi:link></tedi:footer.list-item>
                </tedi:footer.list>
            </tedi:footer.section>
            <tedi:footer.section heading="Sotsiaalmeedia">
                <tedi:footer.list>
                    <tedi:footer.list-item><tedi:link variant="inverted" href="https://x.com">Jälgi meid Twitteris</tedi:link></tedi:footer.list-item>
                    <tedi:footer.list-item><tedi:link variant="inverted" href="https://www.facebook.com/TEHIK">Jälgi meid Facebookis</tedi:link></tedi:footer.list-item>
                    <tedi:footer.list-item><tedi:link variant="inverted" href="#">Liitu meie kogukonnaga</tedi:link></tedi:footer.list-item>
                </tedi:footer.list>
            </tedi:footer.section>
            <tedi:footer.section heading="Uudised">
                <tedi:footer.list>
                    <tedi:footer.list-item><tedi:link variant="inverted" href="#">Uudiskirja tellimine</tedi:link></tedi:footer.list-item>
                </tedi:footer.list>
            </tedi:footer.section>
            <tedi:footer.section heading="Kontakt" icon="call">
                @include('story-partials.footer.contact-links')
            </tedi:footer.section>
        </tedi:footer.body>
        <x-slot:bottom>
            <tedi:footer.bottom>
                @include('story-partials.footer.logo', ['compact' => true])
            </tedi:footer.bottom>
        </x-slot:bottom>
    </tedi:footer>

    <tedi:footer>
        <tedi:footer.body>
            <tedi:footer.section heading="Osale meie terviseuuringus" class="align-self-center">
                <tedi:text as="p" color="white">Liitu meie uuringuga ja avasta uut enda tervise kohta!</tedi:text>
            </tedi:footer.section>
            <div class="flex flex-wrap align-items-start story-footer-contact">
                <img class="story-footer-avatar" src="/custom_accordion_1.png" alt="" width="76" height="76" />
                <tedi:footer.section heading="Kontakt">
                    @include('story-partials.footer.contact-links')
                </tedi:footer.section>
            </div>
        </tedi:footer.body>
    </tedi:footer>
</section>
