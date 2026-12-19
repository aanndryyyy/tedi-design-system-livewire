{{--
    TEDI SideNav Footer Collapsed.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-footer/sidenav-footer-collapsed.component.{ts,html}
    (new in Angular 11.0.0).

    What `tedi:sidenav.footer` shows while the nav is collapsed: a rail item
    with an icon and a short label. Upstream's selector is the attribute
    `[tedi-sidenav-footer-collapsed]` on the `<button>` or `<a>` that replaces
    the footer's regular content on the rail; this renders a
    `<button type="button">`, or an `<a>` when `href` is given, carrying the
    attribute and class.
--}}
@props([
    /** Name of the icon above the label. Required. */
    'icon',
    /** Shows a › next to the icon (visual only). */
    'caret' => false,
    /** Renders an `<a href>` instead of a `<button>`. */
    'href' => null,
])

@php
    $tag = $href ? 'a' : 'button';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="button" @endif
    tedi-sidenav-footer-collapsed
    {{ $attributes->class(['tedi-sidenav-footer-collapsed']) }}
>
    <span class="tedi-sidenav-footer-collapsed__icon">
        <tedi:icon :name="$icon" color="white" :size="24" />
        @if ($caret)
            <tedi:icon name="chevron_right" color="white" :size="18" class="tedi-sidenav-footer-collapsed__caret" />
        @endif
    </span>
    <span class="tedi-sidenav-footer-collapsed__text">{{ $slot }}</span>
</{{ $tag }}>
