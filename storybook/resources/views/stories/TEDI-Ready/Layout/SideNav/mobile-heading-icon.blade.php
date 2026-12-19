@storybook([
    'name' => 'Mobile heading icon',
    'order' => 15,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => [],
])

@include('story-partials.sidenav.variation-styles')
<style>
    .tedi-sidenav-mobile-demo__title {
        margin-bottom: var(--layout-grid-gutters-08);
    }

    .tedi-sidenav-variations + .tedi-sidenav-mobile-demo__title {
        margin-top: var(--layout-grid-gutters-24);
    }

    .tedi-sidenav-mobile-demo .tedi-sidenav.tedi-sidenav--mobile {
        position: static;
        display: flex;
        width: 320px;
        max-width: 100%;
        min-height: 16rem;
    }
</style>
@include('story-partials.sidenav.desktop-only', ['note' => 'These examples are shown side by side. Open this story on a screen at least 62rem wide (992px at a 16px base font size).'])
<div class="tedi-sidenav-desktop-only">
    @foreach (['Parent is a group title' => false, 'Parent has its own page' => true] as $parent => $parentLink)
        <tedi:text as="h4" modifiers="h4" class="tedi-sidenav-mobile-demo__title">{{ $parent }}</tedi:text>
        <div class="tedi-sidenav-variations">
            @foreach ([false, true] as $showIcon)
                <div class="tedi-sidenav-variations__cell tedi-sidenav-mobile-demo">
                    <div class="tedi-sidenav-variations__label">{{ $showIcon ? 'With icon' : 'Without icon' }}</div>
                    <div class="tedi-sidenav-variations__body">
                        <tedi:sidenav :aria-label="$parent.', '.($showIcon ? 'with icon' : 'without icon')" :show-mobile-heading-icon="$showIcon" :mobile="true">
                            <tedi:sidenav.list>
                                <tedi:sidenav.item icon="dashboard" href="#">Minu töölaud</tedi:sidenav.item>
                                @include('story-partials.sidenav.health-history', ['parentLink' => $parentLink])
                                <tedi:sidenav.item icon="dentistry" href="#">Hammaste tervis</tedi:sidenav.item>
                            </tedi:sidenav.list>
                        </tedi:sidenav>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
