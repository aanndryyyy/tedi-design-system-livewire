{{--
    TEDI SideNav Header.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-header/sidenav-header.component.{ts,html}
    (new in Angular 11.0.0).

    Header of `tedi:sidenav`: an optional logo, the collapse toggle when the nav
    is `collapsible`, and any other content below them (the default slot).
    Hidden while the nav is collapsed, when the nav's floating collapse button
    takes over. Use it only when the page has no `tedi:header`; with a header,
    the logo belongs there.

    Angular projects `[tedi-sidenav-header-logo]` into the top row; Blade
    cannot select from the default slot, so the logo goes in the `logo` slot,
    usually a `tedi:sidenav.header-logo`.

    The collapse button shows while the nav is expanded (`showCollapse()`); the
    nav's `collapsible` and `mobile` reach it through `@aware`, the live
    collapsed state through the nav's Alpine scope. The nav sees this header
    in its slot (`hasHeader()`) and hides its own floating collapse button
    while expanded.
--}}
@props([
    /** Draws a line below the header. */
    'separator' => true,
])
@aware([
    'collapsible' => false,
    'defaultCollapsed' => false,
    'mobile' => false,
])

@php
    $isCollapsed = $collapsible && $defaultCollapsed && ! $mobile;
    $collapseLabel = __('tedi::tedi.sidenav.collapse.false');
@endphp

<div
    tedi-sidenav-header
    {{ $attributes->class([
        'tedi-sidenav-header',
        'tedi-sidenav-header--no-separator' => ! $separator,
    ]) }}
>
    <div class="tedi-sidenav-header__content">
        {{ $logo ?? '' }}
        @if ($collapsible && ! $mobile)
            <tedi:tooltip
                position="bottom"
                open-with="hover"
                :track-position="true"
                x-show="! $data.tediSidenavCollapsed"
                :style="$isCollapsed ? 'display: none' : null"
            >
                <tedi:tooltip-trigger :interactive="false" class="tedi-sidenav-header__collapse-anchor">
                    <tedi:button
                        class="tedi-sidenav-header__collapse"
                        :icon-only="true"
                        aria-label="{{ $collapseLabel }}"
                        x-on:click="tediSidenavToggleCollapse()"
                        x-on:focusin="if (! $event.target.matches(':focus-visible')) $event.stopPropagation()"
                    >
                        <tedi:icon name="left_panel_close" :size="18" />
                    </tedi:button>
                </tedi:tooltip-trigger>
                <tedi:tooltip-content>{{ $collapseLabel }}</tedi:tooltip-content>
            </tedi:tooltip>
        @endif
    </div>
    {{ $slot }}
</div>
