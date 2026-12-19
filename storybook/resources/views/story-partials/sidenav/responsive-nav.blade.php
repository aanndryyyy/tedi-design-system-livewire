{{--
    The Responsive stories' nav, as the desktop ($mobile false) or the mobile
    ($mobile true) one. Angular switches one nav at `desktopBreakpoint`; the
    port renders both, behind `tedi:show-at` / `tedi:hide-at` (CONVENTIONS.md §7).
    $variant: 'header' | 'footer' | 'heading-icon'; $parentLink and
    $showMobileHeadingIcon for 'heading-icon'.
--}}
<tedi:sidenav.toggle :mobile="$mobile" />
<tedi:sidenav.overlay :mobile="$mobile" />
<div class="tedi-sidenav-demo">
    <tedi:sidenav
        aria-label="Main navigation"
        :collapsible="$variant !== 'heading-icon'"
        :show-mobile-heading-icon="(bool) ($showMobileHeadingIcon ?? false)"
        :mobile="$mobile"
    >
        @if ($variant === 'header')
            @include('story-partials.sidenav.header', ['withSlot' => true])
        @elseif ($variant === 'footer')
            @include('story-partials.sidenav.header')
        @endif
        <tedi:sidenav.list>
            @if ($variant === 'heading-icon')
                <tedi:sidenav.item icon="dashboard" href="#">Minu töölaud</tedi:sidenav.item>
                @include('story-partials.sidenav.health-history', ['parentLink' => $parentLink])
                <tedi:sidenav.item icon="dentistry" href="#">Hammaste tervis</tedi:sidenav.item>
            @else
                @include('story-partials.sidenav.standard-items', ['shortLabels' => true])
            @endif
        </tedi:sidenav.list>
        @if ($variant === 'footer')
            <tedi:sidenav.footer>
                <div class="flex justify-content-between align-items-center">
                    <tedi:button variant="neutral-inverted" icon-end="expand_more">Mari Maasikas</tedi:button>
                    @include('story-partials.sidenav.icon-button', ['icon' => 'settings', 'label' => 'Seaded'])
                </div>
                <tedi:sidenav.footer-collapsed icon="account_circle" :caret="true" aria-label="Mari Maasikas">Mari</tedi:sidenav.footer-collapsed>
            </tedi:sidenav.footer>
        @endif
    </tedi:sidenav>
</div>
