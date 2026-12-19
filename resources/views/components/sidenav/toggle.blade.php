{{--
    TEDI SideNav Toggle.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-toggle/sidenav-toggle.component.{ts,html}
    (Angular 11.0.0).

    Angular's selector is `button[tedi-sidenav-toggle]`, so the root is a literal
    `<button tedi-sidenav-toggle>` (CONVENTIONS.md §4). `tedi-sidenav-toggle--hidden`
    is emitted whenever the sidenav is NOT in its mobile branch, matching
    `if (!isMobile())` upstream: the button only exists for the mobile drawer.

    Like `tedi:sidenav.overlay`, this is a DOM sibling of `<nav tedi-sidenav>`,
    so `mobile` / `mobile-open` are explicit props (§5) and the live wiring is
    the window event the nav listens to: a click flips the drawer and
    dispatches `tedi-sidenav:toggle { open, top }`; the button also listens, so
    a close from the overlay, Escape or a followed link keeps its icon, its
    `--open` class and `aria-expanded` in sync.

    LABEL (Angular 11). The accessible name is `label`, else the plain
    `sidenav.toggle` translation ("Menu"), no longer an open/close pair;
    `aria-expanded` carries the state. With `show-label` the text shows below
    the icon instead, and the button is named by it (no `aria-label`).

    DRAWER OFFSET. Upstream measures the bottom edge of the toggle's closest
    `<header>` (or of the toggle itself) so the fixed drawer and its overlay
    open below the header. The port measures the same edge and sends it as
    `top` on every `tedi-sidenav:toggle` it dispatches: on click, on init when
    the drawer starts open, and on window resize while it is open (upstream
    uses a `ResizeObserver` on the header instead).

    NOTE: `header/toggle.blade.php` renders the same `tedi-sidenav-toggle`
    classes as a self-contained header button. This component is the real
    port; a header can slot it in instead.
--}}
@props([
    /** SideNavService.isMobile() as an explicit prop (§5/§7). */
    'mobile' => false,
    /** SideNavService.isMobileOpen(). */
    'mobileOpen' => false,
    /** Shows the label below the icon. */
    'showLabel' => false,
    /** Label text; defaults to the `sidenav.toggle` translation. */
    'label' => null,
])

@php
    $resolvedLabel = is_string($label) && trim($label) !== '' ? $label : __('tedi::tedi.sidenav.toggle');
    $isOpen = $mobile && $mobileOpen;
@endphp

<button
    type="button"
    tedi-sidenav-toggle
    @unless ($showLabel) aria-label="{{ $resolvedLabel }}" @endunless
    aria-expanded="{{ $mobileOpen ? 'true' : 'false' }}"
    {{ $attributes->class([
        'tedi-sidenav-toggle',
        'tedi-sidenav-toggle--hidden' => ! $mobile,
        'tedi-sidenav-toggle--with-label' => $showLabel,
        'tedi-sidenav-toggle--open' => $isOpen,
    ]) }}
    x-data="{
        tediSidenavToggleOpen: {{ $mobileOpen ? 'true' : 'false' }},
        tediSidenavToggleTop() {
            const anchor = this.$el.closest('header') ?? this.$el;
            return Math.max(0, anchor.getBoundingClientRect().bottom);
        },
    }"
    x-init="tediSidenavToggleOpen && $nextTick(() => $dispatch('tedi-sidenav:toggle', { open: true, top: tediSidenavToggleTop() }))"
    x-on:tedi-sidenav:toggle.window="tediSidenavToggleOpen = $event.detail.open"
    x-on:resize.window="tediSidenavToggleOpen && $dispatch('tedi-sidenav:toggle', { open: true, top: tediSidenavToggleTop() })"
    x-on:click="tediSidenavToggleOpen = ! tediSidenavToggleOpen; $dispatch('tedi-sidenav:toggle', { open: tediSidenavToggleOpen, top: tediSidenavToggleTop() })"
    x-bind:aria-expanded="tediSidenavToggleOpen ? 'true' : 'false'"
    x-bind:class="{ 'tedi-sidenav-toggle--open': {{ $mobile ? 'true' : 'false' }} && tediSidenavToggleOpen }"
>
    <tedi:icon
        :name="$mobileOpen ? 'close' : 'menu'"
        class="tedi-sidenav-toggle__icon"
        x-text="tediSidenavToggleOpen ? 'close' : 'menu'"
    />
    @if ($showLabel)
        <span class="tedi-sidenav-toggle__label">{{ $resolvedLabel }}</span>
    @endif
</button>
