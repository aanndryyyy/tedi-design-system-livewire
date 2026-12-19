{{--
    Variant matrix for `tedi:table-card` and its parts, ported from
    @tedi-design-system/angular content/table-card (Angular 10.0.0).

    Harvested by IntegrityTest::test_rendered_matrix_classes_exist_in_stylesheet.
    Every class the rows layout, the header, the body and the parts emit must
    appear at least once.
--}}

{{-- Layouts × label / value alignment × row alignment × label size × columns --}}
@foreach (['horizontal', 'vertical'] as $layout)
    @foreach (['left', 'right'] as $align)
        <tedi:table-card :layout="$layout" :label-align="$align" :value-align="$align" row-align="center">
            <tedi:table-card-row label="Liik" value="Haigusleht" />
            <tedi:table-card-row label="Hüvitis" value="120.34 €" bold />
        </tedi:table-card>
    @endforeach
    <tedi:table-card :layout="$layout" :columns="3" label-size="small" :row-gap="1" :label-width="120">
        <tedi:table-card-row label="Periood" value="01.02 - 14.01.2024" :col-span="2" />
        <tedi:table-card-row label="Kellaaeg" label-for="matrix-time" label-id="matrix-time-label">
            <input id="matrix-time" value="11:14">
        </tedi:table-card-row>
    </tedi:table-card>
@endforeach

{{-- Header branches: title group + end slot, selection with the title as its label and without --}}
@foreach (['h2', 'h3', 'h4', 'h5', 'h6'] as $element)
    <tedi:table-card title="ID kaart" subtitle="Isikut tõendav dokument" :title-element="$element" title-modifiers="h4">
        <x-slot:end-slot>Kehtiv</x-slot:end-slot>
        <tedi:table-card-row label="Eesnimi" value="Mari" />
    </tedi:table-card>
@endforeach
<tedi:table-card title="Meelis Mägi" :selectable="true" :selected="true">
    <tedi:table-card-row label="Vanus" value="23" />
</tedi:table-card>
<tedi:table-card :selectable="true" aria-label="Kaart">
    <tedi:table-card-row label="Vanus" value="23" />
</tedi:table-card>

{{-- Collapsible: open / closed, both arrow types; groups (both backgrounds, own actions), summary, actions --}}
@foreach (['default', 'secondary'] as $arrowType)
    <tedi:table-card title="Hambaarst" subtitle="14.04.2026" :collapsible="true" :arrow-type="$arrowType" :open="false" :selectable="true">
        <tedi:table-card-row label="Vanus" value="25" />
    </tedi:table-card>
@endforeach
<tedi:table-card title="Kadri Kaasik" :collapsible="true">
    <tedi:table-card-row label="Vanus" value="25" />
    <x-slot:groups>
        @foreach (['tertiary', 'primary'] as $background)
            <tedi:table-card-group :background-color="$background" layout="vertical" :columns="2">
                <tedi:table-card-row label="Tõend" value="COVID-19" />
                <x-slot:actions>Vaata</x-slot:actions>
            </tedi:table-card-group>
        @endforeach
    </x-slot:groups>
    <x-slot:summary>
        <tedi:table-card-summary label="Kokku">120.34 €</tedi:table-card-summary>
    </x-slot:summary>
    <x-slot:actions>Muuda</x-slot:actions>
</tedi:table-card>

{{-- A body of groups only --}}
<tedi:table-card title="Hüvitised">
    <x-slot:groups>
        <tedi:table-card-group>
            <tedi:table-card-row label="Summa" value="0.00 €" bold />
        </tedi:table-card-group>
    </x-slot:groups>
</tedi:table-card>

{{-- Stack (Angular 11, #980): joined cards --}}
<tedi:table-card-stack>
    <tedi:table-card title="Meelis Mägi" :selectable="true"><tedi:table-card-row label="Vanus" value="23" /></tedi:table-card>
    <tedi:table-card title="Madis Tamm" :selectable="true"><tedi:table-card-row label="Vanus" value="12" /></tedi:table-card>
</tedi:table-card-stack>
