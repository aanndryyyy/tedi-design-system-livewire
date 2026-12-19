@storybook([
    'name' => 'Group title',
    'order' => 13,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => [
        'groupTitleIcon' => 'stethoscope',
    ],
    'argTypes' => [
        'groupTitleIcon' => [
            'name' => 'icon',
            'description' => 'Icon name shown before the title.',
            'control' => 'text',
            'table' => ['category' => 'sidenav-group-title', 'type' => ['summary' => 'string']],
        ],
    ],
])

@php
    $rows = [
        ['label' => 'Default', 'title' => 'plain', 'collapsed' => false],
        ['label' => 'Has icon', 'title' => 'icon', 'collapsed' => false],
        ['label' => 'Has info button', 'title' => 'info', 'collapsed' => false],
        ['label' => 'Collapsed', 'title' => 'plain', 'collapsed' => true],
    ];
@endphp
@include('story-partials.sidenav.variation-styles')
@include('story-partials.sidenav.desktop-only')
<div class="tedi-sidenav-desktop-only">
    <div class="tedi-sidenav-table tedi-sidenav-table--group-title">
        <div class="tedi-sidenav-table__head">Sidenav type</div>
        <div class="tedi-sidenav-table__head">Component</div>
        @foreach ($rows as $row)
            <div class="tedi-sidenav-table__cell tedi-sidenav-table__cell--center">
                <tedi:tag type="secondary">{{ $row['label'] }}</tedi:tag>
            </div>
            <div class="tedi-sidenav-table__cell">
                @foreach (['first' => false, 'after an item' => true] as $position => $leading)
                    <div>
                        <tedi:sidenav
                            :aria-label="$row['label'].', '.$position"
                            :collapsible="$row['collapsed']"
                            :default-collapsed="$row['collapsed']"
                            :divided="false"
                            density="compact"
                        >
                            <tedi:sidenav.list>
                                @if ($leading)
                                    <tedi:sidenav.item icon="dashboard" href="#">Minu töölaud</tedi:sidenav.item>
                                @endif
                                @if ($row['title'] === 'icon')
                                    <tedi:sidenav.group-title :icon="$groupTitleIcon ?: null">Tervis</tedi:sidenav.group-title>
                                @elseif ($row['title'] === 'info')
                                    <tedi:sidenav.group-title>
                                        Tervis
                                        <tedi:info-tooltip color="inverted">Tervisega seotud teenused</tedi:info-tooltip>
                                    </tedi:sidenav.group-title>
                                @else
                                    <tedi:sidenav.group-title>Tervis</tedi:sidenav.group-title>
                                @endif
                                <tedi:sidenav.item icon="event" href="#">Saatekirjad</tedi:sidenav.item>
                                <tedi:sidenav.item icon="medication" href="#">Retseptid</tedi:sidenav.item>
                            </tedi:sidenav.list>
                        </tedi:sidenav>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
