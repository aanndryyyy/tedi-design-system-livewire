@storybook([
    'name' => 'Has Children Rows',
    'order' => 5,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.91?node-id=53155-150281&m=dev',
    'args' => [],
])

@php
    // [card layout props, the status row's label, whether each group has its own "Vaata" action]
    $cards = [
        [['label-align' => 'left', 'value-align' => 'left'], 'Tõendi staatus', true],
        [['label-align' => 'left', 'value-align' => 'left'], 'Olek', false],
        [['layout' => 'vertical', 'columns' => 2], 'Olek', false],
    ];
@endphp

<div style="max-width: 360px">
    <tedi:vertical-spacing :size="1">
        @foreach ($cards as [$layout, $statusLabel, $groupActions])
            <tedi:table-card
                title="Kadri Kaasik"
                :collapsible="true"
                :layout="$layout['layout'] ?? 'horizontal'"
                :columns="$layout['columns'] ?? 1"
                :label-align="$layout['label-align'] ?? null"
                :value-align="$layout['value-align'] ?? null"
            >
                <tedi:table-card-row label="Vanus" value="25" />
                <tedi:table-card-row label="Külastuste arv" value="6" />

                <x-slot:groups>
                    @foreach (['Puukentsefaliidi vaktsiin', 'COVID-19'] as $certificate)
                        <tedi:table-card-group>
                            <tedi:table-card-row label="Tõend" :value="$certificate" />
                            <tedi:table-card-row :label="$statusLabel">
                                <tedi:status-badge color="success" variant="filled-bordered" text="Kehtiv" />
                            </tedi:table-card-row>
                            @if ($groupActions)
                                <x-slot:actions>
                                    <tedi:button variant="neutral">Vaata</tedi:button>
                                </x-slot:actions>
                            @endif
                        </tedi:table-card-group>
                    @endforeach
                </x-slot:groups>

                <x-slot:actions>
                    <tedi:button variant="neutral" icon-start="edit">Muuda</tedi:button>
                </x-slot:actions>
            </tedi:table-card>
        @endforeach
    </tedi:vertical-spacing>
</div>
