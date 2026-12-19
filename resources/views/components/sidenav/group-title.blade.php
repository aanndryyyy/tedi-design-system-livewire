{{--
    TEDI SideNav Group Title.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-group-title/sidenav-group-title.component.{ts,html}
    (Angular 11.0.0).

    Angular 11's selector is `li[tedi-sidenav-group-title], div[tedi-sidenav-group-title]`:
    an `<li>` inside the menu list, or a `<div>` inside `tedi:sidenav.footer`
    (e.g. an "Admin" section of footer actions). `as` picks the element; the
    root carries the literal `tedi-sidenav-group-title` attribute and class.
    (Before 11 it was a `<tedi-sidenav-group-title>` element.)
--}}
@props([
    /** li|div — `li` in a tedi:sidenav.list, `div` in a tedi:sidenav.footer. */
    'as' => 'li',
    /** Icon name shown before the title. */
    'icon' => null,
])

@php
    $tag = $as === 'div' ? 'div' : 'li';
@endphp

<{{ $tag }} tedi-sidenav-group-title {{ $attributes->class(['tedi-sidenav-group-title']) }}>
    <div class="tedi-sidenav-group-title__text">
        @if ($icon)
            <tedi:icon class="tedi-sidenav-group-title__icon" :name="$icon" :size="16" color="inherit" />
        @endif
        {{ $slot }}
    </div>
</{{ $tag }}>
