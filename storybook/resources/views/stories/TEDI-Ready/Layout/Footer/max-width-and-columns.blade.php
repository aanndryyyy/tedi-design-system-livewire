@storybook([
    'name' => 'Max Width And Columns',
    'order' => 11,
    'status' => 'subset',
    'args' => [],
])

{{--
    Upstream's body is `[columns]="2" [lg]="{ columns: 4 }"`. Breakpoint inputs
    are not ported (CONVENTIONS.md §7), so this is the base two columns at
    every width; see max-width-and-columns.md.
--}}
<tedi:footer :max-width="1280">
    <tedi:footer.body :columns="2">
        @include('story-partials.footer.sections', ['contactIcon' => 'call'])
        <tedi:footer.section heading="Uudised" icon="local_library">
            <tedi:footer.list>
                <tedi:footer.list-item><tedi:link variant="inverted" href="#">Pressiteated</tedi:link></tedi:footer.list-item>
                <tedi:footer.list-item><tedi:link variant="inverted" href="#">Blogi</tedi:link></tedi:footer.list-item>
            </tedi:footer.list>
        </tedi:footer.section>
    </tedi:footer.body>
    <x-slot:bottom>
        <tedi:footer.bottom>
            <tedi:footer.list :separator="true">
                <tedi:footer.list-item><tedi:link variant="inverted" :underline="false" href="#">Privaatsuspoliitika</tedi:link></tedi:footer.list-item>
                <tedi:footer.list-item><tedi:link variant="inverted" :underline="false" href="#">Küpsised</tedi:link></tedi:footer.list-item>
                <tedi:footer.list-item><tedi:link variant="inverted" :underline="false" href="#">Ligipääsetavus</tedi:link></tedi:footer.list-item>
            </tedi:footer.list>
        </tedi:footer.bottom>
    </x-slot:bottom>
</tedi:footer>
