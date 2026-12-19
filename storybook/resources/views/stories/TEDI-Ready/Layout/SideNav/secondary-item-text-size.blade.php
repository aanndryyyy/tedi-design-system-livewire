@storybook([
    'name' => 'Secondary item text size',
    'order' => 16,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => [],
])

@include('story-partials.sidenav.variation-styles')
@include('story-partials.sidenav.desktop-only', ['note' => 'The mobile nav has no secondary sidenav. Open this story on a screen at least 62rem wide (992px at a 16px base font size).'])
<div class="tedi-sidenav-desktop-only">
    <div class="tedi-sidenav-variations">
        @foreach (['Default' => 'default', 'Small' => 'small'] as $label => $textSize)
            @include('story-partials.sidenav.variation-nav', ['label' => $label, 'collapsible' => true, 'defaultCollapsed' => true, 'items' => 'story-partials.sidenav.secondary-text-size-items', 'itemsData' => ['textSize' => $textSize]])
        @endforeach
    </div>
</div>
