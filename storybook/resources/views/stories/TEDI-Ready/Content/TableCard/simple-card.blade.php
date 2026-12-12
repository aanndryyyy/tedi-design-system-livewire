@storybook([
    'name' => 'Simple Card',
    'order' => 2,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.91?node-id=53155-150281&m=dev',
    'args' => [],
])

<div style="max-width: 360px">
    <tedi:vertical-spacing :size="1">
        <tedi:table-card label-size="small">
            <x-slot:groups>
                @foreach ([0, 1, 2, 3] as $benefit)
                    <tedi:table-card-group background-color="primary">
                        <tedi:table-card-row label="Hüvitise arvutamine" value="Tervisekassa ei hüvita" />
                        <tedi:table-card-row label="Kogus" value="2 päeva" />
                        <tedi:table-card-row label="Ühe päeva hüvitis (€)" value="-" />
                        <tedi:table-card-row label="Summa (€)" value="0.00 €" bold />
                    </tedi:table-card-group>
                @endforeach
            </x-slot:groups>
            <x-slot:summary>
                <tedi:table-card-summary label="Ülekande summa">0.00 €</tedi:table-card-summary>
            </x-slot:summary>
        </tedi:table-card>

        <tedi:table-card
            title="ID kaart"
            title-element="h4"
            title-modifiers="h4"
            layout="vertical"
            label-size="small"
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
        </tedi:table-card>

        <tedi:table-card
            title="Mari-Liis Maasikas-Tamm Kaasik"
            title-element="h4"
            title-modifiers="h4"
            layout="vertical"
            label-size="small"
            :columns="2"
        >
            <x-slot:end-slot>
                <tedi:status-badge color="success" text="Kehtib 13.08.2027" />
            </x-slot:end-slot>
            <tedi:table-card-row label="Eesnimi" value="Mari-Liis" />
            <tedi:table-card-row label="Sünniaeg" value="15.08.1987" />
            <tedi:table-card-row label="Perenimi" value="Maasikas-Tamm Kaasik" />
            <tedi:table-card-row label="Isikukood" value="41234567891" />
        </tedi:table-card>

        <tedi:table-card title="4. juuli 2026" layout="vertical" label-size="small">
            <tedi:table-card-row label="Päringu teostaja" value="EE4800234675" />
            <tedi:table-card-row label="Päringu nimetus" value="Inimeste arv kohalikus omavalitsuses" />
            <tedi:table-card-row label="Infosüsteem" value="Rahvastikuregister" />
        </tedi:table-card>

        <tedi:table-card layout="vertical">
            <tedi:table-card-row label="Periood" value="01.02 - 14.01.2024" />
            <tedi:table-card-row label="Liik" value="Haigusleht" />
            <tedi:table-card-row label="Pikkus" value="14 päeva" />
            <tedi:table-card-row label="Hüvitis" value="120.34 €" bold />
            <tedi:table-card-row label="Tõendi olek">
                <tedi:status-badge color="success" text="Kehtiv" />
            </tedi:table-card-row>
        </tedi:table-card>

        <tedi:table-card layout="vertical" :columns="2">
            <tedi:table-card-row label="Periood" value="01.02 - 14.01.2024" :col-span="2" />
            <tedi:table-card-row label="Liik" value="Haigusleht" />
            <tedi:table-card-row label="Pikkus" value="14 päeva" />
            <tedi:table-card-row label="Hüvitis" value="120.34 €" bold />
            <tedi:table-card-row label="Tõendi olek">
                <tedi:status-badge color="success" text="Kehtiv" />
            </tedi:table-card-row>
        </tedi:table-card>
    </tedi:vertical-spacing>
</div>
