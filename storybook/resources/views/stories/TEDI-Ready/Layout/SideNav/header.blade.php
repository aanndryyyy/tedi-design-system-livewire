@storybook([
    'name' => 'Header',
    'order' => 10,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => [
        'headerSeparator' => true,
    ],
    'argTypes' => [
        'headerSeparator' => [
            'name' => 'separator',
            'description' => 'Draws a line below the header.',
            'control' => 'boolean',
            'table' => ['category' => 'sidenav-header', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']],
        ],
    ],
])

@php
    // Short labels, so the items read well when a reader collapses an example.
    $headerNav = ['footer' => true, 'collapsible' => true, 'density' => 'medium', 'divided' => false, 'itemsData' => ['shortLabels' => true], 'tall' => true, 'listClass' => 'tedi-sidenav-variation-list'];
@endphp
@include('story-partials.sidenav.variation-styles')
@include('story-partials.sidenav.desktop-only')
<div class="tedi-sidenav-desktop-only">
    <div class="tedi-sidenav-variations">
        @include('story-partials.sidenav.variation-nav', $headerNav + ['label' => 'Logo', 'header' => 'logo', 'headerSeparator' => (bool) $headerSeparator])
        @include('story-partials.sidenav.variation-nav', $headerNav + ['label' => 'Logo and slot', 'header' => 'logo+slot'])
    </div>
    <div class="tedi-sidenav-variations tedi-sidenav-variations--next">
        @include('story-partials.sidenav.variation-nav', $headerNav + ['label' => 'Separator = True', 'header' => 'logo'])
        @include('story-partials.sidenav.variation-nav', $headerNav + ['label' => 'Separator = False', 'header' => 'logo', 'headerSeparator' => false])
    </div>
</div>
