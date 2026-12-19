@storybook([
    'name' => 'Divided',
    'order' => 12,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => [],
])

@include('story-partials.sidenav.variation-styles')
@include('story-partials.sidenav.desktop-only')
<div class="tedi-sidenav-desktop-only">
    <div class="tedi-sidenav-variations">
        @include('story-partials.sidenav.variation-nav', ['label' => 'True', 'divided' => true, 'items' => 'story-partials.sidenav.divided-items', 'listClass' => 'tedi-sidenav-variation-list'])
        @include('story-partials.sidenav.variation-nav', ['label' => 'False', 'divided' => false, 'items' => 'story-partials.sidenav.divided-items', 'listClass' => 'tedi-sidenav-variation-list'])
    </div>
</div>
