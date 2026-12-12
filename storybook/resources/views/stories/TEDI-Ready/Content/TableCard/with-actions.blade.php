@storybook([
    'name' => 'With Actions',
    'order' => 3,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.91?node-id=53155-150281&m=dev',
    'args' => [],
])

@php
    $people = [
        ['name' => 'Meelis Mägi', 'age' => '23', 'visits' => '7', 'color' => 'warning', 'status' => 'Aegumas'],
        ['name' => 'Madis Tamm', 'age' => '12', 'visits' => '14', 'color' => 'success', 'status' => 'Kehtiv'],
        ['name' => 'Kadi Kuusk', 'age' => '43', 'visits' => '24', 'color' => 'success', 'status' => 'Kehtiv'],
    ];
@endphp

{{-- The story's own joining styles for the selectable cards, as upstream's `styles`. --}}
<style>
    .tedi-table-card-selection-example {
        overflow: hidden;
    }

    .tedi-table-card-selection-example > .tedi-table-card + .tedi-table-card {
        border-top: 1px solid var(--card-border-primary);
    }

    .tedi-table-card-selection-example > .tedi-table-card > .tedi-table-card__card {
        border: 0;
        border-radius: 0;

        --tedi-card-inner-radius-tl: 0;
        --tedi-card-inner-radius-tr: 0;
        --tedi-card-inner-radius-br: 0;
        --tedi-card-inner-radius-bl: 0;
    }
</style>

<div style="max-width: 360px">
    <tedi:vertical-spacing :size="1">
        {{--
            Upstream's first card is an edit-in-place demo held in component
            state (date, time, duration and location fields behind "Muuda").
            Its read-only state is shown here; swapping the values for inputs
            is a consumer round-trip (e.g. Livewire), and `label-for` /
            `label-id` on the rows name those inputs.
        --}}
        <tedi:table-card layout="vertical">
            <tedi:table-card-row label="Kuupäev" value="22.03.2029 – 29.03.2029" />
            <tedi:table-card-row label="Kellaaeg" value="11:14" />
            <tedi:table-card-row label="Kestus" value="6 min" />
            <tedi:table-card-row label="Asukoht" value="Tallinn" />
            <x-slot:actions>
                <tedi:button variant="neutral" icon-start="edit">Muuda</tedi:button>
            </x-slot:actions>
        </tedi:table-card>

        <tedi:table-card layout="vertical">
            <tedi:table-card-row label="Teenus" value="Ortopeedia" />
            <tedi:table-card-row label="Arst" value="Pille Paunküla" />
            <tedi:table-card-row label="Maksumus" value="45.50 €/h" />
            <x-slot:groups>
                <tedi:table-card-group
                    background-color="primary"
                    layout="horizontal"
                    label-align="left"
                    value-align="left"
                    label-width="auto"
                    row-align="center"
                >
                    <tedi:table-card-row label="Asukoht">
                        <tedi:dropdown container-id="table-card-location">
                            <tedi:dropdown-trigger>
                                <tedi:button variant="neutral" icon-end="expand_more">Tallinn</tedi:button>
                            </tedi:dropdown-trigger>
                            <tedi:dropdown-content>
                                <tedi:dropdown-item>Tallinn</tedi:dropdown-item>
                                <tedi:dropdown-item>Tartu</tedi:dropdown-item>
                                <tedi:dropdown-item>Pärnu</tedi:dropdown-item>
                            </tedi:dropdown-content>
                        </tedi:dropdown>
                    </tedi:table-card-row>
                </tedi:table-card-group>
            </x-slot:groups>
        </tedi:table-card>

        <tedi:table-card layout="vertical">
            <tedi:table-card-row label="Periood" value="01.02 - 14.01.2024" />
            <tedi:table-card-row label="Liik" value="Haigusleht" />
            <tedi:table-card-row label="Pikkus" value="14 päeva" />
            <tedi:table-card-row label="Hüvitis" value="120.34 €" bold />
            <x-slot:actions>
                <tedi:button variant="neutral" icon-only icon-start="edit" aria-label="Muuda" />
                <tedi:button variant="neutral" icon-only icon-start="share" aria-label="Jaga" />
                <tedi:button variant="neutral" icon-only icon-start="lock" aria-label="Lukusta" />
                <tedi:button variant="neutral" icon-only icon-start="more_vert" aria-label="Rohkem" />
            </x-slot:actions>
        </tedi:table-card>

        <tedi:card class="tedi-table-card-selection-example" :padding="0">
            @foreach ($people as $person)
                <tedi:table-card
                    :title="$person['name']"
                    title-modifiers="h6"
                    :selectable="true"
                    label-align="left"
                    value-align="left"
                >
                    <tedi:table-card-row label="Vanus" :value="$person['age']" />
                    <tedi:table-card-row label="Külastuste arv" :value="$person['visits']" />
                    <tedi:table-card-row label="Tõendi staatus">
                        <tedi:status-badge :color="$person['color']" :text="$person['status']" />
                    </tedi:table-card-row>
                </tedi:table-card>
            @endforeach
        </tedi:card>

        <tedi:table-card layout="vertical">
            <tedi:table-card-row label="Periood" value="01.02 - 14.01.2024" />
            <tedi:table-card-row label="Liik" value="Haigusleht" />
            <tedi:table-card-row label="Pikkus" value="14 päeva" />
            <tedi:table-card-row label="Staatus">
                <tedi:status-badge color="brand" text="Ülekanne tehtud" />
            </tedi:table-card-row>
            <tedi:table-card-row label="Hüvitis" value="120.34 €" bold />
            <x-slot:actions>
                <tedi:button variant="neutral">Vaata</tedi:button>
                <tedi:button variant="neutral">Muuda</tedi:button>
                <tedi:button variant="neutral">Rohkem</tedi:button>
            </x-slot:actions>
        </tedi:table-card>

        <tedi:table-card
            title="Pass"
            title-element="h4"
            title-modifiers="h4"
            layout="vertical"
            :columns="2"
        >
            <x-slot:end-slot>
                <tedi:status-badge color="success" text="Kehtib 13.08.2027" />
            </x-slot:end-slot>
            <tedi:table-card-row label="Eesnimi" value="Mari" />
            <tedi:table-card-row label="Sünniaeg" value="15.08.1987" />
            <tedi:table-card-row label="Perenimi" value="Maasikas" />
            <tedi:table-card-row label="Isikukood" value="41234567891" />
            <tedi:table-card-row label="Dokumendi number" value="AS0000226" />
            <tedi:table-card-row label="Sugu" value="Naine" />
            <x-slot:actions>
                <tedi:button variant="secondary">Kuva pilt</tedi:button>
                <tedi:button variant="secondary">Tegevused</tedi:button>
            </x-slot:actions>
        </tedi:table-card>

        <tedi:table-card
            title="Eesti Maksu- ja Tolliamet"
            :title-modifiers="['small', 'bold']"
            layout="vertical"
        >
            <x-slot:end-slot>
                <tedi:status-badge color="danger" text="Täitmata" />
            </x-slot:end-slot>
            <tedi:table-card-row value="Käibedeklaratsiooni esitamise tähtaeg on 5 päeva pärast 10.10.2025" />
            <x-slot:actions>
                <tedi:button variant="neutral" icon-start="share">Jaga</tedi:button>
                <tedi:button variant="neutral" icon-start="calendar_today">Lisa kalendrisse</tedi:button>
            </x-slot:actions>
        </tedi:table-card>
    </tedi:vertical-spacing>
</div>
