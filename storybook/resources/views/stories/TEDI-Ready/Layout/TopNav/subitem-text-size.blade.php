@storybook([
    'name' => 'Subitem text size',
    'order' => 6,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

@php
    $data = require resource_path('views/story-partials/top-nav/data.php');
    $group = ['icon' => 'favorite'] + $data['marriage'];
    // Blade source, kept in @php: a component tag anywhere else in the file is compiled.
    $items = '<tedi:top-nav-item key="perekond" selected>Perekond</tedi:top-nav-item>';
    $panel = "<tedi:top-nav-submenu for=\"perekond\">@include('story-partials.top-nav.groups')</tedi:top-nav-submenu>";
@endphp

@include('story-partials.top-nav.styles')

<div class="story-top-nav-table">
    <div class="story-top-nav-table__head">Text size</div>
    <div class="story-top-nav-table__head">Component</div>
    @foreach (['Default', 'Small'] as $index => $size)
        <div class="story-top-nav-table__cell"><tedi:tag type="secondary">{{ $size }}</tedi:tag></div>
        <div class="story-top-nav-table__cell">
            @component('story-partials.top-nav.panel')
                @include('story-partials.top-nav.bar', [
                    'ariaLabel' => 'Abielu '.($index + 1),
                    'submenuTextSize' => strtolower($size),
                    'items' => $items,
                    'panel' => $panel,
                    'vars' => ['groups' => [$group]],
                ])
            @endcomponent
        </div>
    @endforeach
</div>
