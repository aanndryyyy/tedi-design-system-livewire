{{--
    TEDI SideNav Header Logo.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-header/sidenav-header-logo.directive.ts
    (new in Angular 11.0.0).

    Upstream is an attribute directive (`[tedi-sidenav-header-logo]`) that adds
    `tedi-sidenav-header__logo` to the element it sits on, in practice an
    `<img>`. This renders that `<img>`; pass `src` and `alt` as attributes and
    put it in the `logo` slot of `tedi:sidenav.header`. For another element,
    write the attribute and class on it yourself.
--}}
@props([])

<img tedi-sidenav-header-logo {{ $attributes->class(['tedi-sidenav-header__logo']) }} />
