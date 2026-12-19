@storybook([
    'name' => 'Properties',
    'order' => 2,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

@php
    $data = require resource_path('views/story-partials/top-nav/data.php');
    $rows = [
        ['label' => 'Show icon left', 'ariaLabel' => 'Töölaud', 'items' => '<tedi:top-nav-item href="#" icon-left="home">Töölaud</tedi:top-nav-item>'],
        ['label' => 'Show icon right', 'ariaLabel' => 'Haridus', 'items' => '<tedi:top-nav-item href="https://www.tedi.ee" target="_blank" icon-right="arrow_outward">Haridus</tedi:top-nav-item>'],
        ['label' => 'Has subitems', 'ariaLabel' => 'Perekond', 'fit' => 'content', 'items' => '<tedi:top-nav-item key="perekond">Perekond<x-slot:submenu>@include(\'story-partials.top-nav.groups\', [\'groups\' => [$marriage]])</x-slot:submenu> </tedi:top-nav-item>'],
        ['label' => 'Show slot start', 'ariaLabel' => 'Isikuandmed', 'items' => '<tedi:top-nav-item href="#"><x-slot:start><tedi:status-badge color="success" icon="check" /></x-slot:start> Isikuandmed</tedi:top-nav-item>'],
        ['label' => 'Show slot end', 'ariaLabel' => 'Töölaud 2', 'items' => '<tedi:top-nav-item href="#">Töölaud<x-slot:end><tedi:tag>Uus</tedi:tag></x-slot:end> </tedi:top-nav-item>'],
    ];
@endphp

@include('story-partials.top-nav.styles')

<div class="story-top-nav-table">
    <div class="story-top-nav-table__head">Property</div>
    <div class="story-top-nav-table__head">Component</div>
    @foreach ($rows as $row)
        <div class="story-top-nav-table__cell"><tedi:tag type="secondary">{{ $row['label'] }}</tedi:tag></div>
        <div class="story-top-nav-table__cell">
            @include('story-partials.top-nav.bar', ['ariaLabel' => $row['ariaLabel'], 'items' => $row['items'], 'fit' => $row['fit'] ?? 'full', 'vars' => ['marriage' => $data['marriage']]])
        </div>
    @endforeach
</div>
