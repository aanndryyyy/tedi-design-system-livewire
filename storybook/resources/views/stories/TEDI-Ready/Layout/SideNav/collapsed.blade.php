@storybook([
    'name' => 'Collapsed',
    'order' => 7,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => [],
])

@include('story-partials.sidenav.variation-styles')
@include('story-partials.sidenav.desktop-only')
<div class="tedi-sidenav-desktop-only">
    <div class="tedi-sidenav-variations">
        @include('story-partials.sidenav.variation-nav', ['label' => 'False', 'collapsible' => true, 'defaultCollapsed' => false, 'density' => 'medium', 'divided' => false])
        @include('story-partials.sidenav.variation-nav', ['label' => 'True', 'collapsible' => true, 'defaultCollapsed' => true])
        @include('story-partials.sidenav.variation-nav', ['label' => 'True, collapsedIconsOnly', 'collapsible' => true, 'defaultCollapsed' => true, 'collapsedIconsOnly' => true])
        @include('story-partials.sidenav.variation-nav', ['label' => 'With collapsedLabel', 'collapsible' => true, 'defaultCollapsed' => true, 'itemsData' => ['shortLabels' => true]])
    </div>
</div>
