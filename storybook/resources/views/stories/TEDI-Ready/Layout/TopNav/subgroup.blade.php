@storybook([
    'name' => 'Subgroup',
    'order' => 7,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

@php
    $data = require resource_path('views/story-partials/top-nav/data.php');
    $marriage = $data['marriage'];
    $rows = [
        ['label' => 'Has title: false', 'group' => ['links' => $marriage['links']]],
        ['label' => 'Has title: true', 'group' => $marriage],
        ['label' => 'Show icon: true', 'group' => ['icon' => 'favorite'] + $marriage],
    ];
    // Blade source, kept in @php: a component tag anywhere else in the file is compiled.
    $items = '<tedi:top-nav-item key="perekond" selected>Perekond</tedi:top-nav-item>';
    $panel = "<tedi:top-nav-submenu for=\"perekond\">@include('story-partials.top-nav.groups')</tedi:top-nav-submenu>";
@endphp

@include('story-partials.top-nav.styles')

<div class="story-top-nav-table">
    <div class="story-top-nav-table__head">Has title</div>
    <div class="story-top-nav-table__head">Component</div>
    @foreach ($rows as $index => $row)
        <div class="story-top-nav-table__cell"><tedi:tag type="secondary">{{ $row['label'] }}</tedi:tag></div>
        <div class="story-top-nav-table__cell">
            @component('story-partials.top-nav.panel')
                @include('story-partials.top-nav.bar', [
                    'ariaLabel' => 'Abielu '.($index + 1),
                    'items' => $items,
                    'panel' => $panel,
                    'vars' => ['groups' => [$row['group']]],
                ])
            @endcomponent
        </div>
    @endforeach
</div>
