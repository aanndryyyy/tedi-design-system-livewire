{{--
    Variant matrix for angular/tedi/components/overlay/sheet.

    Harvested by IntegrityTest::test_rendered_matrix_classes_exist_in_stylesheet,
    which renders this file and asserts every tedi-* class it emits has a rule
    in dist/tedi.css. So the point is COVERAGE of each prop union, not a
    good-looking page: every interpolated class name must appear at least once.
--}}

@foreach ([['default', 'default', 'start', 'default'], ['small', 'card', 'center', 'brand'], ['default', 'none', 'start', 'default']] as [$padding, $radius, $titlePosition, $variant])
    <tedi:sheet open>
        <tedi:sheet-trigger><tedi:button>Ava</tedi:button></tedi:sheet-trigger>
        <tedi:sheet-content :padding="$padding" :radius="$radius">
            <tedi:sheet-header title="Seaded" :variant="$variant" :title-position="$titlePosition" collapsible close-button>
                <x-slot:start>A</x-slot:start>
            </tedi:sheet-header>
            <tedi:sheet-body>Sisu</tedi:sheet-body>
            <tedi:sheet-footer full-width>
                <tedi:sheet-close><tedi:button variant="secondary">Tühista</tedi:button></tedi:sheet-close>
                <tedi:button variant="secondary" tedi-sheet-footer-end>B</tedi:button>
            </tedi:sheet-footer>
        </tedi:sheet-content>
    </tedi:sheet>
@endforeach
<tedi:sheet collapsed :close-on-backdrop-click="false">
    <tedi:sheet-content :show-overlay="false" :show-handle="false" :trap-focus="false" :snap-points="[0.4, 0.9]">
        <tedi:sheet-header title="Vali" variant="default" />
        <tedi:sheet-body padding="none">Sisu</tedi:sheet-body>
        @foreach (['left', 'center', 'right'] as $align)
            <tedi:sheet-footer :align="$align">C</tedi:sheet-footer>
        @endforeach
    </tedi:sheet-content>
</tedi:sheet>
<tedi:sheet-group class="flex gap-3">
    @foreach (['default', 'brand'] as $variant)
        <tedi:sheet open collapsed>
            <tedi:sheet-trigger :toggle="false"><tedi:button>Ava</tedi:button></tedi:sheet-trigger>
            <tedi:sheet-content>
                <tedi:sheet-header title="Mõõtmine" :variant="$variant" title-position="center" collapsible close-button docked-close-button>
                    <x-slot:end>E</x-slot:end>
                </tedi:sheet-header>
                <tedi:sheet-body>Sisu</tedi:sheet-body>
            </tedi:sheet-content>
        </tedi:sheet>
    @endforeach
</tedi:sheet-group>
