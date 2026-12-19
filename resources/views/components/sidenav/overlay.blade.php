{{--
    TEDI SideNav Overlay.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-overlay/sidenav-overlay.component.ts
    (Angular 11.0.0).

    A dark scrim behind the open mobile drawer and, since Angular 11, behind an
    open secondary sidenav (unless the nav's `show-secondary-overlay` is off).
    Angular's template is a bare `<ng-content />` and the whole class list is a
    host binding, so the root is the literal `<tedi-sidenav-overlay>` element
    (CONVENTIONS.md §4); `.tedi-sidenav-overlay { display: none }` supplies its
    display.

    The overlay is a DOM sibling of `<nav tedi-sidenav>`, so `mobile` /
    `mobile-open` are explicit props for the server render (§5), and the live
    state arrives on the nav's `tedi-sidenav:state` window event (see
    resources/js/src/sidenav.js): visible while the drawer is open or a
    secondary sidenav is open with the overlay; `top` from the drawer offset
    or the secondary sidenav's top, `left` from the secondary sidenav's left,
    so the page beside the nav is dimmed but not the nav.

    A click dispatches `tedi-sidenav:overlay-click`: the nav closes the
    secondary sidenav when one is open, the drawer otherwise
    (`closeMobileDrawer()`, which returns focus to the toggle).
--}}
@props([
    /** SideNavService.isMobile() as an explicit prop (§5/§7). */
    'mobile' => false,
    /** SideNavService.isMobileOpen(). */
    'mobileOpen' => false,
])

<tedi-sidenav-overlay
    {{ $attributes->class([
        'tedi-sidenav-overlay',
        'tedi-sidenav-overlay--visible' => $mobile && $mobileOpen,
    ]) }}
    x-data="{ tediSidenavOverlayState: { drawerOpen: {{ $mobile && $mobileOpen ? 'true' : 'false' }}, secondaryOpen: false, showSecondaryOverlay: true, top: null, left: null } }"
    x-on:tedi-sidenav:state.window="tediSidenavOverlayState = $event.detail"
    x-on:click="$dispatch('tedi-sidenav:overlay-click')"
    x-bind:style="{
        top: tediSidenavOverlayState.top !== null ? tediSidenavOverlayState.top + 'px' : '',
        left: tediSidenavOverlayState.left !== null ? tediSidenavOverlayState.left + 'px' : '',
    }"
    x-bind:class="{
        'tedi-sidenav-overlay--visible': tediSidenavOverlayState.drawerOpen
            || (tediSidenavOverlayState.secondaryOpen && tediSidenavOverlayState.showSecondaryOverlay),
    }"
>{{ $slot }}</tedi-sidenav-overlay>
