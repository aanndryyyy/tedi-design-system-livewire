@storybook([
    'name' => 'Submenu',
    'order' => 5,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

@php
    $data = require resource_path('views/story-partials/top-nav/data.php');
    $rows = [
        ['label' => 'Full width – 7 groups', 'fit' => 'full', 'groups' => $data['familyGroups'], 'selected' => 'Kooselu registreerimine'],
        ['label' => 'Full width – 5 groups', 'fit' => 'full', 'groups' => array_slice($data['familyGroups'], 0, 5), 'selected' => 'Abielu lahutamine'],
        ['label' => 'Content width – 2 groups', 'fit' => 'content', 'groups' => [$data['marriage'], $data['documents']], 'selected' => null],
        ['label' => 'Content width – 1 group, no title', 'fit' => 'content', 'groups' => [['links' => $data['marriage']['links']]], 'selected' => null],
    ];
    $items = "@include('story-partials.top-nav.family-items')";
    $panel = "<tedi:top-nav-submenu for=\"perekond\">@include('story-partials.top-nav.groups')</tedi:top-nav-submenu>";
@endphp

@include('story-partials.top-nav.styles')

<p class="story-top-nav-desktop-note">This story shows the desktop submenu. Open it on a screen at least 48rem wide (768px at a 16px base font size).</p>
<div class="story-top-nav-desktop-only">
    <div class="story-top-nav-table story-top-nav-table--fill">
        <div class="story-top-nav-table__head">Submenu</div>
        <div class="story-top-nav-table__head">Component</div>
        @foreach ($rows as $index => $row)
            <div class="story-top-nav-table__cell"><tedi:tag type="secondary">{{ $row['label'] }}</tedi:tag></div>
            <div class="story-top-nav-table__cell">
                @include('story-partials.top-nav.bar', [
                    'class' => 'story-top-nav-fill',
                    'ariaLabel' => 'Peamenüü '.($index + 1),
                    'fit' => $row['fit'],
                    'items' => $items,
                    'panel' => $row['fit'] === 'full' ? $panel : null,
                    'vars' => ['groups' => $row['groups'], 'selected' => $row['selected'], 'fit' => $row['fit']],
                ])
            </div>
        @endforeach
    </div>
</div>
